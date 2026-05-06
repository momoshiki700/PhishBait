<?php
session_start();
include 'db.php';

if (isset($_POST['Login'])) {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $ip       = $_SERVER['REMOTE_ADDR'] ?? '';

    // -- Rate limiting --
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = [];
    }
    $attempt_key = 'login_' . md5($ip . $email);
    $attempts    = $_SESSION['login_attempts'][$attempt_key] ?? ['count' => 0, 'lockout_until' => 0];

    if (time() < $attempts['lockout_until']) {
        $remaining = (int)ceil(($attempts['lockout_until'] - time()) / 60);
        $error = "⛔ Too many failed attempts. Try again in {$remaining} minute(s).";
    } else {
        $sql = $conn->prepare("SELECT users_id, name, password, role FROM users WHERE email = ?");
        $sql->bind_param("s", $email);
        $sql->execute();
        $result = $sql->get_result();

        if ($result->num_rows == 1) {
            $row = $result->fetch_assoc();

            if (password_verify($password, $row['password'])) {
                // Success — clear attempt counter
                unset($_SESSION['login_attempts'][$attempt_key]);

                $_SESSION['user_id'] = $row['users_id'];
                $_SESSION['name']    = $row['name'];
                $_SESSION['role']    = $row['role'];

                if ($row['role'] == 'admin') {
                    header("Location: admin_dashboard.php");
                    exit();
                } else {
                    header("Location: student_infographic.php");
                    exit();
                }
            } else {
                $error = "❌ Invalid password!";
            }
        } else {
            $error = "⚠️ Email not found!";
        }

        // Increment attempt counter on any failure
        if (!empty($error)) {
            $attempts['count']++;
            if ($attempts['count'] >= MAX_LOGIN_ATTEMPTS) {
                $attempts['lockout_until'] = time() + LOGIN_LOCKOUT_SECONDS;
                $attempts['count']         = 0;
                $error = "⛔ Too many failed attempts. Account locked for 15 minutes.";
            }
            $_SESSION['login_attempts'][$attempt_key] = $attempts;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PhishBait - Login</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    body {
      background: linear-gradient(270deg, #0077b6, #00b4d8, #48cae4, #90e0ef);
      background-size: 800% 800%;
      animation: gradientFlow 12s ease infinite, fadeInBody 1s ease-in;
      min-height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
    }

    @keyframes gradientFlow {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }

    @keyframes fadeInBody {
      from { opacity: 0; }
      to   { opacity: 1; }
    }

    .card {
      border-radius: 1rem;
      box-shadow: 0 6px 15px rgba(0,0,0,0.2);
      animation: slideUp 0.8s ease-out;
      transition: transform 0.3s, box-shadow 0.3s;
      background: rgba(255, 255, 255, 0.95);
    }

    .card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 20px rgba(0,0,0,0.25);
    }

    @keyframes slideUp {
      from { transform: translateY(50px); opacity: 0; }
      to   { transform: translateY(0); opacity: 1; }
    }

    .btn-primary {
      background-color: #ff6f00;
      border: none;
      transition: background-color 0.3s, transform 0.2s;
    }

    .btn-primary:hover {
      background-color: #e65100;
      transform: scale(1.05);
    }

    .form-control:focus {
      border-color: #00b4d8;
      box-shadow: 0 0 5px rgba(0,180,216,0.6);
    }

    a {
      text-decoration: none;
      transition: color 0.3s;
    }

    a:hover {
      color: #ff6f00;
    }

    .input-group-text {
      background: transparent;
      border-left: none;
      cursor: pointer;
    }

    .form-control.rounded-end {
      border-right: none;
    }

    .action-buttons .btn {
      transition: transform 0.2s, box-shadow 0.3s;
    }
    .action-buttons .btn:hover {
      transform: scale(1.05);
      box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    }

    .alert {
      border-radius: 0.5rem;
    }
  </style>
</head>
<body>
  <div class="card p-4" style="max-width: 400px; width: 100%;">
    <h3 class="text-center mb-4">PhishBait Login</h3>

    <?php if (!empty($error)): ?>
      <div class="alert alert-danger text-center py-2"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form action="login.php" method="POST">
      <div class="mb-3">
        <label for="email" class="form-label">Email address</label>
        <input type="email" class="form-control" id="email" name="email" required>
      </div>

      <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <div class="input-group">
          <input type="password" class="form-control rounded-start" id="password" name="password" required>
          <span class="input-group-text" id="togglePassword"><i class="bi bi-eye-slash"></i></span>
        </div>
      </div>

      <div class="action-buttons">
        <button type="submit" name="Login" class="btn btn-primary w-100">
          <i class="bi bi-box-arrow-in-right"></i> Login
        </button>
      </div>
    </form>

    <p class="text-center mt-3">Don’t have an account? <a href="register.php">Register</a></p>
    <p class="text-center mt-3">Forgot Password? <a href="forgotpassword.php">Click Here</a></p>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

  <script>
    const togglePassword = document.querySelector('#togglePassword');
    const password = document.querySelector('#password');
    togglePassword.addEventListener('click', function() {
      const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
      password.setAttribute('type', type);
      this.querySelector('i').classList.toggle('bi-eye');
      this.querySelector('i').classList.toggle('bi-eye-slash');
    });
  </script>
</body>
</html>
