<?php
session_start();
error_reporting(0);
ini_set('display_errors', 0);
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

session_write_close();

if ($conn->connect_error) {
    echo json_encode(["error" => "Database connection failed: " . $conn->connect_error]);
    if (isset($conn)) $conn->close();
    exit;
}

// Get previous token from frontend
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $previousToken = isset($input['token']) ? $input['token'] : '';
} else {
    $previousToken = '';
}

// Function to get current reports token
function getReportsToken($conn) {
    $query = "SELECT COUNT(*) as total, MAX(updated_at) as last_update FROM reports WHERE status = 'Active'";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    return md5($row['total'] . '_' . $row['last_update']);
}

// Function to get active reports
function getActiveReports($conn) {
    $query = "SELECT r.report_id, r.reporter_name, r.reporter_contact, r.latitude, r.longitude, r.incident_type, r.description, r.baranggay, r.photo, r.date, r.time,
                     r.reporter_user_id, r.archived_user_id,
                     u.first_name, u.last_name, u.contact_no
              FROM reports r
              LEFT JOIN users u ON r.reporter_user_id = u.user_id
              WHERE r.status = 'Active'";
    $result = $conn->query($query);

    $reports = [];
    while ($row = $result->fetch_assoc()) {
        $dateTime = null;
        if (!empty($row["date"]) && !empty($row["time"])) {
            $dateTime = new DateTime($row["date"] . ' ' . $row["time"], new DateTimeZone('Asia/Manila'));
        }

        $formattedDate = $dateTime ? $dateTime->format('m/d/Y') : $row["date"];
        $formattedTime = $dateTime ? $dateTime->format('h:i A') : $row["time"];

        $reports[] = [
            "report_id" => (int)$row["report_id"],
            "reporter_name" => $row["reporter_name"],
            "reporter_contact" => $row["reporter_contact"],
            "latitude" => (float)$row["latitude"],
            "longitude" => (float)$row["longitude"],
            "incident_type" => $row["incident_type"],
            "description" => $row["description"],
            "baranggay" => $row["baranggay"],
            "photo" => $row["photo"],
            "date" => $formattedDate,
            "time" => $formattedTime,
            "reporter_user_id" => $row["reporter_user_id"],
            "archived_user_id" => $row["archived_user_id"],
            "first_name" => $row["first_name"],
            "last_name" => $row["last_name"],
            "user_contact_number" => $row["contact_no"]
        ];
    }
    return $reports;
}

// Long polling loop
$timeout = 30;
$start = time();

try {
    while (time() - $start < $timeout) {
        $currentToken = getReportsToken($conn);

        if ($currentToken !== $previousToken) {
            $reports = getActiveReports($conn);
            echo json_encode([
                "token" => $currentToken,
                "reports" => $reports,
                "timestamp" => time()
            ]);
            if (isset($conn)) $conn->close();
            exit;
        }

        sleep(5); // Check every 5 seconds to reduce query load
    }

    // If timeout reached with no changes, return current state (not just empty)
    echo json_encode([
        "token" => $previousToken,
        "reports" => getActiveReports($conn),
        "timestamp" => time()
    ]);
} catch (Exception $e) {
    echo json_encode([
        "error" => $e->getMessage()
    ]);
    if (isset($conn)) $conn->close();
    exit;
}
if (isset($conn)) $conn->close();
?>