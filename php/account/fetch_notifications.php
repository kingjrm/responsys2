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
date_default_timezone_set('Asia/Manila');

define('NOTIF_CACHE_TTL', 10);

$userId = $_SESSION['user_id'];
$cacheKey = 'notifications_' . $userId;

// Try to serve from cache
if (function_exists('apcu_fetch')) {
    $cache = apcu_fetch($cacheKey);
    if ($cache && (time() - $cache['cached_at'] < NOTIF_CACHE_TTL)) {
        $cache['cache_status'] = 'APCu cache hit';
        echo json_encode($cache);
        if (isset($conn)) $conn->close();
        exit;
    }
}

try {
    if (!isset($_SESSION['user_id'])) {
        throw new Exception("User not logged in");
    }

    $userId = $_SESSION['user_id'];
    $lastCheck = isset($_GET['last_check']) ? (int)$_GET['last_check'] : 0;

    $sql = "
        SELECT 
            notif_id,
            action,
            message,
            created_at,
            is_read
        FROM notifications 
        WHERE user_id = ?
        ORDER BY created_at DESC 
        LIMIT 10
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    $notifications = [];
    while ($row = $result->fetch_assoc()) {
        $created = strtotime($row['created_at']);
        $now = time();
        $diff = $now - $created;

        if ($diff < 30) {
            $time = "Just now";
        } elseif ($diff < 60) {
            $time = "Just now";
        } elseif ($diff < 3600) {
            $mins = floor($diff / 60);
            $time = $mins . " min" . ($mins > 1 ? "s" : "") . " ago";
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            $time = $hours . " hour" . ($hours > 1 ? "s" : "") . " ago";
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            $time = $days . " day" . ($days > 1 ? "s" : "") . " ago";
        } else {
            $time = date('M j, Y', $created);
        }

        $notifications[] = [
            'id' => $row['notif_id'],
            'action' => $row['action'],
            'message' => $row['message'],
            'time_ago' => $time,
            'is_read' => (bool)$row['is_read']
        ];
    }

    $response = [
        'notifications' => $notifications,
        'cached_at' => time(),
        'cache_status' => 'APCu cache miss'
    ];

    if (function_exists('apcu_store')) {
        apcu_store($cacheKey, $response, NOTIF_CACHE_TTL);
    }
    echo json_encode($response);
    if (isset($stmt) && $stmt instanceof PostgresStatement) {
        $stmt->close();
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
    if (isset($stmt) && $stmt instanceof PostgresStatement) {
        $stmt->close();
    }
} finally {
    if (isset($conn)) $conn->close();
}
?>