<?php
session_start();
require_once '../php/db_config.php';

if (isset($_SESSION['user_id'])) {
    $userID = $_SESSION['user_id'];
    $action = 'Logout';
    $details = 'You logged out successfully';

    // Check if user still exists in users table
    $stmt_check = $conn->prepare("SELECT user_id FROM users WHERE user_id = ?");
    $stmt_check->bind_param("i", $userID);
    $stmt_check->execute();
    $stmt_check->store_result();

    if ($stmt_check->num_rows > 0) {
        // User exists, log as usual
        $stmt_log = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, date, time) VALUES (?, ?, ?, CURDATE(), CURTIME())");
        $stmt_log->bind_param("iss", $userID, $action, $details);
        $stmt_log->execute();
        $stmt_log->close();
    } else {
        // Check if user exists in archive_users
        $stmt_archived = $conn->prepare("SELECT user_id FROM archive_users WHERE user_id = ?");
        $stmt_archived->bind_param("i", $userID);
        $stmt_archived->execute();
        $stmt_archived->store_result();

        if ($stmt_archived->num_rows > 0) {
            // User is archived, log with archived_user_id
            $stmt_log = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, date, time, archived_user_id) VALUES (NULL, ?, ?, CURDATE(), CURTIME(), ?)");
            $stmt_log->bind_param("ssi", $action, $details, $userID);
            $stmt_log->execute();
            $stmt_log->close();
        } else {
            // User is fully deleted, log with archived_user_id as NULL
            $stmt_log = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, date, time, archived_user_id) VALUES (NULL, ?, ?, CURDATE(), CURTIME(), NULL)");
            $stmt_log->bind_param("ss", $action, $details);
            $stmt_log->execute();
            $stmt_log->close();
        }
        $stmt_archived->close();
    }
    $stmt_check->close();

    // Destroy the session and clear all session variables
    session_unset();
    session_destroy();
}

header('Location: ../login');
exit();
?>