<?php
session_start();
include('../../db_config.php');

// Check if user is logged in
if (!isset($_SESSION['user']) || $_SESSION['user'] !== true) {
    if (php_sapi_name() !== 'cli' && (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest')) {
        header('Location: ../../../components/not_authorized.php');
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
        header('Location: ../../../components/not_authorized.php');
        if (isset($conn)) $conn->close();
        exit;
    }
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Not authorized']);
    if (isset($conn)) $conn->close();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);
    
    try {
        // Start transaction
        $conn->begin_transaction();

        // 2. Copy user data to archive_users
        $copy_user = "INSERT INTO archive_users 
        SELECT * FROM users WHERE user_id = ?";
        
        $stmt = $conn->prepare($copy_user);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        // 1. First update tables to move user_id to archived_user_id
        $update_hazards = "UPDATE hazards 
                          SET archived_user_id = user_id,
                              user_id = NULL 
                          WHERE user_id = ?";
        
        $stmt = $conn->prepare($update_hazards);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        $update_reports = "UPDATE reports 
                          SET archived_user_id = reporter_user_id,
                              reporter_user_id = NULL 
                          WHERE reporter_user_id = ?";
        
        $stmt = $conn->prepare($update_reports);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        $update_incidents = "UPDATE incidents 
                    SET archived_user_id = user_id,
                        user_id = NULL 
                    WHERE user_id = ?";

        $stmt = $conn->prepare($update_incidents);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        $update_logs = "UPDATE activity_logs 
                SET archived_user_id = user_id,
                    user_id = NULL 
                WHERE user_id = ?";

        $stmt = $conn->prepare($update_logs);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        $update_notif = "UPDATE notifications 
                SET archived_user_id = user_id,
                    user_id = NULL 
                WHERE user_id = ?";

        $stmt = $conn->prepare($update_notif);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        // 3. Delete from users table
        $delete_user = "DELETE FROM users WHERE user_id = ?";
        $stmt = $conn->prepare($delete_user);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        // If everything succeeded, commit the transaction
        $conn->commit();
        
        if (function_exists('apcu_delete')) {
            apcu_delete('user_status_cache');         // For dashboards/user lists
            apcu_delete('archive_users_cache');       // For archive list
            apcu_delete('all_accounts_cache');       // For account list
            apcu_delete('all_reports_cache');        // For reports with user info
        }
        
        // Get user's name for logging
        $get_name = $conn->prepare("SELECT first_name, last_name FROM archive_users WHERE user_id = ?");
        $get_name->bind_param("i", $user_id);
        $get_name->execute();
        $name_result = $get_name->get_result()->fetch_assoc();
        $get_name->close();
        
        $full_name = $name_result ? $name_result['first_name'] . ' ' . $name_result['last_name'] : 'Unknown User';
        
        $action = 'Archive';
        $details = "Archived user account: " . $full_name;
        
        $stmt_log = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, date, time) VALUES (?, ?, ?, CURDATE(), CURTIME())");
        $stmt_log->bind_param("iss", $_SESSION['user_id'], $action, $details);
        $stmt_log->execute();
        $stmt_log->close();
        
        echo json_encode(['success' => true, 'message' => 'Account archived successfully']);

    } catch (Exception $e) {
        // If any error occurred, roll back the transaction
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Error archiving account: ' . $e->getMessage()]);
    }

    if (isset($conn)) $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    if (isset($conn)) $conn->close();
}
?>