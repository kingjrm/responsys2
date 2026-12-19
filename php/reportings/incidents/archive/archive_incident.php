<?php
session_start();
header('Content-Type: application/json');
include('../../../db_config.php');

// Check if user is logged in
if (!isset($_SESSION['user']) || $_SESSION['user'] !== true) {
    if (php_sapi_name() !== 'cli' && (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest')) {
        header('Location: ../../../../components/not_authorized.php');
        if (isset($conn)) $conn->close();
        exit;
    }
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Not authorized']);
    if (isset($conn)) $conn->close();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['incident_id'])) {
    $incident_id = intval($_POST['incident_id']);
    
    try {
        $conn->begin_transaction();

        // 1. Check if incident exists and get its user references
        $check_incident = "SELECT * FROM incidents WHERE incident_id = ?";
        $stmt = $conn->prepare($check_incident);
        $stmt->bind_param("i", $incident_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception("Incident not found");
        }
        $result->free();

        // 2. Copy incident to archive_incidents with ALL columns preserved
        $copy_incident = "INSERT INTO archive_incidents 
                        SELECT * FROM incidents WHERE incident_id = ?";
        $stmt = $conn->prepare($copy_incident);
        $stmt->bind_param("i", $incident_id);
        $stmt->execute();

        // 3. Delete from incidents table
        $delete_incident = "DELETE FROM incidents WHERE incident_id = ?";
        $stmt = $conn->prepare($delete_incident);
        $stmt->bind_param("i", $incident_id);
        $stmt->execute();

        $conn->commit();
        
        if (function_exists('apcu_delete')) {
            apcu_delete('archive_incidents_cache');
            apcu_delete('all_incidents_cache');
        }
        
        $action = 'Archive';
        $details = "Archived incident: ID #$incident_id";

        $stmt_log = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, date, time) VALUES (?, ?, ?, CURDATE(), CURTIME())");
        $stmt_log->bind_param("iss", $_SESSION['user_id'], $action, $details);
        $stmt_log->execute();
        $stmt_log->close();

        echo json_encode(['success' => true, 'message' => 'Incident archived successfully']);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Error archiving incident: ' . $e->getMessage()]);
        if (isset($conn)) $conn->close();
        exit;
    }

    if (isset($conn)) $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    if (isset($conn)) $conn->close();
}
?>