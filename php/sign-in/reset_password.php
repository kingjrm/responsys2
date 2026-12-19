<?php
session_start();
require_once '../db_config.php';
date_default_timezone_set('Asia/Manila');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['reset_email']) || !isset($_SESSION['code_verified'])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid session']);
        if (isset($conn)) $conn->close();
        exit;
    }

    $email = $_SESSION['reset_email'];
    $newPassword = $_POST['newPassword']; // Already hashed from client side

    // First check if there's a verified code for this email
    $stmt = $conn->prepare("SELECT id FROM otp_requests WHERE email = ? AND verified = 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'No verified code found']);
        if (isset($conn)) $conn->close();
        exit;
    }

    // Update password
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
    $stmt->bind_param("ss", $newPassword, $email);

    if ($stmt->execute()) {
        // Clear all OTP requests for this email
        $stmt = $conn->prepare("DELETE FROM otp_requests WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();

        // Clear sessions
        unset($_SESSION['reset_email']);
        unset($_SESSION['code_verified']);
        unset($_SESSION['code_verified_at']);

        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update password']);
    }
    $stmt->close();
    if (isset($conn)) $conn->close();
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    if (isset($conn)) $conn->close();
}
?>