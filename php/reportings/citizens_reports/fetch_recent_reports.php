<?php
header("Access-Control-Allow-Origin: *");
require_once '../../db_config.php';
header('Content-Type: application/json');

$sql = "SELECT baranggay, date, time 
        FROM reports 
        ORDER BY date DESC, time DESC 
        LIMIT 2";

$result = $conn->query($sql);

$reports = [];
while ($row = $result->fetch_assoc()) {
    $reports[] = $row;
}

echo json_encode(['reports' => $reports]);
if (isset($conn)) $conn->close();
?>