<?php
session_start();
require '../db_config.php';

header('Content-Type: application/json');

// --- AUTH ---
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

$user_id = $_SESSION['user_id'];
$session_role = $_SESSION['role'];
$session_status = $_SESSION['account_status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if (json_last_error() === JSON_ERROR_NONE && is_array($input)) {
        $previousStatusToken  = trim($input['status_token'] ?? '');
        $previousReportsToken = trim($input['reports_token'] ?? '');
    } else {
        $previousStatusToken  = '';
        $previousReportsToken = '';
    }
} else {
    $previousStatusToken  = '';
    $previousReportsToken = '';
}

$timeout = 30;
$start = time();

// --- STATUS CACHING ---
define('STATUS_CACHE_KEY', 'user_status_cache');
define('STATUS_CACHE_TTL', 10);

function getStatusToken($conn) {
    $query = "SELECT COUNT(*) as total, MAX(updated_at) as last_update FROM users";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    return md5($row['total'] . '_' . $row['last_update']);
}
function getUserDetails($conn, $user_id) {
    $sql = "SELECT role, account_status FROM users WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return $row;
}
function getStatusCache($conn, &$cacheStatus = null) {
    $ttl = STATUS_CACHE_TTL;
    $cache = function_exists('apcu_fetch') ? apcu_fetch(STATUS_CACHE_KEY) : null;
    if ($cache && (time() - $cache['cached_at'] < $ttl)) {
        $cacheStatus = "APCu cache hit";
        return $cache;
    }
    $token = getStatusToken($conn);
    if ($cache && $cache['token'] === $token) {
        $cache['cached_at'] = time();
        if (function_exists('apcu_store')) apcu_store(STATUS_CACHE_KEY, $cache, $ttl);
        $cacheStatus = "APCu cache renewed (data unchanged)";
        return $cache;
    } else {
        $newCache = [
            'token'     => $token,
            'cached_at' => time()
        ];
        if (function_exists('apcu_store')) apcu_store(STATUS_CACHE_KEY, $newCache, $ttl);
        $cacheStatus = $cache ? "APCu cache expired and data changed" : "APCu cache miss";
        return $newCache;
    }
}

// --- REPORTS CACHING ---
define('REPORTS_CACHE_KEY', 'active_reports_cache');
define('REPORTS_CACHE_TTL', 10);

function getReportsToken($conn) {
    $query = "SELECT COUNT(*) as total, MAX(updated_at) as last_update FROM reports WHERE status = 'Active'";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    return md5($row['total'] . '_' . $row['last_update']);
}
function getActiveReports($conn) {
    $query = "SELECT report_id FROM reports WHERE status = 'Active'";
    $result = $conn->query($query);
    $activeReportIds = [];
    while($row = $result->fetch_assoc()) {
        $activeReportIds[] = $row['report_id'];
    }
    return $activeReportIds;
}
function getReportsCache($conn, &$cacheStatus = null) {
    $ttl = REPORTS_CACHE_TTL;
    $cache = function_exists('apcu_fetch') ? apcu_fetch(REPORTS_CACHE_KEY) : null;
    if ($cache && (time() - $cache['cached_at'] < $ttl)) {
        $cacheStatus = "APCu cache hit";
        return $cache;
    }
    $token = getReportsToken($conn);
    $activeReportIds = getActiveReports($conn);
    if ($cache && $cache['token'] === $token && $cache['activeReportIds'] === $activeReportIds) {
        $cache['cached_at'] = time();
        if (function_exists('apcu_store')) apcu_store(REPORTS_CACHE_KEY, $cache, $ttl);
        $cacheStatus = "APCu cache renewed (data unchanged)";
        return $cache;
    } else {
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
        // STATUS
        $statusCacheStatus = '';
        $statusCache = getStatusCache($conn, $statusCacheStatus);
        $currentStatusToken = $statusCache['token'];

        // REPORTS
        $reportsCacheStatus = '';
        $reportsCache = getReportsCache($conn, $reportsCacheStatus);
        $currentReportsToken = $reportsCache['token'];
        $activeReportIds = $reportsCache['activeReportIds'];

        $statusChanged = ($currentStatusToken !== $previousStatusToken);
        $reportsChanged = ($currentReportsToken !== $previousReportsToken);

        // --- Build separated JSON ---
        $statusData = [
            'token' => $currentStatusToken,
            'changed' => $statusChanged,
            'cache_status' => $statusCacheStatus,
            'timestamp' => time(),
            'accountStatus' => [
                'hasChanges' => false,
                'status' => 'ok'
            ]
        ];
        if ($statusChanged) {
            $userDetails = getUserDetails($conn, $user_id);
            if (!$userDetails) {
                $statusData['accountStatus'] = [
                    'hasChanges' => true,
                    'status' => 'user_not_found',
                    'message' => 'Your account has been deleted or archived'
                ];
            } else if ($userDetails['role'] !== $session_role || $userDetails['account_status'] !== $session_status) {
                $statusData['accountStatus'] = [
                    'hasChanges' => true,
                    'status' => 'changed',
                    'message' => 'Your role or account status has changed. Please log in again.'
                ];
            }
        }

        $reportsData = [
            'token' => $currentReportsToken,
            'changed' => $reportsChanged,
            'cache_status' => $reportsCacheStatus,
            'timestamp' => time(),
            'activeReportIds' => $activeReportIds,
            'hasNewReports' => count($activeReportIds) > 0
        ];

        if ($statusChanged || $reportsChanged) {
            echo json_encode([
                'status' => $statusData,
                'reports' => $reportsData
            ]);
            $conn->close();
            exit;
        }
        sleep(1);
    }

    // Timeout, return current state
    $statusCacheStatus = '';
    $statusCache = getStatusCache($conn, $statusCacheStatus);
    $currentStatusToken = $statusCache['token'];
    $reportsCacheStatus = '';
    $reportsCache = getReportsCache($conn, $reportsCacheStatus);
    $currentReportsToken = $reportsCache['token'];
    $activeReportIds = $reportsCache['activeReportIds'];

    $statusData = [
        'token' => $currentStatusToken,
        'changed' => false,
        'cache_status' => $statusCacheStatus,
        'timestamp' => time(),
        'accountStatus' => [
            'hasChanges' => false,
            'status' => 'ok'
        ]
    ];
    $reportsData = [
        'token' => $currentReportsToken,
        'changed' => false,
        'cache_status' => $reportsCacheStatus,
        'timestamp' => time(),
        'activeReportIds' => $activeReportIds,
        'hasNewReports' => count($activeReportIds) > 0
    ];

    echo json_encode([
        'status' => $statusData,
        'reports' => $reportsData
    ]);
    if (isset($conn)) $conn->close();
    exit;
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
    if (isset($conn)) $conn->close();
    exit;
}
?>