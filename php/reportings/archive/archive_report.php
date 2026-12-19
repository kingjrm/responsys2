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

        // Only update post-incidents that are linked (report_id is not null)
        $update_post_incidents = "UPDATE incidents SET archived_report_id = report_id, report_id = NULL WHERE report_id = ? AND report_id IS NOT NULL";
        $stmt = $conn->prepare($update_post_incidents);
        $stmt->bind_param("i", $report_id);
        $stmt->execute();

        // Copy to archive_reports
        $copy = "INSERT INTO archive_reports SELECT * FROM reports WHERE report_id = ?";
        $stmt = $conn->prepare($copy);
        $stmt->bind_param("i", $report_id);
        $stmt->execute();

        // Delete from reports
        $delete = "DELETE FROM reports WHERE report_id = ?";
        $stmt = $conn->prepare($delete);
        $stmt->bind_param("i", $report_id);
        $stmt->execute();

        $conn->commit();

        if (function_exists('apcu_delete')) {
            apcu_delete('archive_reports_cache');
            apcu_delete('all_reports_cache');
            apcu_delete('all_incidents_cache');
        }

        // Log action
        $action = 'Archive';
        $details = "Archived report: ID #$report_id";
        $stmt_log = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, date, time) VALUES (?, ?, ?, CURDATE(), CURTIME())");
        $stmt_log->bind_param("iss", $_SESSION['user_id'], $action, $details);
        $stmt_log->execute();
        $stmt_log->close();

        echo json_encode(['success' => true, 'message' => 'Report archived successfully']);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Error archiving report: ' . $e->getMessage()]);
        if (isset($conn)) $conn->close();
        exit;
    }
    if (isset($conn)) $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    if (isset($conn)) $conn->close();
}
?>