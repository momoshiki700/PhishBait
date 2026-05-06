<?php
session_start();
include 'db.php';
$message = "";
$token = $_GET['token'] ?? '';

if (!$token) {
  die("Invalid reset token.");
}

// Validate token
$stmt = $conn->prepare("SELECT * FROM password_resets WHERE reset_token = ? AND used = 0 AND expires_at > NOW()");
$stmt->bind_param("s", $token);
$stmt->execute();
$reset = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$reset) {
  die("Token invalid or expired.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($new_password !== $confirm_password) {
        $message = "<div class='alert alert-danger text-center'>❌ Passwords do not match.</div>";
    } elseif (strlen($new_password) < 8) {
        $message = "<div class='alert alert-warning text-center'>⚠️ Password must be at least 8 characters.</div>";
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt2 = $conn->prepare("UPDATE users SET password = ? WHERE users_id = ?");
        $stmt2->bind_param("si", $hashed, $reset['users_id']);
        $stmt2->execute();

        $stmt3 = $conn->prepare("UPDATE password_resets SET used=1 WHERE resets_id = ?");
        $stmt3->bind_param("i", $reset['resets_id']);
        $stmt3->execute();

        $message = "<div class='alert alert-success text-center'>✅ Password updated successfully! <a href='login.php'>Login</a></div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Reset Password - PhishBait</title>

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    body {
      background: linear-gradient(270deg, #0077b6, #00b4d8, #48cae4, #90e0ef);
      background-size: 800% 800%;
      animation: gradientShift 15s ease infinite;
      display: flex;
      align-items: center;
      justify-content: center;
      height: 100vh;
      font-family: 'Segoe UI', sans-serif;
    }
    @keyframes gradientShift {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }

    .card {
      width: 400px;
      padding: 24px;
      border-radius: 1rem;
      background: #fff;
      box-shadow: 0 8px 20px rgba(0,0,0,0.25);
      animation: fadeUp 0.8s ease-out;
    }
    @keyframes fadeUp {
      from { opacity: 0; transform: translateY(40px); }
      to { opacity: 1; transform: translateY(0); }
    }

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

    .input-group-text {
      background: transparent;
      border-left: none;
      cursor: pointer;
    }
    .form-control.rounded-start { border-right: none; }

    a {
      color: #0077b6;
      text-decoration: none;
    }
    a:hover { text-decoration: underline; color: #023e8a; }

    /* Password strength + checklist */
    #strengthBar { height: 8px; border-radius: 5px; transition: width 0.3s, background-color 0.3s; }
    .password-rules { font-size: 0.9rem; margin-top: 10px; display: none; }
    .password-rules li { list-style: none; margin: 3px 0; }
    .password-rules i { margin-right: 6px; }
  </style>
</head>
<body>
  <div class="card">
    <h4 class="mb-3 text-center"><i class="bi bi-shield-lock-fill text-primary me-2"></i>Reset Password</h4>
    <?= $message ?>
    <form method="post" novalidate>
      <div class="mb-3">
        <label><i class="bi bi-key-fill me-1 text-primary"></i> New Password</label>
        <div class="input-group">
          <input type="password" name="new_password" class="form-control rounded-start" id="new_password" required>
          <span class="input-group-text toggle-pass" data-target="#new_password" title="Show / hide password">
            <i class="bi bi-eye-slash"></i>
          </span>
        </div>

        <!-- Progress Bar -->
        <div class="progress mt-2">
          <div id="strengthBar" class="progress-bar"></div>
        </div>

        <!-- Validation Checklist -->
        <ul class="password-rules mt-2 text-start" id="passwordRules">
          <li id="lengthRule"><i class="bi bi-x-circle text-danger"></i> At least 8 characters</li>
          <li id="upperRule"><i class="bi bi-x-circle text-danger"></i> Contains uppercase letter</li>
          <li id="lowerRule"><i class="bi bi-x-circle text-danger"></i> Contains lowercase letter</li>
          <li id="numberRule"><i class="bi bi-x-circle text-danger"></i> Contains number</li>
          <li id="specialRule"><i class="bi bi-x-circle text-danger"></i> Contains special character</li>
        </ul>
      </div>

      <div class="mb-3">
        <label><i class="bi bi-shield-check me-1 text-success"></i> Confirm Password</label>
        <div class="input-group">
          <input type="password" name="confirm_password" class="form-control rounded-start" id="confirm_password" required>
          <span class="input-group-text toggle-pass" data-target="#confirm_password" title="Show / hide password">
            <i class="bi bi-eye-slash"></i>
          </span>
        </div>
      </div>

      <button class="btn btn-primary w-100" type="submit">
        <i class="bi bi-check-circle-fill me-1"></i> Update Password
      </button>
    </form>
    <p class="mt-3 text-center">
      <a href="login.php"><i class="bi bi-arrow-left-circle me-1"></i> Back to Login</a>
    </p>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

  <!-- 👁️ Password Toggle + Strength Checker -->
  <script>
    document.querySelectorAll('.toggle-pass').forEach(function(toggle){
      toggle.addEventListener('click', function(){
        const targetSelector = this.getAttribute('data-target');
        const input = document.querySelector(targetSelector);
        const icon = this.querySelector('i');
        if (!input) return;
        const isPassword = input.getAttribute('type') === 'password';
        input.setAttribute('type', isPassword ? 'text' : 'password');
        icon.classList.toggle('bi-eye');
        icon.classList.toggle('bi-eye-slash');
      });
    });

    // Live password strength + checklist
    const password = document.getElementById('new_password');
    const strengthBar = document.getElementById('strengthBar');
    const passwordRules = document.getElementById('passwordRules');
    const rules = {
      length: document.getElementById('lengthRule'),
      upper: document.getElementById('upperRule'),
      lower: document.getElementById('lowerRule'),
      number: document.getElementById('numberRule'),
      special: document.getElementById('specialRule')
    };

    password.addEventListener('input', () => {
      const val = password.value;
      passwordRules.style.display = val ? 'block' : 'none';
      let score = 0;

      const conditions = {
        length: val.length >= 8,
        upper: /[A-Z]/.test(val),
        lower: /[a-z]/.test(val),
        number: /[0-9]/.test(val),
        special: /[^A-Za-z0-9]/.test(val)
      };

      Object.keys(conditions).forEach(key => {
        const li = rules[key];
        if (conditions[key]) {
          li.querySelector('i').className = 'bi bi-check-circle text-success';
          score++;
        } else {
          li.querySelector('i').className = 'bi bi-x-circle text-danger';
        }
      });

      const percentage = (score / 5) * 100;
      strengthBar.style.width = percentage + '%';
      if (percentage < 40) strengthBar.className = 'progress-bar bg-danger';
      else if (percentage < 80) strengthBar.className = 'progress-bar bg-warning';
      else strengthBar.className = 'progress-bar bg-success';
    });
  </script>
</body>
</html>
