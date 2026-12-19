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

// Set timeout parameters
$timeout = 30;
$start = time();

// Get previous state from frontend
$previousToken = isset($_GET['token']) ? $_GET['token'] : '';

// Function to get current state token
function getReportsToken($conn) {
    $query = "SELECT COUNT(*) as total, MAX(updated_at) as last_update FROM reports WHERE status = 'Active'";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    return md5($row['total'] . '_' . $row['last_update']);
}

// Function to get active reports
function getActiveReports($conn) {
    $query = "SELECT report_id FROM reports WHERE status = 'Active'";
    $result = $conn->query($query);
    
    $activeReportIds = [];
    while($row = $result->fetch_assoc()) {
        $activeReportIds[] = $row['report_id'];
    }
    return $activeReportIds;
}

define('REPORTS_CACHE_KEY', 'active_reports_cache');
define('CACHE_TTL', 10); // seconds

function getCache($conn, &$cacheStatus = null) {
    $ttl = CACHE_TTL;
    $cache = function_exists('apcu_fetch') ? apcu_fetch(REPORTS_CACHE_KEY) : null;

    // If cache is fresh → return it
    if ($cache && (time() - $cache['cached_at'] < $ttl)) {
        $cacheStatus = "APCu cache hit";
        return $cache;
    }

    // If cache is expired, check if data changed
    $token = getReportsToken($conn);
    $activeReportIds = getActiveReports($conn);

    if ($cache && $cache['token'] === $token && $cache['activeReportIds'] === $activeReportIds) {
        // Data unchanged, just renew timestamp
        $cache['cached_at'] = time();
        if (function_exists('apcu_store')) apcu_store(REPORTS_CACHE_KEY, $cache, $ttl);
        $cacheStatus = "APCu cache renewed (data unchanged)";
        return $cache;
    } else {
        // Data changed, update cache
        $newCache = [
            'token' => $token,
            'activeReportIds' => $activeReportIds,
            'cached_at' => time()
        ];
        if (function_exists('apcu_store')) apcu_store(REPORTS_CACHE_KEY, $newCache, $ttl);
        $cacheStatus = $cache ? "APCu cache expired and data changed" : "APCu cache miss";
        return $newCache;
    }
}

try {
    while (time() - $start < $timeout) {
        $cacheStatus = '';
        $cache = getCache($conn, $cacheStatus);
        $currentToken = $cache['token'];
        $activeReportIds = $cache['activeReportIds'];

        if ($currentToken !== $previousToken) {
            $response = [
                'token' => $currentToken,
                'hasNewReports' => count($activeReportIds) > 0,
                'activeReportIds' => $activeReportIds,
                'timestamp' => time(),
                'cache_status' => $cacheStatus
            ];
            echo json_encode($response);
            if (isset($conn)) $conn->close();
            exit;
        }
        sleep(1);
    }

    // Timeout, return current state
    $cacheStatus = '';
    $cache = getCache($conn, $cacheStatus);
    $activeReportIds = $cache['activeReportIds'];
    echo json_encode([
        'token' => $previousToken,
        'hasNewReports' => count($activeReportIds) > 0,
        'activeReportIds' => $activeReportIds,
        'timestamp' => time(),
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