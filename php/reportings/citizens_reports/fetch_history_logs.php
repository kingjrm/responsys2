<?php
session_start();
require_once '../../db_config.php';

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

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['data' => []]);
    exit;
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT 
            r.report_id,
            CONCAT(r.date, ' ', r.time) AS datetime,
            r.incident_type,
            r.description,
            r.baranggay,
            r.status
        FROM reports r
        INNER JOIN users u ON r.reporter_user_id = u.user_id
        WHERE r.reporter_user_id = ?
        ORDER BY r.report_id DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$logs = [];
while ($row = $result->fetch_assoc()) {
    $logs[] = $row;
}

echo json_encode(['data' => $logs]);
$stmt->close();
$conn->close();
exit;
?>