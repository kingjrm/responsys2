<?php
session_start();
header('Content-Type: application/json');
include('../db_config.php');

if (!isset($_GET['id'])) {
    echo json_encode(null);
    if (isset($conn)) $conn->close();
    exit;
}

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

$hazard_id = intval($_GET['id']);
$sql = "SELECT hazard_id, hazard_type, description, status, location FROM hazards WHERE hazard_id = $hazard_id LIMIT 1";
$result = $conn->query($sql);

if ($result && $row = $result->fetch_assoc()) {
    echo json_encode($row);
} else {
    echo json_encode(null);
}

if (isset($conn)) $conn->close();
?>