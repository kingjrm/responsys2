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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hazard_id'])) {
    $hazard_id = intval($_POST['hazard_id']);
    
    try {
        $conn->begin_transaction();

        // 1. Get the hazard data including user references
        $get_hazard = "SELECT * FROM archive_hazards WHERE hazard_id = ?";
        $stmt = $conn->prepare($get_hazard);
        $stmt->bind_param("i", $hazard_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $hazard = $result->fetch_assoc();

        if (!$hazard) {
            throw new Exception("Archived hazard not found");
        }

        // 2. Handle different user reference scenarios
        $user_id = $hazard['user_id'];
        $archived_user_id = $hazard['archived_user_id'];

        // Scenario 1: Has user_id but no archived_user_id
        if ($user_id && !$archived_user_id) {
            $check_user = "SELECT user_id FROM users WHERE user_id = ?";
            $stmt = $conn->prepare($check_user);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $user_exists = $stmt->get_result()->num_rows > 0;

            if (!$user_exists) {
                // User is archived, update references
                $restore_hazard = "INSERT INTO hazards 
                                 SELECT hazard_id, hazard_type, description, status, 
                                        location, date_created, updated_at, NULL, user_id 
                                 FROM archive_hazards WHERE hazard_id = ?";
            } else {
                // User exists, keep as is
                $restore_hazard = "INSERT INTO hazards SELECT * FROM archive_hazards WHERE hazard_id = ?";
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
                $restore_hazard = "INSERT INTO hazards 
                                 SELECT hazard_id, hazard_type, description, status, 
                                        location, date_created, updated_at, archived_user_id, NULL 
                                 FROM archive_hazards WHERE hazard_id = ?";
            } else {
                // User still archived, keep as is
                $restore_hazard = "INSERT INTO hazards SELECT * FROM archive_hazards WHERE hazard_id = ?";
            }
        }
        // Scenario 3: No user references or both present
        else {
            if (!$user_id && !$archived_user_id) {
                // No user references at all - just restore with NULLs
                $restore_hazard = "INSERT INTO hazards 
                    SELECT hazard_id, hazard_type, description, status, 
                        location, date_created, updated_at, NULL, NULL 
                    FROM archive_hazards WHERE hazard_id = ?";
            } else {
                // Both exist - keep current state
                $restore_hazard = "INSERT INTO hazards SELECT * FROM archive_hazards WHERE hazard_id = ?";
            }
        }

        $stmt = $conn->prepare($restore_hazard);
        $stmt->bind_param("i", $hazard_id);
        $stmt->execute();

        $restored_hazard_id = $conn->insert_id;

        // Update junction table references
        $update_junction = "UPDATE hazard_barangay 
                        SET hazard_id = archived_hazard_id,
                            archived_hazard_id = NULL 
                        WHERE archived_hazard_id = ?";
        $stmt = $conn->prepare($update_junction);
        $stmt->bind_param("i", $hazard_id);
        $stmt->execute();

        // 3. Delete from archive_hazards
        $delete_archived = "DELETE FROM archive_hazards WHERE hazard_id = ?";
        $stmt = $conn->prepare($delete_archived);
        $stmt->bind_param("i", $hazard_id);
        $stmt->execute();

        $conn->commit();

        if (function_exists('apcu_delete')) {
            apcu_delete('archive_hazards_cache');
            apcu_delete('all_hazards_cache');
        }

        $action = 'Restore';
        $details = "Restored hazard: ID #$hazard_id";

        $stmt_log = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, date, time) VALUES (?, ?, ?, CURDATE(), CURTIME())");
        $stmt_log->bind_param("iss", $_SESSION['user_id'], $action, $details);
        $stmt_log->execute();
        $stmt_log->close();

        echo json_encode(['success' => true, 'message' => 'Hazard restored successfully']);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Error restoring hazard: ' . $e->getMessage()]);
        if (isset($conn)) $conn->close();
        exit;
    }

    if (isset($conn)) $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    if (isset($conn)) $conn->close();
}
?>