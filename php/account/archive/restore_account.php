<?php
session_start();
header('Content-Type: application/json');
include('../../db_config.php');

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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);
    
    try {
        // Start transaction
        $conn->begin_transaction();

        // 1. Get user data from archive_users
        $get_archived = "SELECT * FROM archive_users WHERE user_id = ?";
        $stmt = $conn->prepare($get_archived);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $archived_user = $stmt->get_result()->fetch_assoc();

        if (!$archived_user) {
            throw new Exception("Archived user not found");
        }

        // 2. Insert user back into users table
        $restore_user = "INSERT INTO users (user_id, first_name, middle_name, last_name, 
                        email, contact_no, address, account_type, role, position, profile_picture, legal_document, account_status, 
                        password, updated_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

        $stmt = $conn->prepare($restore_user);
        $stmt->bind_param("isssssssssssss", 
            $archived_user['user_id'],
            $archived_user['first_name'],
            $archived_user['middle_name'],
            $archived_user['last_name'],
            $archived_user['email'],
            $archived_user['contact_no'],
            $archived_user['address'],
            $archived_user['account_type'],
            $archived_user['role'],
            $archived_user['position'],
            $archived_user['profile_picture'],
            $archived_user['legal_document'],
            $archived_user['account_status'],
            $archived_user['password']
        );
        $stmt->execute();

        // 3. Update tables to restore user_id from archived_user_id
        $update_hazards = "UPDATE hazards 
                          SET user_id = archived_user_id,
                              archived_user_id = NULL 
                          WHERE archived_user_id = ?";
        
        $stmt = $conn->prepare($update_hazards);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        $update_reports = "UPDATE reports 
                          SET reporter_user_id = archived_user_id,
                              archived_user_id = NULL 
                          WHERE archived_user_id = ?";
        
        $stmt = $conn->prepare($update_reports);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        $update_incidents = "UPDATE incidents 
                        SET user_id = archived_user_id,
                            archived_user_id = NULL 
                        WHERE archived_user_id = ?";

        $stmt = $conn->prepare($update_incidents);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        $update_logs = "UPDATE activity_logs 
                SET user_id = archived_user_id,
                    archived_user_id = NULL 
                WHERE archived_user_id = ?";

        $stmt = $conn->prepare($update_logs);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        $update_notif = "UPDATE notifications 
        SET user_id = archived_user_id,
            archived_user_id = NULL 
        WHERE archived_user_id = ?";

        $stmt = $conn->prepare($update_notif);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        // 4. Delete from archive_users table
        $delete_archived = "DELETE FROM archive_users WHERE user_id = ?";
        $stmt = $conn->prepare($delete_archived);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        // If everything succeeded, commit the transaction
        $conn->commit();

        if (function_exists('apcu_delete')) {
            apcu_delete('user_status_cache');         // For dashboards/user lists
            apcu_delete('archive_users_cache');    // For archive list
            apcu_delete('all_accounts_cache');       // For account list
            apcu_delete('all_reports_cache');        // For reports with user info
        }

        // 5. Log the restore action
        $action = "Account Restore";
        $details = "Restored user account: " . $archived_user['first_name'] . ' ' . $archived_user['last_name'];
        $log_sql = "INSERT INTO activity_logs (user_id, action, details, date, time) 
                    VALUES (?, ?, ?, CURDATE(), CURTIME())";
        
        $stmt = $conn->prepare($log_sql);
        $stmt->bind_param("iss", $_SESSION['user_id'], $action, $details);
        $stmt->execute();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Account restored successfully'
        ]);

    } catch (Exception $e) {
        // If any error occurred, roll back the transaction
        $conn->rollback();
        echo json_encode([
            'success' => false, 
            'message' => 'Error restoring account: ' . $e->getMessage()
        ]);
    }

    if (isset($conn)) $conn->close();
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'Invalid request'
    ]);
    if (isset($conn)) $conn->close();
}
?>