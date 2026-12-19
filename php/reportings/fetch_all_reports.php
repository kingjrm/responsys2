<?php
session_start();
header('Content-Type: application/json');
include('../db_config.php');

// Check if user is logged in
if (!isset($_SESSION['user']) || $_SESSION['user'] !== true) {
    if (php_sapi_name() !== 'cli' && (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest')) {
        header('Location: ../../components/not_authorized.php');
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
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $previousToken = isset($input['token']) ? $input['token'] : '';
} else {
    $previousToken = '';
}

define('ALL_REPORTS_CACHE_KEY', 'all_reports_cache');
define('ALL_REPORTS_CACHE_TTL', 60); // seconds

function getReportsToken($conn) {
    $sql = "SELECT COUNT(*) AS total, MAX(updated_at) AS last_update FROM reports";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    return md5($row['total'] . '_' . $row['last_update']);
}

function getReports($conn) {
    $sql = "SELECT r.report_id, r.reporter_name, r.reporter_contact, r.latitude, r.longitude, r.incident_type, r.description, r.baranggay, r.status, r.date, r.time, r.photo, r.reporter_user_id, r.archived_user_id,
                   u.user_id, u.first_name, u.last_name, u.contact_no
            FROM reports r
            LEFT JOIN users u ON r.reporter_user_id = u.user_id";
    $result = $conn->query($sql);

    $reports = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $reports[] = [
                "report_id" => (int) $row["report_id"],
                "reporter_name" => $row["reporter_name"],
                "reporter_contact" => $row["reporter_contact"],
                "latitude" => (float) $row["latitude"],
                "longitude" => (float) $row["longitude"],
                "incident_type" => $row["incident_type"],
                "description" => $row["description"],
                "baranggay" => $row["baranggay"],
                "status" => $row["status"],
                "date" => $row["date"],
                "time" => date('h:i A', strtotime($row['time'])),
                "photo" => $row["photo"],
                "reporter_user_id" => $row["reporter_user_id"],
                "archived_user_id" => $row["archived_user_id"],
                "user_id" => $row["user_id"],
                "user_first_name" => $row["first_name"],
                "user_last_name" => $row["last_name"],
                "user_contact" => $row["contact_no"]
            ];
        }
        $result->free();
    }
    return $reports;
}

function getCache($conn, &$cacheStatus = null) {
    $ttl = ALL_REPORTS_CACHE_TTL;
    $cache = function_exists('apcu_fetch') ? apcu_fetch(ALL_REPORTS_CACHE_KEY) : null;

    if ($cache && (time() - $cache['cached_at'] < $ttl)) {
        $cacheStatus = "APCu cache hit";
        return $cache;
    }

    $token = getReportsToken($conn);
    $reports = getReports($conn);

    if ($cache && $cache['token'] === $token) {
        // Data unchanged, just renew timestamp
        $cache['cached_at'] = time();
        if (function_exists('apcu_store')) apcu_store(ALL_REPORTS_CACHE_KEY, $cache, $ttl);
        $cacheStatus = "APCu cache renewed (data unchanged)";
        return $cache;
    } else {
        // Data changed, update cache
        $newCache = [
            'token' => $token,
            'reports' => $reports,
            'cached_at' => time()
        ];
        if (function_exists('apcu_store')) apcu_store(ALL_REPORTS_CACHE_KEY, $newCache, $ttl);
        $cacheStatus = $cache ? "APCu cache expired and data changed" : "APCu cache miss";
        return $newCache;
    }
}

try {
    while (time() - $start < $timeout) {
        $cacheStatus = '';
        $cache = getCache($conn, $cacheStatus);
        $currentToken = $cache['token'];
        $reports = $cache['reports'];

        if ($currentToken !== $previousToken) {
            $response = [
                'token' => $currentToken,
                'reports' => $reports,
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
    $reports = $cache['reports'];
    echo json_encode([
        'token' => $previousToken,
        'reports' => $reports,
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