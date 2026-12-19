<?php
session_start();
include('../db_config.php');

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

// Check if user has admin role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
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

$response = ['success' => false, 'message' => 'An unexpected error occurred.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $firstName = ucwords(strtolower($_POST['first_name'] ?? ''));
    $middleName = ucwords(strtolower($_POST['middle_name'] ?? ''));
    $lastName = ucwords(strtolower($_POST['last_name'] ?? ''));
    $suffix = $_POST['suffix'] ?? null;
    $accountType = $_POST['account_type'] ?? '';
    $contactNo = $_POST['contact_no'] ?? '';
    $email = $_POST['email'] ?? '';
    $role = $_POST['role'] ?? '';
    $position = $_POST['position'] ?? '';
    $address = trim($_POST['address'] ?? '');
    $status = "active";

    // Set account_type value for DB
    if ($accountType === 'Barangay Account') {
        $accountTypeValue = 'Barangay Account';
        $role = 'member'; // Always member for barangay
    } else {
        $accountTypeValue = 'MDRRMO Account';
        // $role can be admin/member as selected
    }

    // Basic server-side validation
    if (empty($firstName) || empty($lastName) || empty($contactNo) || empty($email) || empty($role) || empty($address)) {
        $response['message'] = 'Required fields are missing.';
        echo json_encode($response);
        if (isset($conn)) $conn->close();
        exit();
    }

    $address .= ", Padre Garcia, Batangas";

    if ($suffix === "" || strtolower($suffix) === "n/a") {
        $suffix = null;
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response['message'] = 'Invalid email format.';
        echo json_encode($response);
        if (isset($conn)) $conn->close();
        exit();
    }

    // Validate contact number format (simple check for 11 digits starting with 09)
     if (!preg_match('/^09[0-9]{9}$/', $contactNo)) {
        $response['message'] = 'Invalid contact number format. Must be 11 digits starting with 09.';
        echo json_encode($response);
        if (isset($conn)) $conn->close();
        exit();
    }

    // Profile Picture Handling
    $profilePicturePath = 'images/profile_pics/default.webp'; // Default path
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['profile_picture'];
        $uploadDir = '../../images/profile_pics/';
        $allowedTypes = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif'];
        $maxSize = 5 * 1024 * 1024; // 5MB
        
        $fileType = mime_content_type($file['tmp_name']);
        $fileExtension = array_search($fileType, $allowedTypes, true);

        if ($fileExtension === false || $file['size'] > $maxSize) {
            // Invalid file type or size, use default
            // Optionally add an error message to the response if needed, but proceed with default
            $response['message'] = 'Invalid file type or size for profile picture.';
        } else {
            // Generate a unique filename
            $baseName = strtolower($firstName . $lastName);
            $baseName = preg_replace('/\s+/', '', $baseName); // Remove all whitespace
            $fileName = $baseName . '.' . $fileExtension;
            $uploadPath = $uploadDir . $fileName;

            // Create the directory if it doesn't exist
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            // Move the uploaded file
            if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                $profilePicturePath = 'images/profile_pics/' . $fileName; // Path to store in DB
            } else {
                // Failed to move file, use default
                $profilePicturePath = 'images/profile_pics/default.webp';
                $response['message'] = 'Failed to upload profile picture.';
            }
        }
    }

    // Generate Default Password (FirstNameLastName_YYYY)
    $currentYear = date('Y');
    $defaultPassword = str_replace(' ', '', $firstName . $lastName) . '_' . $currentYear;

    // Hash the password
    $hashedPassword = hash('sha256', $defaultPassword);

    // Check if email already exists in both tables
    $checkEmailSql = "
        SELECT email FROM users WHERE email = ?
        UNION
        SELECT email FROM archive_users WHERE email = ?
    ";
    $checkStmt = $conn->prepare($checkEmailSql);
    $checkStmt->bind_param("ss", $email, $email);
    $checkStmt->execute();
    $checkStmt->store_result();

    if ($checkStmt->num_rows > 0) {
        $response['message'] = 'Email already exists. Please use a different email.';
        echo json_encode($response);
        $checkStmt->close();
        if (isset($conn)) $conn->close();
        exit();
    }
    $checkStmt->close();

    // Check if contact number already exists in both tables
    $checkContactSql = "
        SELECT contact_no FROM users WHERE contact_no = ?
        UNION
        SELECT contact_no FROM archive_users WHERE contact_no = ?
    ";
    $checkContactStmt = $conn->prepare($checkContactSql);
    $checkContactStmt->bind_param("ss", $contactNo, $contactNo);
    $checkContactStmt->execute();
    $checkContactStmt->store_result();

    if ($checkContactStmt->num_rows > 0) {
        $response['message'] = 'Contact number already exists. Please use a different contact number.';
        echo json_encode($response);
        $checkContactStmt->close();
        if (isset($conn)) $conn->close();
        exit();
    }
    $checkContactStmt->close();

    // Insert into the selected table
    $sql = "INSERT INTO users (first_name, middle_name, last_name, suffix, email, contact_no, address, role, position, password, profile_picture, account_status, account_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param("sssssssssssss", $firstName, $middleName, $lastName, $suffix, $email, $contactNo, $address, $role, $position, $hashedPassword, $profilePicturePath, $status, $accountTypeValue);
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Account created successfully!';

            // Activity log entry for account creation
            $action = 'Create';
            $details = "Created account for: {$firstName} {$lastName}" . ($suffix ? " {$suffix}" : "");
            $stmt_log = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, date, time) VALUES (?, ?, ?, CURDATE(), CURTIME())");
            $stmt_log->bind_param("iss", $_SESSION['user_id'], $action, $details);
            $stmt_log->execute();
            $stmt_log->close();
        } else {
            $response['message'] = 'Error creating account: ' . $conn->error;
        }
        $stmt->close();
    } else {
        $response['message'] = 'Database error: Could not prepare statement.';
    }

    if (isset($conn)) $conn->close();
}

echo json_encode($response);
?>