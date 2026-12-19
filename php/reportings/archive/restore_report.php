<?php
session_start();
header('Content-Type: application/json');
include('../../db_config.php');

if (!isset($_SESSION['user']) || $_SESSION['user'] !== true) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Not authorized']);
    if (isset($conn)) $conn->close();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_id'])) {
    $report_id = intval($_POST['report_id']);
    try {
        $conn->begin_transaction();

        // 1. Get the archived report data
        $get_report = "SELECT * FROM archive_reports WHERE report_id = ?";
        $stmt = $conn->prepare($get_report);
        $stmt->bind_param("i", $report_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $report = $result->fetch_assoc();
        $stmt->close();

        if (!$report) {
            throw new Exception("Archived report not found");
        }

        $reporter_user_id = $report['reporter_user_id'];
        $archived_user_id = $report['archived_user_id'];

        // 2. Detect user scenario and set correct references
        // Scenario 1: Has reporter_user_id but no archived_user_id
        if ($reporter_user_id && !$archived_user_id) {
            // Check if user exists in users table
            $check_user = "SELECT user_id FROM users WHERE user_id = ?";
            $stmt = $conn->prepare($check_user);
            $stmt->bind_param("i", $reporter_user_id);
            $stmt->execute();
            $user_exists = $stmt->get_result()->num_rows > 0;
            $stmt->close();

            if (!$user_exists) {
                // User is archived, update references
                $restore_report = "INSERT INTO reports 
                    SELECT report_id, reporter_name, reporter_contact, latitude, longitude, incident_type, description, baranggay, photo, status, date, time, NULL, reporter_user_id, updated_at
                    FROM archive_reports WHERE report_id = ?";
            } else {
                // User exists, keep as is
                $restore_report = "INSERT INTO reports SELECT * FROM archive_reports WHERE report_id = ?";
            }
        }
        // Scenario 2: Has archived_user_id but no reporter_user_id
        else if (!$reporter_user_id && $archived_user_id) {
            // Check if user exists in users table
            $check_user = "SELECT user_id FROM users WHERE user_id = ?";
            $stmt = $conn->prepare($check_user);
            $stmt->bind_param("i", $archived_user_id);
            $stmt->execute();
            $user_exists = $stmt->get_result()->num_rows > 0;
            $stmt->close();

            if ($user_exists) {
                // User is restored, update references
                $restore_report = "INSERT INTO reports 
                    SELECT report_id, reporter_name, reporter_contact, latitude, longitude, incident_type, description, baranggay, photo, status, date, time, archived_user_id, NULL, updated_at
                    FROM archive_reports WHERE report_id = ?";
            } else {
                // User still archived, keep as is
                $restore_report = "INSERT INTO reports SELECT * FROM archive_reports WHERE report_id = ?";
            }
        }
        // Scenario 3: No user references or both present
        else {
            if (!$reporter_user_id && !$archived_user_id) {
                // No user references at all - just restore with NULLs
                $restore_report = "INSERT INTO reports 
                    SELECT report_id, reporter_name, reporter_contact, latitude, longitude, incident_type, description, baranggay, photo, status, date, time, NULL, NULL, updated_at
                    FROM archive_reports WHERE report_id = ?";
            } else {
                // Both exist - keep current state
                $restore_report = "INSERT INTO reports SELECT * FROM archive_reports WHERE report_id = ?";
            }
        }

        // 3. Restore the report
        $stmt = $conn->prepare($restore_report);
        $stmt->bind_param("i", $report_id);
        $stmt->execute();
        $stmt->close();

        // 4. Update incidents that are linked (archived_report_id is not null)
        $update_post_incidents = "UPDATE incidents SET report_id = archived_report_id, archived_report_id = NULL WHERE archived_report_id = ? AND archived_report_id IS NOT NULL";
        $stmt = $conn->prepare($update_post_incidents);
        $stmt->bind_param("i", $report_id);
        $stmt->execute();
        $stmt->close();

        // 5. Delete from archive_reports
        $delete = "DELETE FROM archive_reports WHERE report_id = ?";
        $stmt = $conn->prepare($delete);
        $stmt->bind_param("i", $report_id);
        $stmt->execute();
        $stmt->close();

        $conn->commit();

        if (function_exists('apcu_delete')) {
            apcu_delete('archive_reports_cache');
            apcu_delete('all_reports_cache');
        }

        // Log action
        $action = 'Restore';
        $details = "Restored report: ID #$report_id";
        $stmt_log = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, date, time) VALUES (?, ?, ?, CURDATE(), CURTIME())");
        $stmt_log->bind_param("iss", $_SESSION['user_id'], $action, $details);
        $stmt_log->execute();
        $stmt_log->close();

        echo json_encode(['success' => true, 'message' => 'Report restored successfully']);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Error restoring report: ' . $e->getMessage()]);
        if (isset($conn)) $conn->close();
        exit;
    }
    if (isset($conn)) $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    if (isset($conn)) $conn->close();
}
?>