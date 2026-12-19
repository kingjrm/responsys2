<?php
session_start();
require_once '../../php/db_config.php';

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

define('MAX_PASSWORD_ATTEMPTS', 5);
define('LOCKOUT_TIME', 300); // 5 minutes in seconds

if (!isset($_SESSION['user_id'])) {
    try {
        echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
        if (isset($conn)) $conn->close();
        exit;
    } catch (Exception $e) {
        if (isset($conn)) $conn->close();
        exit;
    }
}

function handleProfilePicture($file, $firstName, $lastName) {
    $targetDir = "../../images/profile_pics/";
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    // Remove spaces and convert to lowercase
    $fileName = str_replace(' ', '', strtolower($firstName . $lastName));    $imageFileType = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $targetFile = $targetDir . $fileName . "." . $imageFileType;
    $relativePath = "images/profile_pics/" . $fileName . "." . $imageFileType;

    // Check file type
    $allowedTypes = ["jpg", "jpeg", "png", "gif"];
    if (!in_array($imageFileType, $allowedTypes)) {
        return ['status' => 'error', 'message' => 'Only JPG, JPEG, PNG & GIF files are allowed.'];
    }

    // Check file size (5MB max)
    if ($file["size"] > 5000000) {
        return ['status' => 'error', 'message' => 'File is too large. Maximum size is 5MB.'];
    }

    // Delete old profile picture if exists
    // if (isset($_SESSION['profile_picture']) && file_exists("../../" . $_SESSION['profile_picture'])) {
    //     unlink("../../" . $_SESSION['profile_picture']);
    // }

    // Check current profile picture
    $currentPicture = $_SESSION['profile_picture'] ?? 'images/profile_pics/default.webp';

    // If current picture is not default and exists, delete it
    if ($currentPicture !== 'images/profile_pics/default.webp' && file_exists("../../" . $currentPicture)) {
        unlink("../../" . $currentPicture);
    }

    if (move_uploaded_file($file["tmp_name"], $targetFile)) {
        return ['status' => 'success', 'path' => $relativePath];
    }

    return ['status' => 'error', 'message' => 'Error uploading file.'];
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $userId = $_SESSION['user_id'];
        $response = ['status' => 'error', 'message' => 'Invalid request'];

        // Handle profile picture upload
        if (isset($_FILES['profile_picture'])) {
            $result = handleProfilePicture($_FILES['profile_picture'], $_SESSION['first_name'], $_SESSION['last_name']);        
            if ($result['status'] === 'success') {
                $stmt = $conn->prepare("UPDATE users SET profile_picture = ? WHERE user_id = ?");
                $stmt->bind_param("si", $result['path'], $userId);

                // Log the update activity
                $action = 'Update';
                $details = 'You performed a profile update';

                // Insert log activity with NOW() for timestamp
                $stmt_log = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, date, time) VALUES (?, ?, ?, CURDATE(), CURTIME())");
                $stmt_log->bind_param("iss", $userId, $action, $details); // Use variables here
                $stmt_log->execute();

                if ($stmt->execute()) {
                    $_SESSION['profile_picture'] = $result['path'];
                    $response = ['status' => 'success', 'message' => 'Profile picture updated successfully'];
                } else {
                    $response = ['status' => 'error', 'message' => 'Database update failed'];
                }
            } else {
                $response = $result;
            }
        }

        // Handle basic information update
        if (isset($_POST['firstName']) || isset($_POST['middleName']) || isset($_POST['lastName']) || isset ($_POST['suffix']) || isset($_POST['email'])) {
            $updates = [];
            $types = "";
            $params = [];

            // Handle first name update
            if (isset($_POST['firstName'])) {
                $firstName = trim($_POST['firstName']);
                if (strlen($firstName) >= 2) {
                    $updates[] = "first_name = ?";
                    $types .= "s";
                    $params[] = $firstName;
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'First name must be at least 2 characters']);
                    if (isset($conn)) $conn->close();
                    exit;
                }
            }

            // Handle middle name update
            if (isset($_POST['middleName'])) {
                $middleName = trim($_POST['middleName']);
                if (empty($middleName) || strlen($middleName) >= 2) {
                    $updates[] = "middle_name = ?";
                    $types .= "s";
                    $params[] = $middleName;
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Middle name must be at least 2 characters']);
                    if (isset($conn)) $conn->close();
                    exit;
                }
            }

            // Handle last name update
            if (isset($_POST['lastName'])) {
                $lastName = trim($_POST['lastName']);
                if (strlen($lastName) >= 2) {
                    $updates[] = "last_name = ?";
                    $types .= "s";
                    $params[] = $lastName;
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Last name must be at least 2 characters']);
                    if (isset($conn)) $conn->close();
                    exit;
                }
            }

            // Handle suffix update
            if (isset($_POST['suffix'])) {
                $suffix = trim($_POST['suffix']);
                if ($suffix === "" || strtolower($suffix) === "n/a") {
                    $suffix = null;
                }
                $updates[] = "suffix = ?";
                $types .= "s";
                $params[] = $suffix;
            }

            // Handle email update (keeping existing email validation)
            if (isset($_POST['email'])) {
                $newEmail = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
                if (filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
                    // Require password verification for email change
                    if (!isset($_POST['verifyPassword'])) {
                        echo json_encode(['status' => 'error', 'message' => 'Password verification required']);
                        if (isset($conn)) $conn->close();
                        exit;
                    }
                    $verifyPassword = hash('sha256', $_POST['verifyPassword']);
                    // Get current password hash from DB
                    $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
                    $stmt->bind_param("i", $userId);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $user = $result->fetch_assoc();
                    if (!$user || !hash_equals($user['password'], $verifyPassword)) {
                        echo json_encode(['status' => 'error', 'message' => 'Incorrect password. Email not updated.']);
                        if (isset($conn)) $conn->close();
                        exit;
                    }
            
                    // Check if email already exists for another user in users or archived_users
                    $stmt = $conn->prepare("
                        SELECT user_id FROM users WHERE email = ? AND user_id != ?
                        UNION
                        SELECT user_id FROM archive_users WHERE email = ?
                    ");
                    $stmt->bind_param("sis", $newEmail, $userId, $newEmail);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($result->num_rows > 0) {
                        echo json_encode(['status' => 'error', 'message' => 'Email already exists']);
                        if (isset($conn)) $conn->close();
                        exit;
                    }

                    $updates[] = "email = ?";
                    $types .= "s";
                    $params[] = $newEmail;
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Invalid email format']);
                    if (isset($conn)) $conn->close();
                    exit;
                }
            }

            if (!empty($updates)) {
                $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE user_id = ?";
                $types .= "i";
                $params[] = $userId;

                $stmt = $conn->prepare($sql);
                $stmt->bind_param($types, ...$params);

                // Log the update activity
                $action = 'Update';
                $details = 'You performed a profile update';

                // Insert log activity with NOW() for timestamp
                $stmt_log = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, date, time) VALUES (?, ?, ?, CURDATE(), CURTIME())");
                $stmt_log->bind_param("iss", $userId, $action, $details); // Use variables here
                $stmt_log->execute();

                if ($stmt->execute()) {
                    // Update session variables
                    if (isset($_POST['firstName'])) {
                        $_SESSION['first_name'] = $firstName;
                    }
                    if (isset($_POST['middleName'])) {
                        $_SESSION['middle_name'] = $middleName;
                    }
                    if (isset($_POST['lastName'])) {
                        $_SESSION['last_name'] = $lastName;
                    }
                    if (isset($_POST['suffix'])) {
                        $_SESSION['suffix'] = $suffix;
                    }
                    if (isset($_POST['email'])) {
                        $_SESSION['email'] = $newEmail;
                    }
                    $response = ['status' => 'success', 'message' => 'Profile updated successfully'];
                } else {
                    $response = ['status' => 'error', 'message' => 'Failed to update profile'];
                }
            }
        }

        // Handle more information update
        if (isset($_POST['phone']) || isset($_POST['location']) || isset($_POST['role']) || isset($_POST['position'])) {
            $updates = [];
            $types = "";
            $params = [];

            if (isset($_POST['phone'])) {
                $phone = trim($_POST['phone']);
                if (preg_match('/^09\d{9}$/', $phone)) {
                    // Check if contact number already exists for another user in users or archive_users
                    $stmt = $conn->prepare("
                        SELECT user_id FROM users WHERE contact_no = ? AND user_id != ?
                        UNION
                        SELECT user_id FROM archive_users WHERE contact_no = ?
                    ");
                    $stmt->bind_param("sis", $phone, $userId, $phone);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($result->num_rows > 0) {
                        echo json_encode(['status' => 'error', 'message' => 'Contact number already exists']);
                        if (isset($conn)) $conn->close();
                        exit;
                    }

                    $updates[] = "contact_no = ?";
                    $types .= "s";
                    $params[] = $phone;
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Invalid phone number format']);
                    if (isset($conn)) $conn->close();
                    exit;
                }
            }

            if (isset($_POST['location'])) {
                $location = trim($_POST['location']);
                if (strlen($location) >= 5) {
                    $updates[] = "address = ?";
                    $types .= "s";
                    $params[] = $location;
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Address must be at least 5 characters']);
                    if (isset($conn)) $conn->close();
                    exit;
                }
            }

            if (isset($_POST['role'])) {
                $role = trim($_POST['role']);
                if (!empty($role)) {
                    $updates[] = "role = ?";
                    $types .= "s";
                    $params[] = $role;
                }
            }

            if (isset($_POST['position'])) {
                $position = trim($_POST['position']);
                if (strlen($position) >= 2) {
                    $updates[] = "position = ?";
                    $types .= "s";
                    $params[] = $position;
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Position must be at least 2 characters']);
                    if (isset($conn)) $conn->close();
                    exit;
                }
            }

            if (!empty($updates)) {
                $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE user_id = ?";
                $types .= "i";
                $params[] = $userId;

                $stmt = $conn->prepare($sql);
                $stmt->bind_param($types, ...$params);

                // Log the update activity
                $action = 'Update';
                $details = 'You performed a profile update';

                // Insert log activity with NOW() for timestamp
                $stmt_log = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, date, time) VALUES (?, ?, ?, CURDATE(), CURTIME())");
                $stmt_log->bind_param("iss", $userId, $action, $details); // Use variables here
                $stmt_log->execute();

                if ($stmt->execute()) {
                    // Update session variables
                    if (isset($_POST['phone'])) $_SESSION['contact_no'] = $phone;
                    if (isset($_POST['location'])) $_SESSION['address'] = $location;
                    if (isset($_POST['role'])) $_SESSION['role'] = $role;
                    if (isset($_POST['position'])) $_SESSION['position'] = $position;
                    $response = ['status' => 'success', 'message' => 'Profile updated successfully'];
                } else {
                    $response = ['status' => 'error', 'message' => 'Failed to update profile'];
                }
            }
        }
        
        // Handle password update
        if (isset($_POST['currentPassword']) && isset($_POST['newPassword'])) {
            // Check for rate limiting
            if (isset($_SESSION['password_attempts']) && $_SESSION['password_attempts'] >= MAX_PASSWORD_ATTEMPTS) {
                $timeElapsed = time() - $_SESSION['last_attempt_time'];
                if ($timeElapsed < LOCKOUT_TIME) {
                    $timeRemaining = LOCKOUT_TIME - $timeElapsed;
                    echo json_encode([
                        'status' => 'error', 
                        'message' => "Too many failed attempts. Please try again in " . ceil($timeRemaining/60) . " minutes."
                    ]);
                    if (isset($conn)) $conn->close();
                    exit;
                }
                $_SESSION['password_attempts'] = 0;
            }

            $currentPassword = hash('sha256', $_POST['currentPassword']);
            $newPassword = hash('sha256', $_POST['newPassword']);
            
            $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            
            if (!$user || !hash_equals($user['password'], $currentPassword)) {
                $_SESSION['password_attempts'] = isset($_SESSION['password_attempts']) ? $_SESSION['password_attempts'] + 1 : 1;
                $_SESSION['last_attempt_time'] = time();

                $attemptsLeft = MAX_PASSWORD_ATTEMPTS - $_SESSION['password_attempts'];
                $message = 'Current password is incorrect. ';
                $message .= $attemptsLeft > 0 ? "$attemptsLeft attempts remaining." : "Changing passwords is temporarily disabled.";

                echo json_encode(['status' => 'error', 'message' => $message]);
                if (isset($conn)) $conn->close();
                exit;
            }

            $_SESSION['password_attempts'] = 0;
            
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
            $stmt->bind_param("si", $newPassword, $userId);

            // Log the update activity
            $action = 'Update';
            $details = 'You performed a profile update';

            // Insert log activity with NOW() for timestamp
            $stmt_log = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, date, time) VALUES (?, ?, ?, CURDATE(), CURTIME())");
            $stmt_log->bind_param("iss", $userId, $action, $details); // Use variables here
            $stmt_log->execute();
            
            if ($stmt->execute()) {
                session_regenerate_id(true);
                $response = ['status' => 'success', 'message' => 'Password updated successfully'];
            } else {
                $response = ['status' => 'error', 'message' => 'Failed to update password'];
            }
            
            echo json_encode($response);
            if (isset($conn)) $conn->close();
            exit;
        }
        
        echo json_encode($response);
        if (isset($conn)) $conn->close();
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    if (isset($conn)) $conn->close();
    exit;
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    if (isset($conn)) $conn->close();
    exit;
}
?>