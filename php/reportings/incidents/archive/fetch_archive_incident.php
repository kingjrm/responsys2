<?php
session_start();
header('Content-Type: application/json');
include('../../../db_config.php');

// Check if user is logged in
if (!isset($_SESSION['user']) || $_SESSION['user'] !== true) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Not authorized']);
    if (isset($conn)) $conn->close();
    exit;
}
session_write_close();

$timeout = 30;
$start = time();
$previousToken = isset($_GET['token']) ? $_GET['token'] : '';

define('ARCHIVE_INCIDENT_CACHE_KEY', 'archive_incidents_cache');
define('ARCHIVE_INCIDENT_CACHE_TTL', 15);

function getArchiveToken($conn) {
    $sql = "SELECT COUNT(*) as total, MAX(updated_at) as last_update FROM archive_incidents";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    return md5($row['total'] . '_' . $row['last_update']);
}

function getArchivedIncidents($conn) {
    $sql = "SELECT * FROM archive_incidents ORDER BY incident_id DESC";
    $result = $conn->query($sql);
    $incidents = [];

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $incidents[] = [
                'incident_id' => (int)$row['incident_id'],
                'linked_report' => $row['report_id'] ? "Report #" . $row['report_id'] : "Not associated with a report",
                'incident_type' => $row['incident_type'],
                'date' => $row['date'],
                'time' => date('h:i A', strtotime($row['time'])),
                'location' => $row['location'],
                'casualties' => (int)$row['casualties'],
                'remarks' => $row['remarks']
            ];
        }
        $result->free();
    }
    return $incidents;
}

function getArchiveCache($conn, &$cacheStatus = null) {
    $ttl = ARCHIVE_INCIDENT_CACHE_TTL;
    $cache = function_exists('apcu_fetch') ? apcu_fetch(ARCHIVE_INCIDENT_CACHE_KEY) : null;

    if ($cache && (time() - $cache['cached_at'] < $ttl)) {
        $cacheStatus = "APCu cache hit";
        return $cache;
    }

    $token = getArchiveToken($conn);

    if ($cache && $cache['token'] === $token) {
        $cache['cached_at'] = time();
        if (function_exists('apcu_store')) apcu_store(ARCHIVE_INCIDENT_CACHE_KEY, $cache, $ttl);
        $cacheStatus = "APCu cache renewed (data unchanged)";
        return $cache;
    } else {
        $incidents = getArchivedIncidents($conn);
        $newCache = [
            'token'     => $token,
            'incidents' => $incidents,
            'cached_at' => time()
        ];
        if (function_exists('apcu_store')) apcu_store(ARCHIVE_INCIDENT_CACHE_KEY, $newCache, $ttl);
        $cacheStatus = $cache ? "APCu cache expired and data changed" : "APCu cache miss";
        return $newCache;
    }
}

try {
    while (time() - $start < $timeout) {
        $cacheStatus = '';
        $cache = getArchiveCache($conn, $cacheStatus);
        $currentToken = $cache['token'];

        if ($currentToken !== $previousToken) {
            echo json_encode([
                'token' => $currentToken,
                'incidents' => $cache['incidents'],
                'cache_status' => $cacheStatus
            ]);
            if (isset($conn)) $conn->close();
            exit;
        }
        sleep(1);
    }

    // Timeout: return current state
    $cacheStatus = '';
    $cache = getArchiveCache($conn, $cacheStatus);
    echo json_encode([
        'token' => $cache['token'],
        'incidents' => $cache['incidents'],
        'cache_status' => $cacheStatus ?: 'timeout'
    ]);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
    if (isset($conn)) $conn->close();
    exit;
}
if (isset($conn)) $conn->close();
?>