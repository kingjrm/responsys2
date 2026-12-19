<?php
session_start();
require_once '../db_config.php';
require_once __DIR__ . '/../load_env.php';
loadEnv(dirname(__DIR__, 2) . '/.env');
date_default_timezone_set('Asia/Manila');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require '../../vendor/autoload.php';

header('Content-Type: application/json');


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailSettings = ['EMAIL_HOST1', 'EMAIL_USERNAME1', 'EMAIL_PASSWORD1', 'EMAIL_PORT1', 'EMAIL_FROM1', 'EMAIL_FROM_NAME1', 'EMAIL_SECURE1'];
    foreach ($emailSettings as $key) {
        if (empty($_ENV[$key])) {
            http_response_code(503);
            echo json_encode(['status' => 'error', 'message' => 'Email delivery is not configured for this deployment.']);
            exit;
        }
    }

    // --- BLOCK ALL OTP REQUESTS FOR 2 MINUTES ---
    if (isset($_SESSION['last_otp_time'])) {
        $remaining = $_SESSION['last_otp_time'] + 120 - time();
        if ($remaining > 0) {
            echo json_encode([
                'status' => 'wait',
                'message' => 'Please wait before requesting a new OTP code.',
                'remaining' => $remaining
            ]);
            exit;
        }
    }

    $email = trim($_POST['email'] ?? '');

    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'Valid email is required.']);
        exit;
    }

    // Check for existing OTP session for this email
    $stmt = $conn->prepare("SELECT expires_at FROM otp_requests WHERE email = ? ORDER BY id DESC LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $remaining = strtotime($row['expires_at']) - time();
        if ($remaining > 0) {
            echo json_encode([
                'status' => 'wait',
                'message' => 'Please wait for the previous OTP session to expire before requesting a new code.',
                'remaining' => $remaining
            ]);
            exit;
        }
    }
    $stmt->close();

    // Check for duplicate email
    $checkEmailSql = "
        SELECT email FROM users WHERE email = ?
        UNION
        SELECT email FROM archive_users WHERE email = ?
    ";
    $checkEmailStmt = $conn->prepare($checkEmailSql);
    $checkEmailStmt->bind_param("ss", $email, $email);
    $checkEmailStmt->execute();
    $checkEmailStmt->store_result();
    if ($checkEmailStmt->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Email already exists. Please use a different email address.']);
        exit;
    }
    $checkEmailStmt->close();

    // Check for duplicate contact number
    $contactNo = trim($_POST['contactNumber'] ?? '');
    if ($contactNo) {
        $checkContactSql = "
            SELECT contact_no FROM users WHERE contact_no = ?
            UNION
            SELECT contact_no FROM archive_users WHERE contact_no = ?
        ";
        $checkStmt = $conn->prepare($checkContactSql);
        $checkStmt->bind_param("ss", $contactNo, $contactNo);
        $checkStmt->execute();
        $checkStmt->store_result();
        if ($checkStmt->num_rows > 0) {
            echo json_encode(['status' => 'error', 'message' => 'Contact number already exists. Please use a different contact number.']);
            exit;
        }
        $checkStmt->close();
    }

    // Generate OTP
    do {
        $code = strtoupper(substr(md5(uniqid()), 0, 6));
        $stmt = $conn->prepare("SELECT id FROM otp_requests WHERE code = ?");
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $result = $stmt->get_result();
    } while ($result->num_rows > 0);

    $expiresAt = date('Y-m-d H:i:s', time() + (2 * 60));
    $stmt = $conn->prepare("DELETE FROM otp_requests WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();

    $stmt = $conn->prepare("INSERT INTO otp_requests (email, code, expires_at) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $email, $code, $expiresAt);
    $stmt->execute();

    // Send OTP email
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = $_ENV['EMAIL_HOST1'];
        $mail->SMTPAuth = true;
        $mail->Username = $_ENV['EMAIL_USERNAME1'];
        $mail->Password = $_ENV['EMAIL_PASSWORD1'];
        $mail->SMTPSecure = $_ENV['EMAIL_SECURE1'];
        $mail->Port = $_ENV['EMAIL_PORT1'];
        $mail->setFrom($_ENV['EMAIL_FROM1'], $_ENV['EMAIL_FROM_NAME1']);
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = 'Registration Verification Code';

        $emailTemplate = <<<HTML
            <!DOCTYPE html>
            <html lang="en">
            <head>
              <meta charset="UTF-8">
              <meta name="viewport" content="width=device-width, initial-scale=1.0">
              <title>Email Verification Code</title>
              <style>
                /* Fallback inline styles still needed for email clients */
              </style>
            </head>
            <body style="margin:0; padding:0; background-color:#f4f4f4; font-family: Arial, sans-serif;">
              <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%">
                <tr>
                  <td align="center" style="padding: 30px 15px;">
                    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width: 550px; background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 6px rgba(0,0,0,0.1);">
                      <tr>
                        <td align="center" style="background-color: #232A67; padding: 20px;">
                          <img src="cid:logo_cid" alt="ResponSys Logo" width="150" style="display:block; margin:0 auto;">
                        </td>
                      </tr>
                      <tr>
                        <td style="padding: 30px 40px;">
                          <h2 style="color:#333333; text-align:center; font-size:22px; margin-top:0;">Email Verification</h2>
                          <p style="color:#555555; font-size:15px; line-height:1.6; text-align:center;">
                            Thank you for registering your account.<br>
                            Please use the verification code below to confirm your email address:
                          </p>
                          <div style="font-size:32px; font-weight:bold; color:#232A67; text-align:center; background:#f8f9fa; padding:15px 0; margin:25px 0; border-radius:6px; letter-spacing:2px;">
                            {$code}
                          </div>
                          <p style="color:#555555; font-size:14px; text-align:center;">
                            This code will expire in <strong>2 minutes</strong>.<br>
                            If you did not register, you can safely ignore this email.
                          </p>
                        </td>
                      </tr>
                      <tr>
                        <td align="center" style="background-color:#f8f9fa; padding:15px;">
                          <p style="font-size:12px; color:#999999; margin:0;">
                            © ResponSys MDRRMO System<br>
                            <a href="https://responsysgarcia.com" style="color:#232A67; text-decoration:none;">responsysgarcia.com</a>
                          </p>
                        </td>
                      </tr>
                    </table>
                  </td>
                </tr>
              </table>
            </body>
            </html>
HTML;
        $mail->AddEmbeddedImage(__DIR__ . '/../../images/logo.png', 'logo_cid', 'logo.png');
        $mail->Body = $emailTemplate;
        $mail->AltBody = "Your registration verification code is: {$code}\nThis code will expire in 2 minutes.";
        $mail->send();

        $_SESSION['last_otp_time'] = time();

        echo json_encode(['status' => 'success', 'remaining' => 120]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to send email']);
    }
    $stmt->close();
    $conn->close();
    exit;
}
echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
?>