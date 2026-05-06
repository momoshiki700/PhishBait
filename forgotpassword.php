<?php
// forgotpassword.php
session_start();
include 'db.php';
require __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);

    // Check if email exists
    $stmt = $conn->prepare("SELECT users_id, name FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows == 1) {
        $user = $res->fetch_assoc();
        $user_id = $user['users_id'];

        // Generate secure token
        $token = bin2hex(random_bytes(32));
        $expires_at = date("Y-m-d H:i:s", strtotime("+1 hour"));

        // Invalidate old tokens
        $stmtInv = $conn->prepare("UPDATE password_resets SET used = 1 WHERE users_id = ?");
        $stmtInv->bind_param("i", $user_id);
        $stmtInv->execute();

        // Insert new token
        $stmt2 = $conn->prepare("INSERT INTO password_resets (users_id, reset_token, expires_at, used, created_at) VALUES (?, ?, ?, 0, NOW())");
        $stmt2->bind_param("iss", $user_id, $token, $expires_at);
        $stmt2->execute();

        // Reset link
        $reset_link = "http://localhost/PhishBait/resetpassword.php?token=$token";

        // Send email via PHPMailer
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = MAIL_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = MAIL_USERNAME;
            $mail->Password   = MAIL_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = MAIL_PORT;

            $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
            $mail->addAddress($email, $user['name']);

            $mail->isHTML(true);
            $mail->Subject = 'PhishBait Password Reset Request';
            $mail->Body    = "
              <div style='font-family:Segoe UI, sans-serif;'>
                <h3>🔐 Password Reset Request</h3>
                <p>Hello <b>{$user['name']}</b>,</p>
                <p>We received a request to reset your password for the PhishBait platform.</p>
                <p><a href='$reset_link' style='background:#0077b6;color:#fff;padding:8px 14px;border-radius:4px;text-decoration:none;'>Reset Password</a></p>
                <p>This link will expire in 1 hour. If you did not request this, you can ignore this email.</p>
              </div>";

            $mail->send();
            $message = "<div class='alert alert-success'>✅ Reset link sent to <b>$email</b>. Check your inbox/spam.</div>";
        } catch (Exception $e) {
            $message = "<div class='alert alert-warning'>
                          ⚠️ Email could not be sent (Mailer Error: {$mail->ErrorInfo}).<br>
                          Use this link instead: <a href='$reset_link'>$reset_link</a>
                        </div>";
        }
    } else {
        $message = "<div class='alert alert-danger'>❌ Email not found.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Forgot Password - PhishBait</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    /* 🎨 Animated Gradient Background */
    body {
      background: linear-gradient(270deg, #0077b6, #00b4d8, #48cae4, #90e0ef);
      background-size: 800% 800%;
      animation: gradientShift 15s ease infinite;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: 'Segoe UI', sans-serif;
    }

    @keyframes gradientShift {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }

    /* 💳 Card Styling */
    .card {
      width: 400px;
      border-radius: 1rem;
      padding: 24px;
      box-shadow: 0 8px 20px rgba(0,0,0,0.25);
      background: #fff;
      animation: fadeUp 0.8s ease-out;
    }

    @keyframes fadeUp {
      from { opacity: 0; transform: translateY(40px); }
      to { opacity: 1; transform: translateY(0); }
    }

    /* 🧡 Button Styling */
    .btn-primary {
      background-color: #ff6f00;
      border: none;
      font-weight: 600;
      transition: background-color 0.3s, transform 0.2s, box-shadow 0.3s;
    }

    .btn-primary:hover {
      background-color: #e65100;
      transform: scale(1.05);
      box-shadow: 0 4px 10px rgba(255,111,0,0.4);
    }

    a {
      text-decoration: none;
      color: #0077b6;
    }

    a:hover {
      text-decoration: underline;
      color: #023e8a;
    }
  </style>
</head>
<body>
  <div class="card">
    <h4 class="text-center mb-3">🔐 Forgot Password</h4>
    <?= $message ?>
    <form method="post">
      <div class="mb-3">
        <label class="form-label">Enter your registered email</label>
        <input type="email" name="email" class="form-control" placeholder="you@example.com" required>
      </div>
      <button class="btn btn-primary w-100" type="submit">
        <i class="bi bi-send-fill me-1"></i> Send Reset Link
      </button>
    </form>
    <p class="mt-3 text-center"><a href="login.php"><i class="bi bi-arrow-left-circle"></i> Back to Login</a></p>
  </div>
</body>
</html>
