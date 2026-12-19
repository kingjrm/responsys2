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

// set_time_limit(30);
$timeout = 30;
$start = time();

$previousHash = isset($_GET['hash']) ? $_GET['hash'] : '';

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Unique cache key per user/role
$cacheKey = "activity_logs_{$role}_{$user_id}";
$cacheHashKey = "{$cacheKey}_hash";
$cacheTtl = 60; // seconds

function getActivityLogs($conn, $user_id, $role) {
    $sql = "
        SELECT 
            al.log_id,
            al.action,
            al.details,
            al.date,
            al.time,
            al.user_id,
            al.archived_user_id,
            CASE
                WHEN u.user_id IS NOT NULL THEN u.first_name
                WHEN au.user_id IS NOT NULL THEN au.first_name
                ELSE '[Deleted User]'
            END as first_name,
            CASE
                WHEN u.user_id IS NOT NULL THEN u.middle_name
                WHEN au.user_id IS NOT NULL THEN au.middle_name
                ELSE NULL
            END as middle_name,
            CASE
                WHEN u.user_id IS NOT NULL THEN u.last_name
                WHEN au.user_id IS NOT NULL THEN au.last_name
                ELSE ''
            END as last_name,
            CASE
                WHEN u.user_id IS NOT NULL THEN u.profile_picture
                WHEN au.user_id IS NOT NULL THEN au.profile_picture
                ELSE 'images/profile_pics/default.webp'
            END as profile_pic,
            CASE
                WHEN u.user_id IS NOT NULL THEN u.account_type
                WHEN au.user_id IS NOT NULL THEN au.account_type
                ELSE ''
            END as account_type
        FROM activity_logs al
        LEFT JOIN users u ON al.user_id = u.user_id 
        LEFT JOIN archive_users au ON al.archived_user_id = au.user_id
    ";

    // Limit results based on role
    if ($role !== 'admin') {
        $sql .= " WHERE (al.user_id = ? OR (al.user_id IS NULL AND al.archived_user_id = ?))";
    }

    $sql .= " ORDER BY al.log_id DESC";

    $stmt = $conn->prepare($sql);
    
    if ($role !== 'admin') {
        $stmt->bind_param('ii', $user_id, $user_id);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();

    $logs = [];
    while ($row = $result->fetch_assoc()) {
        $log = [
            'log_id' => (int)$row['log_id'],
            'action' => $row['action'],
            'details' => $row['details'],
            'date' => $row['date'],
            'time' => $row['time']
        ];

        if ($role === 'admin') {
            $name = $row['first_name'];
            if (!empty($row['middle_name'])) {
                $name .= ' ' . strtoupper(substr($row['middle_name'], 0, 1)) . '.';
            }
            $name .= ' ' . $row['last_name'];
            
            $log['full_name'] = $name;
            $log['profile_pic'] = $row['profile_pic'];
            $log['account_type'] = $row['account_type'] ?? '';
        }

        if (isset($row['user_id']) && $row['user_id'] !== null) {
            if ($row['user_id'] == $user_id) {
                // Own record - keep "You" prefix intact and capitalize first letter after "You "
                if (preg_match('/^You\s+/i', $row['details'])) {
                    $log['details'] = preg_replace_callback('/^(You\s+)(.*)$/i', function($matches) {
                        return $matches[1] . ucfirst($matches[2]);
                    }, $row['details']);
                } else {
                    $log['details'] = 'You ' . lcfirst($row['details']);
                }
            } else {
                // Other users' records - remove "You " prefix if it exists, then capitalize
                $log['details'] = preg_replace('/^You\s+/i', '', $row['details']);
                $log['details'] = ucfirst(ltrim($log['details']));
            }
        } else {
            // Deleted user or log with no user_id, always remove "You" and capitalize
            $log['details'] = preg_replace('/^You\s+/i', '', $row['details']);
            $log['details'] = ucfirst(ltrim($log['details']));
        }
        

        $logs[] = $log;
    }

    $stmt->close();
    return $logs;
}

// Long polling with hash check
while (time() - $start < $timeout) {
    // Try to get from APCu cache
    $logs = false;
    $currentHash = false;
    if (function_exists('apcu_fetch')) {
        $logs = apcu_fetch($cacheKey);
        $currentHash = apcu_fetch($cacheHashKey);
    }
    
    if ($logs === false || $currentHash === false) {
        // Not cached, fetch from DB
        $logs = getActivityLogs($conn, $user_id, $role);
        $currentHash = md5(json_encode($logs));
        if (function_exists('apcu_store')) {
            apcu_store($cacheKey, $logs, $cacheTtl);
            apcu_store($cacheHashKey, $currentHash, $cacheTtl);
        }
        $cache_status = 'APCu cache miss';
    } else {
        $cache_status = 'APCu cache hit';
    }

    if ($currentHash !== $previousHash) {
        echo json_encode([
            'logs' => $logs,
            'hash' => $currentHash,
            'cache_status' => $cache_status
        ]);
        if (isset($conn)) $conn->close();
        exit;
    }

    sleep(1);
}

// No changes after timeout
echo json_encode([
    'logs' => [],
    'hash' => $previousHash,
    'cache_status' => 'APCu cache unchanged'
]);
if (isset($conn)) $conn->close();
?>