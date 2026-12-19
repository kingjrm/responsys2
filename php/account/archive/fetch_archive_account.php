<?php
session_start();
header('Content-Type: application/json');
include('../../db_config.php');

// Check if user is logged in and is admin
if (!isset($_SESSION['user']) || $_SESSION['user'] !== true || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Not authorized']);
    if (isset($conn)) $conn->close();
    exit;
}

session_write_close();

$timeout = 30;
$start = time();
$previousToken = isset($_GET['token']) ? $_GET['token'] : '';

define('ARCHIVE_CACHE_KEY', 'archive_users_cache');
define('ARCHIVE_CACHE_TTL', 15); // seconds

function getArchiveToken($conn) {
    $sql = "SELECT COUNT(*) as total, MAX(updated_at) as last_update FROM archive_users";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    return md5($row['total'] . '_' . $row['last_update']);
}

function getArchivedUsers($conn) {
    $sql = "SELECT user_id, first_name, middle_name, last_name, email, 
            contact_no, address, account_type, role, position, account_status, profile_picture 
            FROM archive_users";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->get_result();

    $users = [];
    while ($row = $result->fetch_assoc()) {
        $fullName = $row['first_name'];
        if (!empty($row['middle_name'])) {
            $fullName .= ' ' . substr($row['middle_name'], 0, 1) . '.';
        }
        $fullName .= ' ' . $row['last_name'];
        $users[] = [
            'user_id' => $row['user_id'],
            'full_name' => $fullName,
            'email' => $row['email'],
            'contact_no' => $row['contact_no'],
            'address' => $row['address'],
            'account_type' => $row['account_type'],
            'role' => $row['role'],
            'position' => $row['position'],
            'account_status' => $row['account_status'],
            'profile_picture' => $row['profile_picture']
        ];
    }
    $stmt->close();
    return $users;
}

function getArchiveCache($conn, &$cacheStatus = null) {
    $ttl = ARCHIVE_CACHE_TTL;
    $cache = function_exists('apcu_fetch') ? apcu_fetch(ARCHIVE_CACHE_KEY) : null;

    if ($cache && (time() - $cache['cached_at'] < $ttl)) {
        $cacheStatus = "APCu cache hit";
        return $cache;
    }

    $token = getArchiveToken($conn);

    if ($cache && $cache['token'] === $token) {
        $cache['cached_at'] = time();
        if (function_exists('apcu_store')) apcu_store(ARCHIVE_CACHE_KEY, $cache, $ttl);
        $cacheStatus = "APCu cache renewed (data unchanged)";
        return $cache;
    } else {
        $users = getArchivedUsers($conn);
        $newCache = [
            'token'     => $token,
            'users'     => $users,
            'cached_at' => time()
        ];
        if (function_exists('apcu_store')) apcu_store(ARCHIVE_CACHE_KEY, $newCache, $ttl);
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
                'users' => $cache['users'],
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
        'users' => $cache['users'],
        'cache_status' => $cacheStatus ?: 'timeout'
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