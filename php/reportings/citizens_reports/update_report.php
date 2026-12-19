<?php
header("Access-Control-Allow-Origin: *");
header('Content-Type: application/json');
include('../../db_config.php');

function sanitizeInput($input) {
    $input = trim($input);
    $input = stripslashes($input);
    $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    return $input;
}

function generateRandomFilename($length = 16) {
    return bin2hex(random_bytes($length / 2));
}

try {
    if (!isset($_POST['report_id'])) {
        throw new Exception("Report ID is required");
    }

    $report_id = filter_var($_POST['report_id'], FILTER_VALIDATE_INT);

    $description = sanitizeInput($_POST['description']);
    $barangay = sanitizeInput($_POST['barangay']);
    $latitude = filter_var($_POST['latitude'], FILTER_VALIDATE_FLOAT);
    $longitude = filter_var($_POST['longitude'], FILTER_VALIDATE_FLOAT);

    // Handle new fields
    $reporter_name = sanitizeInput($_POST['reporter_name'] ?? '');
    $reporter_contact = sanitizeInput($_POST['reporter_contact'] ?? '');

    // Incident type logic (handle "Other")
    $incident_type = '';
    if (isset($_POST['incident_type'])) {
        $incident_type = sanitizeInput($_POST['incident_type']);
    }
    if ($incident_type === 'Other' && isset($_POST['incident_type_other']) && trim($_POST['incident_type_other']) !== '') {
        $incident_type = sanitizeInput($_POST['incident_type_other']);
    }

    // First, get the existing photo path
    $sql = "SELECT photo FROM reports WHERE report_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $report_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $existingPhoto = $row['photo'];

    // Handle photo update
    $photoPath = $existingPhoto; // Default to existing photo
    
    if (isset($_POST['isNewPhoto']) && $_POST['isNewPhoto'] === 'true' && isset($_FILES['photoData'])) {
        
        if (!getimagesize($_FILES['photoData']['tmp_name'])) {
            throw new Exception("Uploaded file is not a valid image.");
        }

        // Upload directory
        $uploadDir = dirname(__FILE__) . '/../../../images/report_pictures/' . date('F_Y') . '/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        // New photo name
        $randomName = generateRandomFilename(16);
        $fileName = 'report_' . $report_id . '_updated_' . $randomName . '.jpg';
        $targetPath = $uploadDir . $fileName;
        $photoPath = 'images/report_pictures/' . date('F_Y') . '/' . $fileName;

        // Delete old photo if exists and different from default
        if ($existingPhoto && file_exists(dirname(__FILE__) . '/../../../' . $existingPhoto)) {
            unlink(dirname(__FILE__) . '/../../../' . $existingPhoto);
        }

        // Save new photo
        if (!move_uploaded_file($_FILES['photoData']['tmp_name'], $targetPath)) {
            throw new Exception("Failed to save new photo");
        }
    }

    // Update database with all fields including photo
    $sql = "UPDATE reports 
            SET description = ?, baranggay = ?, latitude = ?, longitude = ?, photo = ?, reporter_name = ?, reporter_contact = ?, incident_type = ?
            WHERE report_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "ssddssssi",
        $description,
        $barangay,
        $latitude,
        $longitude,
        $photoPath,
        $reporter_name,
        $reporter_contact,
        $incident_type,
        $report_id
    );

    if (!$stmt->execute()) {
        throw new Exception("Failed to update report");
    }

    echo json_encode([
        "success" => true,
        "report_id" => $report_id,
        "description" => $description,
        "barangay" => $barangay,
        "latitude" => $latitude,
        "longitude" => $longitude,
        "photo" => $photoPath
    ]);

} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "error" => $e->getMessage()
    ]);
    if (isset($conn)) $conn->close();
    exit;
}
if (isset($conn)) $conn->close();
?>