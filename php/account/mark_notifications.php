<?php
session_start();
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

if (!isset($_SESSION['user_id'])) {
    if (isset($conn)) $conn->close();
    exit;
}

$userId = $_SESSION['user_id'];
$notifId = isset($_POST['notif_id']) ? (int)$_POST['notif_id'] : null;
$markAll = isset($_POST['mark_all']) ? true : false;

try {
    if ($markAll) {
        // Mark all notifications as read
        $sql = "UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $userId);
    } else if ($notifId) {
        // Mark single notification as read
        $sql = "UPDATE notifications SET is_read = 1 WHERE notif_id = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $notifId, $userId);
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
        if (isset($conn)) $conn->close();
        exit;
    }

    $stmt->execute();
    $stmt->close();

    // Invalidate APCu cache for this user's notifications
    if (function_exists('apcu_delete')) {
        apcu_delete('notifications_' . $userId);
    }

    echo json_encode(['success' => true]);
} finally {
    if (isset($conn)) $conn->close();
}
?>