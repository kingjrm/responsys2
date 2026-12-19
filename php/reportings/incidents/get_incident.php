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

$response = array();

if (!isset($_GET['id'])) {
    $response['success'] = false;
    $response['message'] = 'Incident ID is required';
    echo json_encode($response);
    if (isset($conn)) $conn->close();
    exit;
}

try {
    $incident_id = $_GET['id'];
    
    // Modified query to include report details
    $sql = "SELECT i.*, r.report_id as linked_report_id 
            FROM incidents i 
            LEFT JOIN reports r ON i.report_id = r.report_id 
            WHERE i.incident_id = ?";
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("i", $incident_id);
        
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $response['success'] = true;
                $response['incident'] = $row;
                // Add linked report info if exists
                if ($row['report_id']) {
                    $response['incident']['linked_report'] = "Report #" . $row['report_id'];
                }
            } else {
                $response['success'] = false;
                $response['message'] = 'Incident not found';
            }
        } else {
            throw new Exception("Error executing statement: " . $stmt->error);
        }
        
        $stmt->close();
    }
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
if (isset($conn)) $conn->close();
?>