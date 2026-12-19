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

// Check if user is logged in
if (!isset($_SESSION['user']) || $_SESSION['user'] !== true) {
    $response['success'] = false;
    $response['message'] = 'Unauthorized access';
    echo json_encode($response);
    if (isset($conn)) $conn->close();
    exit;
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['success'] = false;
    $response['message'] = 'Invalid request method';
    echo json_encode($response);
    if (isset($conn)) $conn->close();
    exit;
}

try {
    // Get form data
    $incident_type = $_POST['incident_type'];
    $date = $_POST['date'];
    $time = $_POST['time'];
    $latitude = !empty($_POST['latitude']) ? $_POST['latitude'] : null;
    $longitude = !empty($_POST['longitude']) ? $_POST['longitude'] : null;
    $location = $_POST['location'];
    $casualties = $_POST['casualties'];
    $damage_assessment = $_POST['damage_assessment'];
    $action_taken = $_POST['action_taken'];
    $remarks = $_POST['remarks'];
    $report_id = !empty($_POST['report_id']) ? $_POST['report_id'] : null;
    $user_id = $_SESSION['user_id'];
    $incident_id = !empty($_POST['incident_id']) ? $_POST['incident_id'] : null;

    if ($incident_id) {
        // UPDATE existing incident
        $sql = "UPDATE incidents SET 
                    incident_type = ?,
                    date = ?,
                    time = ?,
                    location = ?,
                    casualties = ?,
                    damage_assessment = ?,
                    action_taken = ?,
                    remarks = ?,
                    report_id = ?,
                    latitude = ?,
                    longitude = ?
                WHERE incident_id = ?";

        // Log the update activity
        $action = 'Update';
        $details = "You performed an update for Incident #" . $incident_id;

        // Insert log activity with NOW() for timestamp
        $stmt_log = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, date, time) VALUES (?, ?, ?, CURDATE(), CURTIME())");
        $stmt_log->bind_param("iss", $user_id, $action, $details); // Use variables here
        $stmt_log->execute();
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ssssisssiddi",
            $incident_type, $date, $time, $location,
            $casualties, $damage_assessment, $action_taken, $remarks, $report_id,
            $latitude, $longitude, $incident_id
        );
    } else {
        // INSERT new incident
        $sql = "INSERT INTO incidents (incident_type, date, time, location, casualties, damage_assessment, action_taken, remarks, report_id, user_id, latitude, longitude) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssisssiidd", 
            $incident_type, $date, $time, $location, 
            $casualties, $damage_assessment, $action_taken, $remarks, $report_id, $user_id,
            $latitude, $longitude
        );
    }

    if ($stmt->execute()) {
        if (!$incident_id) {
            // Get ID after INSERT
            $incident_id = $conn->insert_id;
    
            $action = 'Create';
            $details = 'You created Post-Incident Report #' . $incident_id;
        } else {
            $action = 'Update';
            $details = 'You performed an update for Incident #' . $incident_id;
        }
    
        // Log the activity
        $stmt_log = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, date, time) 
                                    VALUES (?, ?, ?, CURDATE(), CURTIME())");
        $stmt_log->bind_param("iss", $user_id, $action, $details);
        $stmt_log->execute();

        if (function_exists('apcu_delete')) {
            apcu_delete('all_incidents_cache');
        }
    
        $response['success'] = true;
        $response['message'] = $action === 'Create' 
            ? 'Incident created successfully' 
            : 'Incident updated successfully';
    } else {
        throw new Exception("Error executing statement: " . $stmt->error);
    }
    
    $stmt->close();

} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = 'Error: ' . $e->getMessage();
    if (isset($conn)) $conn->close();
    exit;
}

echo json_encode($response);
if (isset($conn)) $conn->close();
?>