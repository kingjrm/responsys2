<?php
session_start();
header('Content-Type: application/json');
include('../../db_config.php');

// Check if user is logged in
if (!isset($_SESSION['user']) || $_SESSION['user'] !== true) {
    if (php_sapi_name() !== 'cli' && (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest')) {
        header('Location: ../../../components/not_authorized.php');
        if (isset($conn)) $conn->close();
        exit;
    }
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Not authorized']);
    if (isset($conn)) $conn->close();
    exit;
}

session_write_close();

$timeout = 30;
$start = time();

// Get previous token from frontend
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $previousToken = isset($input['token']) ? $input['token'] : '';
} else {
    $previousToken = '';
}

define('INCIDENTS_CACHE_KEY', 'all_incidents_cache');
define('INCIDENTS_CACHE_TTL', 10); // seconds

function getIncidentsToken($conn) {
    $sql = "SELECT COUNT(*) AS total, MAX(updated_at) AS last_update FROM incidents";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    return md5($row['total'] . '_' . $row['last_update']);
}

function getIncidentReports($conn) {
    $sql = "SELECT 
                i.incident_id,
                i.incident_type,
                i.date,
                i.time,
                i.latitude,
                i.longitude,
                i.location,
                i.casualties,   
                i.damage_assessment,   
                i.action_taken,   
                i.remarks,
                i.report_id
            FROM incidents i
            LEFT JOIN reports r ON i.report_id = r.report_id
            ORDER BY i.incident_id DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->get_result();

    $incidents = [];
    while ($row = $result->fetch_assoc()) {
        $incidents[] = [
            'incident_id' => $row['incident_id'],
            'report_id' => $row['report_id'],
            'linked_report' => $row['report_id'] ? "Report #" . $row['report_id'] : "Not associated with a report",
            'incident_type' => $row['incident_type'],
            'date' => $row['date'],
            'time' => date('h:i A', strtotime($row['time'])),
            'latitude' => $row['latitude'],
            'longitude' => $row['longitude'],
            'location' => $row['location'],
            'casualties' => (int)$row['casualties'],
            'damage_assessment' => $row['damage_assessment'] ? $row['damage_assessment'] : "No damage assessment",
            'action_taken' => $row['action_taken'] ? $row['action_taken'] : "No action taken",
            'remarks' => $row['remarks']
        ];
    }
    $stmt->close();
    return $incidents;
}

function getCache($conn, &$cacheStatus = null) {
    $ttl = INCIDENTS_CACHE_TTL;
    $cache = function_exists('apcu_fetch') ? apcu_fetch(INCIDENTS_CACHE_KEY) : null;

    if ($cache && (time() - $cache['cached_at'] < $ttl)) {
        $cacheStatus = "APCu cache hit";
        return $cache;
    }

    $token = getIncidentsToken($conn);
    $incidents = getIncidentReports($conn);

    if ($cache && $cache['token'] === $token) {
        // Data unchanged, just renew timestamp
        $cache['cached_at'] = time();
        if (function_exists('apcu_store')) apcu_store(INCIDENTS_CACHE_KEY, $cache, $ttl);
        $cacheStatus = "APCu cache renewed (data unchanged)";
        return $cache;
    } else {
        // Data changed, update cache
        $newCache = [
            'token' => $token,
            'incidents' => $incidents,
            'cached_at' => time()
        ];
        if (function_exists('apcu_store')) apcu_store(INCIDENTS_CACHE_KEY, $newCache, $ttl);
        $cacheStatus = $cache ? "APCu cache expired and data changed" : "APCu cache miss";
        return $newCache;
    }
}

try {
    while (time() - $start < $timeout) {
        $cacheStatus = '';
        $cache = getCache($conn, $cacheStatus);
        $currentToken = $cache['token'];
        $incidents = $cache['incidents'];

        if ($currentToken !== $previousToken) {
            $response = [
                'token' => $currentToken,
                'incidents' => $incidents,
                'cache_status' => $cacheStatus
            ];
            echo json_encode($response);
            if (isset($conn)) $conn->close();
            exit;
        }
        sleep(2);
    }

    // Timeout, return current state
    $cacheStatus = '';
    $cache = getCache($conn, $cacheStatus);
    $incidents = $cache['incidents'];
    echo json_encode([
        'token' => $previousToken,
        'incidents' => $incidents,
        'cache_status' => $cacheStatus
    ]);
} catch (Exception $e) {
    echo json_encode([
        'error' => $e->getMessage()
    ]);
    if (isset($conn)) $conn->close();
    exit;
}
if (isset($conn)) $conn->close();
?>