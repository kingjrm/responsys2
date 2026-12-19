<?php
session_start();
include('../../db_config.php');

header('Content-Type: application/json');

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

try {
    // Fetch all report_ids that are linked to post-incidents
    $sql = "SELECT DISTINCT report_id FROM incidents WHERE report_id IS NOT NULL";
    $stmt = $conn->prepare($sql);
    
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        $linked_report_ids = array();
        
        while ($row = $result->fetch_assoc()) {
            $linked_report_ids[] = (int)$row['report_id'];
        }
        
        echo json_encode(['success' => true, 'linked_report_ids' => $linked_report_ids]);
    } else {
        throw new Exception("Error executing query");
    }
    
    $stmt->close();
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    if (isset($conn)) $conn->close();
    exit;
}
if (isset($conn)) $conn->close();
?>