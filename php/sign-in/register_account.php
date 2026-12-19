<?php
require_once '../../php/db_config.php';
header('Content-Type: application/json');
require_once __DIR__ . '/../../php/load_env.php';
loadEnv(dirname(__DIR__, 2) . '/.env');
$secret_key = $_ENV['TURNSTILE_SECRET_KEY'] ?? '';
if ($secret_key === '') {
    http_response_code(503);
    echo json_encode(['success' => false, 'message' => 'CAPTCHA is not configured for this deployment.']);
    exit;
}

$turnstile_response = $_POST['cf-turnstile-response'] ?? '';
if (empty($turnstile_response)) {
    echo json_encode(['success' => false, 'message' => 'Please verify that you are not a robot.']);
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
    echo json_encode(['success' => false, 'message' => "Captcha verification failed. Error: $error_codes. Please try again."]);
    exit;
}

$response = ['success' => false, 'message' => 'An unexpected error occurred.'];

function generateRandomFilename($length = 16) {
    return bin2hex(random_bytes($length / 2));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['firstName'] ?? '');
    $lastName = trim($_POST['lastName'] ?? '');
    $contactNo = trim($_POST['contactNumber'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirmPassword = trim($_POST['confirmPassword'] ?? '');

    // Set defaults for fields not in form
    $middleName = '';
    $suffix = null;
    $role = 'user';
    $position = 'Citizen';
    $profilePicturePath = 'images/profile_pics/default.webp';
    $accountType = 'Citizen Account';
    $accountStatus = 'active';

    // Basic validation
    if (!$firstName || !$lastName || !$contactNo || !$address || !$email || !$password || !$confirmPassword) {
        $response['message'] = 'All fields are required.';
        echo json_encode($response); exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response['message'] = 'Invalid email address.';
        echo json_encode($response); exit;
    }
    if ($password !== $confirmPassword) {
        $response['message'] = 'Passwords do not match.';
        echo json_encode($response); exit;
    }
    if (!preg_match('/^09[0-9]{9}$/', $contactNo)) {
        $response['message'] = 'Invalid contact number format. Must be 11 digits starting with 09.';
        echo json_encode($response); exit;
    }

    // Hash password
    $hashedPassword = hash('sha256', $password);

    // Check for duplicate email
    // $checkEmailSql = "
    //     SELECT email FROM users WHERE email = ?
    //     UNION
    //     SELECT email FROM archive_users WHERE email = ?
    // ";
    // $checkEmailStmt = $conn->prepare($checkEmailSql);
    // $checkEmailStmt->bind_param("ss", $email, $email);
    // $checkEmailStmt->execute();
    // $checkEmailStmt->store_result();
    // if ($checkEmailStmt->num_rows > 0) {
    //     $response['message'] = 'Email already exists. Please use a different email address.';
    //     echo json_encode($response); exit;
    // }
    // $checkEmailStmt->close();

    // // Check for duplicate contact number
    // $checkContactSql = "
    //     SELECT contact_no FROM users WHERE contact_no = ?
    //     UNION
    //     SELECT contact_no FROM archive_users WHERE contact_no = ?
    // ";
    // $checkStmt = $conn->prepare($checkContactSql);
    // $checkStmt->bind_param("ss", $contactNo, $contactNo);
    // $checkStmt->execute();
    // $checkStmt->store_result();
    // if ($checkStmt->num_rows > 0) {
    //     $response['message'] = 'Contact number already exists. Please use a different contact number.';
    //     echo json_encode($response); exit;
    // }
    // $checkStmt->close();

    // Handle file upload
    $uploadedFilePath = '';
    if (isset($_FILES['legal_document']) && $_FILES['legal_document']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['legal_document'];
        $maxFileSize = 5 * 1024 * 1024; // 5MB
    
        // Check file size
        if ($file['size'] > $maxFileSize) {
            echo json_encode(['success' => false, 'message' => 'File is too large. Max 5MB allowed.']);
            exit;
        }
    
        // Check file extension and MIME type
        $allowedExtensions = ['jpg', 'jpeg', 'png'];
        $allowedMimeTypes = ['image/jpeg', 'image/png'];
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
    
        // Check if file is a real image
        $imageInfo = @getimagesize($file['tmp_name']);
        if (!$imageInfo) {
            echo json_encode(['success' => false, 'message' => 'Uploaded file is not a valid image.']);
            exit;
        }
    
        if (!in_array($fileExt, $allowedExtensions) || !in_array($mimeType, $allowedMimeTypes)) {
            echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG and PNG images are allowed.']);
            exit;
        }
    
        // Generate filename: firstnamelastname_random.ext
        $baseName = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($firstName . $lastName));
        $randomName = bin2hex(random_bytes(8));
        $safeFileName = $baseName . '_' . $randomName . '.' . $fileExt;

        // Folder: images/uploads (no subfolder)
        $uploadDir = __DIR__ . '/../../images/uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $targetPath = $uploadDir . '/' . $safeFileName;
    
        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            echo json_encode(['success' => false, 'message' => 'Failed to upload file.']);
            exit;
        }
    
        // Store relative path for DB
        $uploadedFilePath = 'images/uploads/' . $safeFileName;
    } else {
        echo json_encode(['success' => false, 'message' => 'Legal document is required and must be a valid image.']);
        exit;
    }

    // Insert into users table
    $sql = "INSERT INTO users (first_name, middle_name, last_name, suffix, email, contact_no, address, role, position, password, profile_picture, legal_document, account_status, account_type)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("ssssssssssssss", $firstName, $middleName, $lastName, $suffix, $email, $contactNo, $address, $role, $position, $hashedPassword, $profilePicturePath, $uploadedFilePath, $accountStatus, $accountType);
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Account created successfully!';
        } else {
            $response['message'] = 'Error creating account: ' . $conn->error;
        }
        $stmt->close();
    } else {
        $response['message'] = 'Database error: Could not prepare statement.';
    }
    $conn->close();
}

echo json_encode($response);
?>