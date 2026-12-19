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

        // 1. Get the incident data including user references
        $get_incident = "SELECT * FROM archive_incidents WHERE incident_id = ?";
        $stmt = $conn->prepare($get_incident);
        $stmt->bind_param("i", $incident_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $incident = $result->fetch_assoc();

        if (!$incident) {
            throw new Exception("Archived incident not found");
        }

        // 2. Handle different user reference scenarios
        $user_id = $incident['user_id'];
        $archived_user_id = $incident['archived_user_id'];

        // Scenario 1: Has user_id but no archived_user_id
        if ($user_id && !$archived_user_id) {
            $check_user = "SELECT user_id FROM users WHERE user_id = ?";
            $stmt = $conn->prepare($check_user);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $user_exists = $stmt->get_result()->num_rows > 0;

            if (!$user_exists) {
                // User is archived, update references
                $restore_incident = "INSERT INTO incidents 
                                   SELECT incident_id, incident_type, date, time, location, latitude, longitude,
                                        casualties, damage_assessment, action_taken, remarks, report_id, archived_report_id, NULL, user_id, updated_at
                                   FROM archive_incidents WHERE incident_id = ?";
            } else {
                // User exists, keep as is
                $restore_incident = "INSERT INTO incidents SELECT * FROM archive_incidents WHERE incident_id = ?";
            }
        }
        // Scenario 2: Has archived_user_id but no user_id
        else if (!$user_id && $archived_user_id) {
            $check_user = "SELECT user_id FROM users WHERE user_id = ?";
            $stmt = $conn->prepare($check_user);
            $stmt->bind_param("i", $archived_user_id);
            $stmt->execute();
            $user_exists = $stmt->get_result()->num_rows > 0;

            if ($user_exists) {
                // User is restored, update references
                $restore_incident = "INSERT INTO incidents 
                                   SELECT incident_id, incident_type, date, time, location, latitude, longitude,
                                        casualties, damage_assessment, action_taken, remarks, report_id, archived_report_id, archived_user_id, NULL, updated_at
                                   FROM archive_incidents WHERE incident_id = ?";
            } else {
                // User still archived, keep as is
                $restore_incident = "INSERT INTO incidents SELECT * FROM archive_incidents WHERE incident_id = ?";
            }
        }
        // Scenario 3: No user references or both present
        else {
            if (!$user_id && !$archived_user_id) {
                // No user references at all - just restore with NULLs
                $restore_incident = "INSERT INTO incidents 
                                   SELECT incident_id, incident_type, date, time, location, latitude, longitude,
                                        casualties, damage_assessment, action_taken, remarks, report_id, NULL, NULL, updated_at
                                   FROM archive_incidents WHERE incident_id = ?";
            } else {
                // Both exist - keep current state
                $restore_incident = "INSERT INTO incidents SELECT * FROM archive_incidents WHERE incident_id = ?";
            }
        }

        // 3. Handle different report reference scenarios
        $report_id = $incident['report_id'];
        $archived_report_id = $incident['archived_report_id'];

        // Scenario 1: Has report_id but no archived_report_id
        if ($report_id && !$archived_report_id) {
            $check_report = "SELECT report_id FROM reports WHERE report_id = ?";
            $stmt_check = $conn->prepare($check_report);
            $stmt_check->bind_param("i", $report_id);
            $stmt_check->execute();
            $report_exists = $stmt_check->get_result()->num_rows > 0;
            $stmt_check->close();

            if (!$report_exists) {
                // Report is archived, update references
                $restore_incident = "INSERT INTO incidents 
                                   SELECT incident_id, incident_type, date, time, location, latitude, longitude,
                                        casualties, damage_assessment, action_taken, remarks, NULL, report_id, user_id, archived_user_id, updated_at
                                   FROM archive_incidents WHERE incident_id = ?";
            } else {
                // Report exists, keep as is
                $restore_incident = "INSERT INTO incidents SELECT * FROM archive_incidents WHERE incident_id = ?";
            }
        }
        // Scenario 2: Has archived_report_id but no report_id
        else if (!$report_id && $archived_report_id) {
            $check_report = "SELECT report_id FROM reports WHERE report_id = ?";
            $stmt_check = $conn->prepare($check_report);
            $stmt_check->bind_param("i", $archived_report_id);
            $stmt_check->execute();
            $report_exists = $stmt_check->get_result()->num_rows > 0;
            $stmt_check->close();

            if ($report_exists) {
                // Report is restored, update references
                $restore_incident = "INSERT INTO incidents 
                                   SELECT incident_id, incident_type, date, time, location, latitude, longitude,
                                        casualties, damage_assessment, action_taken, remarks, archived_report_id, NULL, user_id, archived_user_id, updated_at
                                   FROM archive_incidents WHERE incident_id = ?";
            } else {
                // Report still archived, keep as is
                $restore_incident = "INSERT INTO incidents SELECT * FROM archive_incidents WHERE incident_id = ?";
            }
        }
        // Scenario 3: No report references or both present
        else {
            if (!$report_id && !$archived_report_id) {
                // No report references at all - just restore with NULLs
                $restore_incident = "INSERT INTO incidents 
                                   SELECT incident_id, incident_type, date, time, location, latitude, longitude,
                                        casualties, damage_assessment, action_taken, remarks, NULL, NULL, user_id, archived_user_id, updated_at
                                   FROM archive_incidents WHERE incident_id = ?";
            } else {
                // Both exist - keep current state
                $restore_incident = "INSERT INTO incidents SELECT * FROM archive_incidents WHERE incident_id = ?";
            }
        }

        $stmt = $conn->prepare($restore_incident);
        $stmt->bind_param("i", $incident_id);
        $stmt->execute();

        // 3. Delete from archive_incidents
        $delete_archived = "DELETE FROM archive_incidents WHERE incident_id = ?";
        $stmt = $conn->prepare($delete_archived);
        $stmt->bind_param("i", $incident_id);
        $stmt->execute();

        $conn->commit();

        if (function_exists('apcu_delete')) {
            apcu_delete('archive_incidents_cache');
            apcu_delete('all_incidents_cache');
        }

        $action = 'Restore';
        $details = "Restored incident: ID #$incident_id";

        $stmt_log = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, date, time) VALUES (?, ?, ?, CURDATE(), CURTIME())");
        $stmt_log->bind_param("iss", $_SESSION['user_id'], $action, $details);
        $stmt_log->execute();
        $stmt_log->close();

        echo json_encode(['success' => true, 'message' => 'Incident restored successfully']);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Error restoring incident: ' . $e->getMessage()]);
        if (isset($conn)) $conn->close();
        exit;
    }

    if (isset($conn)) $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    if (isset($conn)) $conn->close();
}
?>