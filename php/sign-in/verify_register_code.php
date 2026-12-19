<?php
require_once '../db_config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = $_POST['verify_code'] ?? '';
    $email = trim($_POST['email'] ?? '');

    // Check OTP
    $stmt = $conn->prepare("SELECT id FROM otp_requests WHERE email = ? AND code = ? AND expires_at > NOW()");
    $stmt->bind_param("ss", $email, $code);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        // Clean up OTP
        $stmt2 = $conn->prepare("DELETE FROM otp_requests WHERE email = ?");
        $stmt2->bind_param("s", $email);
        $stmt2->execute();
        $stmt2->close();
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid or expired code']);
    }
    $stmt->close();
    $conn->close();
    exit;
}
echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
?>