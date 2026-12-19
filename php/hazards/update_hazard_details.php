<?php
session_start();
include('../db_config.php');

header('Content-Type: application/json');

if (!isset($_SESSION['user']) || $_SESSION['user'] !== true) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Not authorized']);
    if (isset($conn)) $conn->close();
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $hazard_id = $_POST['hazard_id'];
    $hazard_type = $_POST['hazard_type'];
    $description = $_POST['description'];

    try {
        $conn->begin_transaction();

        $stmt = $conn->prepare("UPDATE hazards SET hazard_type = ?, description = ? WHERE hazard_id = ?");
        $stmt->bind_param("ssi", $hazard_type, $description, $hazard_id);
        
        if ($stmt->execute()) {
            $conn->commit();
            
            if (function_exists('apcu_delete')) {
                apcu_delete('all_hazards_cache');
            }

            echo json_encode(['success' => true]);
        } else {
            throw new Exception("Error updating hazard");
        }

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        if (isset($conn)) $conn->close();
        exit;
    }

    if (isset($stmt) && $stmt instanceof PostgresStatement) {
        $stmt->close();
    }
    if (isset($conn)) $conn->close();
}
?>