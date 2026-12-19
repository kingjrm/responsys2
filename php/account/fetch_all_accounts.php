<?php
header('Content-Type: application/json');
include('../db_config.php');
session_start();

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

// Check if user has admin role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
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

$userId = $_SESSION['user_id'];

$timeout = 30;
$start = time();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $prevToken = $input['accounts_token'] ?? '';
} else {
    $prevToken = '';
}

define('USERS_CACHE_KEY', 'users_cache_' . $userId);
define('USERS_CACHE_TTL', 10);

function getUsersToken($conn) {
    $sql = "SELECT COUNT(*) as total, MAX(updated_at) as last_update FROM users";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    return md5($row['total'] . '_' . $row['last_update']);
}

function getAllUsers($conn) {
    $currentUserId = $_SESSION['user_id'] ?? 0;
    $sql = "SELECT user_id, first_name, middle_name, last_name, suffix, email, contact_no, address, role, position, account_status, profile_picture, legal_document, updated_at, account_type 
            FROM users WHERE user_id != ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $currentUserId);
    $stmt->execute();
    $result = $stmt->get_result();
    $users = [];
    while ($row = $result->fetch_assoc()) {
        $fullName = $row['first_name'];
        if (!empty($row['middle_name'])) $fullName .= ' ' . substr($row['middle_name'], 0, 1) . '.';
        $fullName .= ' ' . $row['last_name'];
        if (!empty($row['suffix'])) $fullName .= ' ' . $row['suffix'];
        $users[] = [
            'user_id' => $row['user_id'],
            'profile_picture' => $row['profile_picture'],
            'legal_document' => $row['legal_document'],
            'full_name' => $fullName,
            'email' => $row['email'],
            'contact_no' => $row['contact_no'],
            'address' => $row['address'],
            'role' => $row['role'],
            'position' => $row['position'],
            'account_status' => $row['account_status'],
            'updated_at' => $row['updated_at'],
            'account_type' => $row['account_type']
        ];
    }
    $stmt->close();
    return $users;
}

function getUsersCache($conn, &$cacheStatus = null) {
    $ttl = USERS_CACHE_TTL;
    $cache = function_exists('apcu_fetch') ? apcu_fetch(USERS_CACHE_KEY) : null;
    if ($cache && (time() - $cache['cached_at'] < $ttl)) {
        $cacheStatus = "APCu cache hit";
        return $cache;
    }
    $token = getUsersToken($conn);
    if ($cache && $cache['token'] === $token) {
        $cache['cached_at'] = time();
        if (function_exists('apcu_store')) apcu_store(USERS_CACHE_KEY, $cache, $ttl);
        $cacheStatus = "APCu cache renewed (data unchanged)";
        return $cache;
    } else {
        $users = getAllUsers($conn);
        $newCache = [
            'token'     => $token,
            'users'     => $users,
            'cached_at' => time()
        ];
        if (function_exists('apcu_store')) apcu_store(USERS_CACHE_KEY, $newCache, $ttl);
        $cacheStatus = $cache ? "APCu cache expired and data changed" : "APCu cache miss";
        return $newCache;
    }
}

try {
    while (time() - $start < $timeout) {
        $cacheStatus = '';
        $cache = getUsersCache($conn, $cacheStatus);
        $token = $cache['token'];

        if ($token !== $prevToken) {
            // Split users by account_type
            $mdrrmo = [];
            $barangay = [];
            $citizen = [];
            foreach ($cache['users'] as $user) {
                if ($user['account_type'] === 'MDRRMO Account') $mdrrmo[] = $user;
                if ($user['account_type'] === 'Barangay Account') $barangay[] = $user;
                if ($user['account_type'] === 'Citizen Account') $citizen[] = $user;
            }
            echo json_encode([
                'token' => $token,
                'mdrrmo' => $mdrrmo,
                'barangay' => $barangay,
                'citizen' => $citizen,
                'cache_status' => $cacheStatus
            ]);
            if (isset($conn)) $conn->close();
            exit;
        }
        sleep(2);
    }

    // Timeout: return current state
    $cacheStatus = '';
    $cache = getUsersCache($conn, $cacheStatus);
    $token = $cache['token'];
    $mdrrmo = [];
    $barangay = [];
    $citizen = [];
    foreach ($cache['users'] as $user) {
        if ($user['account_type'] === 'MDRRMO Account') $mdrrmo[] = $user;
        if ($user['account_type'] === 'Barangay Account') $barangay[] = $user;
        if ($user['account_type'] === 'Citizen Account') $citizen[] = $user;
    }
    echo json_encode([
        'token' => $token,
        'mdrrmo' => $mdrrmo,
        'barangay' => $barangay,
        'citizen' => $citizen,
        'cache_status' => $cacheStatus
    ]);
    if (isset($conn)) $conn->close();
    exit;
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
    if (isset($conn)) $conn->close();
    exit;
}
?>