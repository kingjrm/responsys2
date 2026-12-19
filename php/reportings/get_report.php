<?php
session_start();
header('Content-Type: application/json');
include('../db_config.php');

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

if (!isset($_GET['id'])) {
    echo json_encode(null);
    if (isset($conn)) $conn->close();
    exit;
}

$report_id = intval($_GET['id']);
$sql = "SELECT r.report_id, r.reporter_name, r.reporter_contact, r.latitude, r.longitude, r.incident_type, r.description, r.status, r.photo,
               r.date, r.time, r.reporter_user_id, r.archived_user_id,
               u.first_name, u.last_name, u.contact_no
        FROM reports r
        LEFT JOIN users u ON r.reporter_user_id = u.user_id
        WHERE r.report_id = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $report_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $row = $result->fetch_assoc()) {
    echo json_encode($row);
} else {
    echo json_encode(null);
}

if (isset($conn)) $conn->close();
?>