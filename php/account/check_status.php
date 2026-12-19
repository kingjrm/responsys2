<?php
session_start();
require '../db_config.php';

header('Content-Type: application/json');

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

// Get user details from session
$user_id = $_SESSION['user_id'];
$session_role = $_SESSION['role'];
$session_status = $_SESSION['account_status'];

// Get previous state from frontend
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $previousToken = isset($input['token']) ? $input['token'] : '';
} else {
    $previousToken = '';
}

// Function to get current state token
function getStatusToken($conn) {
    $query = "SELECT COUNT(*) as total, MAX(updated_at) as last_update FROM users";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    return md5($row['total'] . '_' . $row['last_update']);
}

// Function to get user details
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

define('STATUS_CACHE_KEY', 'user_status_cache');
define('STATUS_CACHE_TTL', 10); // seconds

function getStatusCache($conn, &$cacheStatus = null) {
    $ttl = STATUS_CACHE_TTL;
    $cache = function_exists('apcu_fetch') ? apcu_fetch(STATUS_CACHE_KEY) : null;

    // If cache is fresh → return it
    if ($cache && (time() - $cache['cached_at'] < $ttl)) {
        $cacheStatus = "APCu cache hit";
        return $cache;
    }

    // If cache is expired, check if data changed
    $token = getStatusToken($conn);

    if ($cache && $cache['token'] === $token) {
        // Data unchanged, just renew timestamp
        $cache['cached_at'] = time();
        if (function_exists('apcu_store')) apcu_store(STATUS_CACHE_KEY, $cache, $ttl);
        $cacheStatus = "APCu cache renewed (data unchanged)";
        return $cache;
    } else {
        // Data changed, update cache
        $newCache = [
            'token'     => $token,
            'cached_at' => time()
        ];
        if (function_exists('apcu_store')) apcu_store(STATUS_CACHE_KEY, $newCache, $ttl);
        $cacheStatus = $cache ? "APCu cache expired and data changed" : "APCu cache miss";
        return $newCache;
    }
}

try {
    while (time() - $start < $timeout) {
        $cacheStatus = '';
        $cache = getStatusCache($conn, $cacheStatus);
        $currentToken = $cache['token'];

        if ($currentToken !== $previousToken) {
            $userDetails = getUserDetails($conn, $user_id);

            if (!$userDetails) {
                $response = [
                    'token' => $currentToken,
                    'hasChanges' => true,
                    'status' => 'user_not_found',
                    'message' => 'Your account has been deleted or archived',
                    'timestamp' => time(),
                    'cache_status' => $cacheStatus
                ];
            } else if ($userDetails['role'] !== $session_role || $userDetails['account_status'] !== $session_status) {
                $response = [
                    'token' => $currentToken,
                    'hasChanges' => true,
                    'status' => 'changed',
                    'message' => 'Your role or account status has changed. Please log in again.',
                    'timestamp' => time(),
                    'cache_status' => $cacheStatus
                ];
            } else {
                $response = [
                    'token' => $currentToken,
                    'hasChanges' => false,
                    'status' => 'ok',
                    'timestamp' => time(),
                    'cache_status' => $cacheStatus
                ];
            }

            echo json_encode($response);
            if (isset($conn)) $conn->close();
            exit;
        }

        sleep(1);
    }

    // If timeout reached with no changes
    echo json_encode([
        'token' => $previousToken,
        'hasChanges' => false,
        'status' => 'ok',
        'timestamp' => time(),
        'cache_status' => $cacheStatus ?? 'timeout'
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