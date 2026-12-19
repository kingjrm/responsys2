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

$userID = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $report_id = $_POST['report_id'];
        $status = $_POST['status'];

        $conn->begin_transaction();

        $sql = "UPDATE reports SET status = ? WHERE report_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $status, $report_id);

        // Log the update activity
        $action = 'Update';
        $details = "You performed a status update for Report #" . $report_id;

        $stmt_log = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, date, time) VALUES (?, ?, ?, CURDATE(), CURTIME())");
        $stmt_log->bind_param("iss", $userID, $action, $details);
        $stmt_log->execute();
        $stmt_log->close();

        if ($status === 'Active') {
            // Get the barangay information for this report
            $get_barangay = $conn->prepare("SELECT baranggay FROM reports WHERE report_id = ?");
            $get_barangay->bind_param("i", $report_id);
            $get_barangay->execute();
            $result = $get_barangay->get_result();
            $report = $result->fetch_assoc();
            $barangay = $report['baranggay'];
            $get_barangay->close();

            // Get all active users
            $get_users = $conn->query("SELECT user_id FROM users WHERE account_status = 'active' AND account_type IN ('MDRRMO Account', 'Barangay Account')");
            
            // Log as Notification for all users
            $action = 'Report';
            $message = "An incident report in " . $barangay . " has been reactivated.";
            
            while ($user = $get_users->fetch_assoc()) {
                $user_id = $user['user_id'];
                $stmt_notif = $conn->prepare("INSERT INTO notifications (user_id, action, message) VALUES (?, ?, ?)");
                $stmt_notif->bind_param("iss", $user_id, $action, $message);
                $stmt_notif->execute();
                $stmt_notif->close();

                // Invalidate APCu cache for this user's notifications
                if (function_exists('apcu_delete')) {
                    apcu_delete('notifications_' . $user_id);
                }
            }
        }

        if ($stmt->execute()) {
            $conn->commit();
            
            // Invalidate APCu cache for active reports
            if (function_exists('apcu_delete')) {
                apcu_delete('active_reports_cache');
                apcu_delete('all_reports_cache');
            }
        
            // If status is "False", archive the report
            if ($status === 'False') {
                // Archive logic: move to archive_reports and remove from reports
                $copy = "INSERT INTO archive_reports SELECT * FROM reports WHERE report_id = ?";
                $stmt_copy = $conn->prepare($copy);
                $stmt_copy->bind_param("i", $report_id);
                $stmt_copy->execute();
                $stmt_copy->close();
        
                $delete = "DELETE FROM reports WHERE report_id = ?";
                $stmt_delete = $conn->prepare($delete);
                $stmt_delete->bind_param("i", $report_id);
                $stmt_delete->execute();
                $stmt_delete->close();
        
                // Invalidate archive cache
                if (function_exists('apcu_delete')) {
                    apcu_delete('archive_reports_cache');
                    apcu_delete('all_reports_cache');
                    apcu_delete('all_incidents_cache');
                }
        
                echo json_encode([
                    'success' => true,
                    'archived' => true,
                    'archive_message' => 'Report status set to False and automatically archived.'
                ]);
                $stmt->close();
                if (isset($conn)) $conn->close();
                exit;
            }
        
            echo json_encode(['success' => true]);
        } else {
            $conn->rollback();
            echo json_encode(['success' => false, 'error' => $conn->error]);
        }

        $stmt->close();
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        if (isset($conn)) $conn->close();
        exit;
    }
    if (isset($conn)) $conn->close();
}
?>