<?php
header('Content-Type: application/json');

session_start();

// Include database connection
include('../db_config.php');

require_once __DIR__ . '/../load_env.php';
loadEnv(dirname(__DIR__, 2) . '/.env');

// Check if the form is submitted
try {
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $secret_key = $_ENV['TURNSTILE_SECRET_KEY'];

        $turnstile_response = $_POST['cf-turnstile-response'];

        if (empty($turnstile_response)) {
            echo json_encode(['status' => 'error', 'message' => 'Please verify that you are not a robot.']);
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

        // Decode the response from Google
        // $response_keys = json_decode($response, true);
        $context  = stream_context_create($options);
        $response = file_get_contents($verify_url, false, $context);
        $response_keys = json_decode($response, true);

        if (!$response_keys['success']) {
            $error_codes = isset($response_keys['error-codes']) ? implode(", ", $response_keys['error-codes']) : 'Unknown error';
            echo json_encode(['status' => 'error', 'message' => "Captcha verification failed. Error: $error_codes. Please try again."]);
            if (isset($conn)) $conn->close();
            exit;
        }

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? ''; // Already hashed in the client-side code

        // Basic validation
        if (empty($email) || empty($password)) {
            echo json_encode(['status' => 'error', 'message' => 'Please enter both email and password.']);
            if (isset($conn)) $conn->close();
            exit();
        }

        $sql = "SELECT * FROM users WHERE email = ?";

        if (!isset($conn) || $conn === false) {
            echo json_encode(['status' => 'error', 'message' => 'Database connection error.']);
            if (isset($conn)) $conn->close();
            exit();
        }

        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt === false) {
            echo json_encode(['status' => 'error', 'message' => 'Database query preparation failed.']);
            if (isset($conn)) $conn->close();
            exit();
        }

        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        // First check if user exists
        if (!$user) {
            echo json_encode(['status' => 'error', 'message' => 'Account not found.']);
            if (isset($conn)) $conn->close();
            exit();
        }

        $submitted_password_hashed = hash('sha256', $password);

        if ($user && $user['password'] === $submitted_password_hashed) {
            if (isset($user['account_status']) && strtolower($user['account_status']) === 'active') {
                // Strict citizen check
                $isCitizen = (
                    $user['account_type'] === 'Citizen Account' &&
                    strtolower($user['role']) === 'user' &&
                    strtolower($user['position']) === 'citizen'
                );

                // Strict MDRRMO/Barangay check
                $isAuthorized = (
                    in_array($user['account_type'], ['MDRRMO Account', 'Barangay Account']) &&
                    strtolower($user['role']) !== 'user' &&
                    strtolower($user['position']) !== 'citizen'
                );

                if ($isCitizen || $isAuthorized) {
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['first_name'] = $user['first_name'];
                    $_SESSION['middle_name'] = $user['middle_name'];
                    $_SESSION['last_name'] = $user['last_name'];
                    $_SESSION['suffix'] = $user['suffix'];
                    $_SESSION['contact_no'] = $user['contact_no'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['account_type'] = $user['account_type'];
                    $_SESSION['position'] = $user['position'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['account_status'] = $user['account_status'];
                    $_SESSION['address'] = $user['address'];
                    $_SESSION['profile_picture'] = $user['profile_picture'];
                    $_SESSION['updated_at'] = $user['updated_at'];
                    $_SESSION['user'] = true;
                    $_SESSION['last_activity'] = time();

                    // Log the login activity
                    $userID = $user['user_id'];
                    $action = 'Login';
                    $details = 'You logged in successfully';

                    $stmt_log = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, date, time) VALUES (?, ?, ?, CURDATE(), CURTIME())");
                    $stmt_log->bind_param("iss", $userID, $action, $details);
                    $stmt_log->execute();

                    echo json_encode([
                        'status' => 'success',
                        'message' => 'Login successful!',
                        'account_type' => $user['account_type'],
                        'role' => $user['role'],
                        'position' => $user['position']
                    ]);
                    $stmt_log->close();
                    if (isset($conn)) $conn->close();
                    exit();
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Account type, role, or position is invalid.']);
                    if (isset($conn)) $conn->close();
                    exit();
                }
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Your account is not active.']);
                if (isset($conn)) $conn->close();
                exit();
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid email or password.']);
            if (isset($conn)) $conn->close();
            exit();
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
        if (isset($conn)) $conn->close();
        exit();
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    if (isset($conn)) $conn->close();
    exit();
}
?>