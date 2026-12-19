<?php
header("Access-Control-Allow-Origin: *");
error_reporting(0);
header('Content-Type: application/json');
include('../../db_config.php');

if (!isset($_GET['ids']) || empty($_GET['ids'])) {
    echo json_encode([]);
    if (isset($conn)) $conn->close();
    exit;
}

$ids = array_map('intval', explode(',', $_GET['ids']));
$placeholders = str_repeat('?,', count($ids) - 1) . '?';

// Get previous token from frontend
$previousToken = isset($_GET['token']) ? $_GET['token'] : '';

// Function to get current status token
function getStatusToken($conn, $ids) {
    if (empty($ids)) return '';
    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
    $sql = "SELECT COUNT(*) as total, MAX(updated_at) as last_update FROM reports WHERE report_id IN ($placeholders)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return md5($row['total'] . '_' . $row['last_update']);
}

// Function to get report statuses
function getReportsStatus($conn, $ids) {
    if (empty($ids)) return [];
    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
    $sql = "SELECT report_id, reporter_user_id, reporter_name, reporter_contact, latitude, longitude, incident_type, description, baranggay, status, 
                   DATE_FORMAT(date, '%Y-%m-%d') as date, 
                   TIME_FORMAT(time, '%H:%i:%s') as time 
            FROM reports 
            WHERE report_id IN ($placeholders)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    $stmt->execute();
    $result = $stmt->get_result();
    $reports = [];
    while ($row = $result->fetch_assoc()) {
        $reports[] = [
            'report_id' => (int)$row['report_id'],
            'reporter_user_id' => (int)$row['reporter_user_id'],
            'reporter_name' => $row['reporter_name'],
            'reporter_contact' => $row['reporter_contact'],
            'latitude' => (float)$row['latitude'],
            'longitude' => (float)$row['longitude'],
            'incident_type' => $row['incident_type'],
            'description' => $row['description'],
            'barangay' => $row['baranggay'],
            'status' => $row['status'],
            'date' => $row['date'],
            'time' => $row['time']
        ];
    }
    $stmt->close();
    return $reports;
}

// Long polling loop
$timeout = 30;
$start = time();

try {
    while (time() - $start < $timeout) {
        $currentToken = getStatusToken($conn, $ids);

        if ($currentToken !== $previousToken) {
            $reports = getReportsStatus($conn, $ids);
            echo json_encode([
                'token' => $currentToken,
                'reports' => $reports,
                'timestamp' => time()
            ]);
            if (isset($conn)) $conn->close();
            exit;
        }
        sleep(5); // Check every 5 seconds
    }

    // If timeout reached with no changes, return current state
    echo json_encode([
        'token' => $previousToken,
        'reports' => [],
        'timestamp' => time()
    ]);
} catch (Exception $e) {
    echo json_encode([
        'error' => $e->getMessage()
    ]);
    if (isset($conn)) $conn->close();
    exit;
}
if (isset($conn)) $conn->close();
?>