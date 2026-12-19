<?php
session_start();
include '../db_config.php';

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

$userID = $_SESSION['user_id'];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $user_id = $_POST['user_id'] ?? null;
        $status = $_POST['status'] ?? null;

        if ($user_id && $status) {
            $sql = "UPDATE users SET account_status = ? WHERE user_id = ?";
            $stmt = $conn->prepare($sql);

            $fetch_query = "SELECT first_name FROM users WHERE user_id = ?";
            $fetch_stmt = $conn->prepare($fetch_query);
            $fetch_stmt->bind_param("i", $user_id);
            $fetch_stmt->execute();
            $fetch_stmt->bind_result($first_name);
            $fetch_stmt->fetch();
            $fetch_stmt->close();

            // Log the update activity
            $action = 'Update';
            $details = "You performed " . $first_name . "'s status update";

            // Insert log activity with NOW() for timestamp
            $stmt_log = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, date, time) VALUES (?, ?, ?, CURDATE(), CURTIME())");
            $stmt_log->bind_param("iss", $userID, $action, $details); // Use variables here
            $stmt_log->execute();
            $stmt_log->close();

            // Log as Notification
            $action = 'Update';
            $updaterName = $_SESSION['first_name'] ?? 'Admin'; // Use session variable for updater name
            $message = "You account status has been updated to " . ucfirst($status) . " by " . $updaterName . ".";

            // Insert log activity with NOW() for timestamp
            $stmt_notif = $conn->prepare("INSERT INTO notifications (user_id, action, message) VALUES (?, ?, ?)");
            $stmt_notif->bind_param("iss", $user_id, $action, $message); // Use variables here
            $stmt_notif->execute();
            $stmt_notif->close();

            // Invalidate APCu cache for this user's notifications
            if (function_exists('apcu_delete')) {
                apcu_delete('notifications_' . $user_id);
            }
            
            if ($stmt) {
                $stmt->bind_param("si", $status, $user_id);
                $success = $stmt->execute();

                // Invalidate APCu cache for user status
                if (function_exists('apcu_delete')) {
                    apcu_delete('user_status_cache');
                }
                
                echo json_encode(['success' => $success]);
                $stmt->close();
            } else {
                echo json_encode(['success' => false, 'error' => $conn->error]);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Missing parameters']);
        }
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    if (isset($conn)) $conn->close();
    exit;
}

if (isset($conn)) $conn->close();
?>