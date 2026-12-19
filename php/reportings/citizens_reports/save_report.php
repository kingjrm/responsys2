<?php
header("Access-Control-Allow-Origin: *");
header('Content-Type: application/json');
include('../../db_config.php');

require_once __DIR__ . '/../../load_env.php';
loadEnv(dirname(__DIR__, 3) . '/.env');

$turnstile_response = $_POST['cf-turnstile-response'] ?? '';
$secret_key = $_ENV['TURNSTILE_SECRET_KEY'] ?? '';
if ($secret_key === '') {
    http_response_code(503);
    echo json_encode(['success' => false, 'error' => 'CAPTCHA is not configured for this deployment.']);
    if (isset($conn)) $conn->close();
    exit;
}

if (empty($turnstile_response)) {
    echo json_encode([
        "success" => false,
        "error" => "Please verify that you are not a robot."
    ]);
    if (isset($conn)) $conn->close();
    exit;
}

$verify_url = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
$data = [
    'secret' => $secret_key,
    'response' => $turnstile_response,
    'remoteip' => $_SERVER['REMOTE_ADDR']
];

$options = [
    'http' => [
        'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
        'method'  => 'POST',
        'content' => http_build_query($data),
    ]
];
$context  = stream_context_create($options);
$response = file_get_contents($verify_url, false, $context);
$response_keys = json_decode($response, true);

if (!$response_keys['success']) {
    $error_codes = isset($response_keys['error-codes']) ? implode(", ", $response_keys['error-codes']) : 'Unknown error';
    echo json_encode([
        "success" => false,
        "error" => "Captcha verification failed. Error: $error_codes. Please try again."
    ]);
    if (isset($conn)) $conn->close();
    exit;
}

// Function to sanitize inputs
function sanitizeInput($input) {
    $input = trim($input);
    $input = stripslashes($input);
    $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    return $input;
}

// Validate required fields
if (!isset($_POST['latitude']) || !isset($_POST['longitude']) || 
    !isset($_POST['description']) || !isset($_FILES['photoData'])) {
    echo json_encode([
        "success" => false,
        "error" => "Missing required fields"
    ]);
    if (isset($conn)) $conn->close();
    exit;
}

// Ensure the uploaded file exists
if (!isset($_FILES['photoData']) || $_FILES['photoData']['error'] !== UPLOAD_ERR_OK) {
    throw new Exception("No image captured or upload failed.");
}

// Sanity check: confirm it is a real image
if (!getimagesize($_FILES['photoData']['tmp_name'])) {
    throw new Exception("Captured file is not a valid image.");
}

function generateRandomFilename($length = 16) {
    return bin2hex(random_bytes($length / 2));
}

try {
    $reporter_name = sanitizeInput($_POST['reporter_name'] ?? '');
    $reporter_contact = sanitizeInput($_POST['reporter_contact'] ?? '');
    $latitude = filter_var($_POST['latitude'], FILTER_VALIDATE_FLOAT);
    $longitude = filter_var($_POST['longitude'], FILTER_VALIDATE_FLOAT);
    // Accept either incident_type or incident_type_other, but only store one value
    $incident_type = '';
    if (isset($_POST['incident_type'])) {
        $incident_type = sanitizeInput($_POST['incident_type']);
    }
    // If incident_type is "Other" and incident_type_other is set, use that
    if ($incident_type === 'Other' && isset($_POST['incident_type_other']) && trim($_POST['incident_type_other']) !== '') {
        $incident_type = sanitizeInput($_POST['incident_type_other']);
    }
    $description = sanitizeInput($_POST['description']);
    // $photoData = $_POST['photoData'];
    $barangay = sanitizeInput($_POST['barangay'] ?? "Unknown Barangay");
    $status = "Active";

    // First insert without photo to get report_id
    $sql = "INSERT INTO reports (reporter_name, reporter_contact, latitude, longitude, incident_type, description, baranggay, status, date, time) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), CURTIME())";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssssss", $reporter_name, $reporter_contact, $latitude, $longitude, $incident_type, $description, $barangay, $status);
    if (!$stmt->execute()) {
        throw new Exception("Database insert failed: " . $stmt->error);
    }

    $report_id = $stmt->insert_id;

    // Create upload directory if it doesn't exist
    $uploadDir = dirname(__FILE__) . '/../../../images/report_pictures/' . date('F_Y') . '/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // Use report_id for filename
    $randomName = generateRandomFilename(16);
    $fileName = 'report_' . $report_id . '_' . $randomName . '.jpg';
    $targetPath = $uploadDir . $fileName;
    $dbPath = 'images/report_pictures/' . date('F_Y') . '/' . $fileName;

    // Move uploaded file
    if (!move_uploaded_file($_FILES['photoData']['tmp_name'], $targetPath)) {
        throw new Exception("Failed to save photo");
    }

    // Update the record with photo path
    $sql = "UPDATE reports SET photo = ? WHERE report_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $dbPath, $report_id);

    // Get all active users and their account type
    $get_users = $conn->query("SELECT user_id, account_type, contact_no, email FROM users WHERE account_status = 'active'");    
    
    // Log as Notification for all users
    $action = 'Report';
    $message = "New incident report on " . $barangay . ".";
    
    while ($user = $get_users->fetch_assoc()) {
        $user_id = $user['user_id'];
        $account_type = $user['account_type'];
    
        if ($account_type !== 'Citizen Account') {
            // Notify MDRRMO and Barangay accounts
            $stmt_notif = $conn->prepare("INSERT INTO notifications (user_id, action, message) VALUES (?, ?, ?)");
            $stmt_notif->bind_param("iss", $user_id, $action, $message);
            $stmt_notif->execute();
            $stmt_notif->close();
    
            if (function_exists('apcu_delete')) {
                apcu_delete('notifications_' . $user_id);
            }
        } else if ($account_type === 'Citizen Account' && isset($reporter_user_id) && $user_id == $reporter_user_id) {
            // Notify the reporting citizen only
            $citizen_message = "You reported an incident on " . $barangay . ".";
            $stmt_citizen_notif = $conn->prepare("INSERT INTO notifications (user_id, action, message) VALUES (?, ?, ?)");
            $stmt_citizen_notif->bind_param("iss", $user_id, $action, $citizen_message);
            $stmt_citizen_notif->execute();
            $stmt_citizen_notif->close();
    
            if (function_exists('apcu_delete')) {
                apcu_delete('notifications_' . $user_id);
            }
        }
    }

    if (!$stmt->execute()) {
        // Clean up photo if update fails
        if (file_exists($targetPath)) {
            unlink($targetPath);
        }
        throw new Exception("Failed to update photo path");
    }

    echo json_encode([
        "success" => true,
        "report_id" => $report_id,
        "reporter_name" => $reporter_name,
        "reporter_contact" => $reporter_contact,
        "latitude" => $latitude,
        "longitude" => $longitude,
        "incident_type" => $incident_type,
        "description" => $description,
        "barangay" => $barangay,
        "photo" => $dbPath,
        "status" => $status,
        "date" => date('Y-m-d'),
        "time" => date('H:i:s')
    ]);
    
} catch (Exception $e) {
    // Clean up if anything fails
    if (isset($report_id) && isset($targetPath) && file_exists($targetPath)) {
        unlink($targetPath);
    }
    echo json_encode([
        "success" => false,
        "error" => $e->getMessage()
    ]);
    if (isset($conn)) $conn->close();
    exit;
}
if (isset($conn)) $conn->close();
?>