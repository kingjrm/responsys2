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
    $sql = "SELECT r.report_id, r.description 
            FROM reports r 
            LEFT JOIN incidents i ON r.report_id = i.report_id 
            WHERE r.status = 'Resolved' 
            AND i.report_id IS NULL 
            ORDER BY r.report_id DESC";
    $stmt = $conn->prepare($sql);
    
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        $reports = array();
        
        while ($row = $result->fetch_assoc()) {
            $reports[] = array(
                'report_id' => $row['report_id'],
                'description' => $row['description']
            );
        }
        
        echo json_encode(['success' => true, 'reports' => $reports]);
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