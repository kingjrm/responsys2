<?php
session_start();
header('Content-Type: application/json');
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hazard_id'])) {
    $hazard_id = intval($_POST['hazard_id']);
    
    try {
        $conn->begin_transaction();

        // 1. Check if the hazard exists and get its user_id
        $check_hazard = "SELECT user_id FROM hazards WHERE hazard_id = ?";
        $stmt = $conn->prepare($check_hazard);
        $stmt->bind_param("i", $hazard_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $hazard = $result->fetch_assoc();

        if (!$hazard) {
            throw new Exception("Hazard not found");
        }

        $user_id = $hazard['user_id'];

        // 2. Copy hazard to archive_hazards with ALL columns preserved
        $copy_hazard = "INSERT INTO archive_hazards 
                        SELECT * FROM hazards WHERE hazard_id = ?";
        $stmt = $conn->prepare($copy_hazard);
        $stmt->bind_param("i", $hazard_id);
        $stmt->execute();

        $archived_hazard_id = $conn->insert_id;

        // 3. Update the junction table - just update the IDs
        $update_junction = "UPDATE hazard_barangay 
                        SET archived_hazard_id = hazard_id, 
                            hazard_id = NULL 
                        WHERE hazard_id = ?";
        $stmt = $conn->prepare($update_junction);
        $stmt->bind_param("i", $hazard_id);
        $stmt->execute();

        // 4. Delete from hazards
        $delete_hazard = "DELETE FROM hazards WHERE hazard_id = ?";
        $stmt = $conn->prepare($delete_hazard);
        $stmt->bind_param("i", $hazard_id);
        $stmt->execute();

        $conn->commit();

        if (function_exists('apcu_delete')) {
            apcu_delete('archive_hazards_cache');
            apcu_delete('all_hazards_cache');
        }

        $action = 'Archive';
        $details = "Archived hazard: ID #$hazard_id";

        $stmt_log = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, date, time) VALUES (?, ?, ?, CURDATE(), CURTIME())");
        $stmt_log->bind_param("iss", $_SESSION['user_id'], $action, $details);
        $stmt_log->execute();
        $stmt_log->close();
        
        echo json_encode(['success' => true, 'message' => 'Hazard archived successfully']);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Error archiving hazard: ' . $e->getMessage()]);
        if (isset($conn)) $conn->close();
        exit;
    }

    if (isset($conn)) $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    if (isset($conn)) $conn->close();
}
?>