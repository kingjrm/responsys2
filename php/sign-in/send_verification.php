<?php
require_once '../db_config.php';
require_once __DIR__ . '/../load_env.php';
loadEnv(dirname(__DIR__, 2) . '/.env');
session_start();
date_default_timezone_set('Asia/Manila');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../../vendor/autoload.php';

header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $emailSettings = ['EMAIL_HOST', 'EMAIL_USERNAME', 'EMAIL_PASSWORD', 'EMAIL_PORT', 'EMAIL_FROM', 'EMAIL_FROM_NAME', 'EMAIL_SECURE'];
        foreach ($emailSettings as $key) {
            if (empty($_ENV[$key])) {
                http_response_code(503);
                echo json_encode(['status' => 'error', 'message' => 'Email delivery is not configured for this deployment.']);
                exit;
            }
        }

        $email = $_POST['email'];
        
        // Check if email exists and get user_id
        $stmt = $conn->prepare("SELECT user_id, email FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            echo json_encode(['status' => 'error', 'message' => 'Email address not found. Please contact the administrator.']);
            if (isset($conn)) $conn->close();
            exit;
        }

        $user = $result->fetch_assoc();
        
        // Check for existing valid code
        $stmt = $conn->prepare("SELECT created_at, expires_at FROM otp_requests WHERE email = ? AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $remainingTime = strtotime($row['expires_at']) - time();
            
            if ($remainingTime > 0) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Please wait ' . ceil($remainingTime/60) . ' minutes before requesting a new code'
                ]);
                if (isset($conn)) $conn->close();
                exit;
            }
        }

        // Generate unique 6-digit hex code
        do {
            $code = strtoupper(substr(md5(uniqid()), 0, 6));
            $stmt = $conn->prepare("SELECT id FROM otp_requests WHERE code = ?");
            $stmt->bind_param("s", $code);
            $stmt->execute();
            $result = $stmt->get_result();
        } while ($result->num_rows > 0);

        // Set expiration time (2 minutes from now)
        $expiresAt = date('Y-m-d H:i:s', time() + (2 * 60));

        // Delete any existing OTP for this email
        $stmt = $conn->prepare("DELETE FROM otp_requests WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();

        // Store new code
        $stmt = $conn->prepare("INSERT INTO otp_requests (email, code, expires_at) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $email, $code, $expiresAt);
        
        if (!$stmt->execute()) {
            echo json_encode(['status' => 'error', 'message' => 'Failed to generate code']);
            if (isset($conn)) $conn->close();
            exit;
        }

        // Store email and user_id in session
        $_SESSION['reset_email'] = $email;
        $_SESSION['reset_user_id'] = $user['user_id'];
        $_SESSION['code_requested_at'] = time();

        // Send email
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $_ENV['EMAIL_HOST'];
            $mail->SMTPAuth = true;
            $mail->Username = $_ENV['EMAIL_USERNAME'];
            $mail->Password = $_ENV['EMAIL_PASSWORD'];
            $mail->SMTPSecure = $_ENV['EMAIL_SECURE'];
            $mail->Port = $_ENV['EMAIL_PORT'];

            $mail->setFrom($_ENV['EMAIL_FROM'], $_ENV['EMAIL_FROM_NAME']);
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = 'Password Reset Verification Code';

            $emailTemplate = <<<HTML
            <!DOCTYPE html>
            <html lang="en">
            <head>
              <meta charset="UTF-8">
              <meta name="viewport" content="width=device-width, initial-scale=1.0">
              <title>Password Reset Code</title>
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
                          <h2 style="color:#333333; text-align:center; font-size:22px; margin-top:0;">Password Reset Request</h2>
                          <p style="color:#555555; font-size:15px; line-height:1.6; text-align:center;">
                            We received a request to reset your password. Use the verification code below to continue:
                          </p>
                          <div style="font-size:32px; font-weight:bold; color:#232A67; text-align:center; background:#f8f9fa; padding:15px 0; margin:25px 0; border-radius:6px; letter-spacing:2px;">
                            {$code}
                          </div>
                          <p style="color:#555555; font-size:14px; text-align:center;">
                            This code will expire in <strong>2 minutes</strong>.<br>
                            If you didn’t request a password reset, you can safely ignore this email.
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
            $mail->AltBody = "Your verification code is: {$code}\nThis code will expire in 2 minutes.";

            $mail->send();
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Failed to send email']);
        }
        if (isset($stmt)) $stmt->close();
        if (isset($conn)) $conn->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
        if (isset($conn)) $conn->close();
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    if (isset($conn)) $conn->close();
    exit;
}
?>