<?php
session_start();
require_once('../db_config.php');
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

try {
    // Get distinct years from incidents and reports
    $years = [];

    $incidentYears = $conn->query("SELECT DISTINCT YEAR(date) as year FROM incidents WHERE date IS NOT NULL");
    while ($row = $incidentYears->fetch_assoc()) {
        if ($row['year']) $years[] = intval($row['year']);
    }

    $reportYears = $conn->query("SELECT DISTINCT YEAR(date) as year FROM reports WHERE date IS NOT NULL");
    while ($row = $reportYears->fetch_assoc()) {
        if ($row['year'] && !in_array(intval($row['year']), $years)) {
            $years[] = intval($row['year']);
        }
    }

    $hazardYears = $conn->query("SELECT DISTINCT YEAR(date_created) as year FROM hazards WHERE date_created IS NOT NULL");
    while ($row = $hazardYears->fetch_assoc()) {
        if ($row['year'] && !in_array(intval($row['year']), $years)) {
            $years[] = intval($row['year']);
        }
    }

    sort($years); // Ascending order

    echo json_encode(['years' => $years]);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
    if (isset($conn)) $conn->close();
    exit;
}
if (isset($conn)) $conn->close();
?>