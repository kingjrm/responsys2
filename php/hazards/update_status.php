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
        $hazard_id = $_POST['hazard_id'];
        $status = $_POST['status'];

        $conn->begin_transaction();

        $sql = "UPDATE hazards SET status = ? WHERE hazard_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $status, $hazard_id);

        $fetch_query = "SELECT hazard_type FROM hazards WHERE hazard_id = ?";
        $fetch_stmt = $conn->prepare($fetch_query);
        $fetch_stmt->bind_param("i", $hazard_id);
        $fetch_stmt->execute();
        $fetch_stmt->bind_result($hazard);
        $fetch_stmt->fetch();
        $fetch_stmt->close();

        // Log the update activity
        $action = 'Update';
        $details = "You performed a status update for Hazard #" . $hazard_id . " (" . $hazard . ")";

        $stmt_log = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, date, time) VALUES (?, ?, ?, CURDATE(), CURTIME())");
        $stmt_log->bind_param("iss", $userID, $action, $details);
        $stmt_log->execute();
        $stmt_log->close();

        if ($stmt->execute()) {
            $conn->commit();

            if (function_exists('apcu_delete')) {
                apcu_delete('all_hazards_cache');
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