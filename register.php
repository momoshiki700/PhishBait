<?php 
$page = 'register'; 
session_start();
include 'db.php'; // database connection
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PhishBait - Register</title>

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <!-- SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <style>
    body {
      background: linear-gradient(270deg, #0077b6, #00b4d8, #48cae4, #90e0ef);
      background-size: 800% 800%;
      animation: gradientShift 15s ease infinite;
      min-height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      font-family: 'Segoe UI', sans-serif;
      margin: 0;
      padding: 0;
    }

    @keyframes gradientShift {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }

    .card {
      border-radius: 1rem;
      box-shadow: 0 6px 15px rgba(0,0,0,0.2);
      animation: slideUp 0.8s ease-out;
      background: #ffffff;
      width: 100%;
      max-width: 400px;
    }

    .card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 20px rgba(0,0,0,0.25);
    }

    @keyframes slideUp {
      from { transform: translateY(50px); opacity: 0; }
      to   { transform: translateY(0); opacity: 1; }
    }

    h3 { color: #0077b6; font-weight: 700; }

    .btn-primary {
      background-color: #ff6f00;
      border: none;
      transition: background-color 0.3s, transform 0.2s, box-shadow 0.3s;
    }

    .btn-primary:hover {
      background-color: #e65100;
      transform: scale(1.05);
      box-shadow: 0 4px 10px rgba(255,111,0,0.4);
    }

    .form-control:focus {
      border-color: #00b4d8;
      box-shadow: 0 0 5px rgba(0,180,216,0.6);
    }

    a { text-decoration: none; transition: color 0.3s; }
    a:hover { color: #ff6f00; }

    .input-group-text {
      background: transparent;
      border-left: none;
      cursor: pointer;
    }

    .form-control.rounded-end { border-right: none; }

    .action-buttons { display: flex; justify-content: center; flex-wrap: wrap; gap: 10px; margin-top: 15px; }
    .action-buttons .btn { flex: 1 1 auto; transition: transform 0.2s, box-shadow 0.3s; }
    .action-buttons .btn:hover { transform: scale(1.05); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }

    /* Password strength progress */
    #strengthBar { height: 8px; border-radius: 5px; transition: width 0.3s, background-color 0.3s; }

    /* Validation checklist */
    .password-rules { font-size: 0.9rem; margin-top: 10px; }
    .password-rules li { list-style: none; margin: 3px 0; }
    .password-rules i { margin-right: 6px; }
  </style>
</head>
<body>

<div class="card p-4">
  <h3 class="text-center mb-3">📝 Student Registration</h3>

  <?php
  $sweetType = $sweetMsg = "";

  if (isset($_POST['Submit'])) {
      $name             = $_POST['name'];
      $email            = $_POST['email'];
      $password         = $_POST['password'];
      $confirm_password = $_POST['confirm_password'];
      $role             = "student"; 

      if ($password !== $confirm_password) {
          $sweetType = "error";
          $sweetMsg  = "❌ Passwords do not match!";
      } else {
          $uppercase    = preg_match('@[A-Z]@', $password);
          $lowercase    = preg_match('@[a-z]@', $password);
          $number       = preg_match('@[0-9]@', $password);
          $specialChars = preg_match('@[^\w]@', $password);

          if(strlen($password) < 8 || !$uppercase || !$lowercase || !$number || !$specialChars) {
              $sweetType = "warning";
              $sweetMsg  = "Password must be at least 8 characters and include uppercase, lowercase, number, and special character.";
          } else {
              $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
              $check = $conn->prepare("SELECT users_id FROM users WHERE email = ?");
              $check->bind_param("s", $email);
              $check->execute();
              $check->store_result();

              if ($check->num_rows > 0) {
                  $sweetType = "warning";
                  $sweetMsg  = "⚠️ Email already registered!";
              } else {
                  $sql = $conn->prepare("INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())");
                  $sql->bind_param("ssss", $name, $email, $hashedPassword, $role);

                  if ($sql->execute()) {
                      $sweetType = "success";
                      $sweetMsg  = "✅ Registration successful! Redirecting to login...";
                      echo "<script>
                          setTimeout(() => { window.location.href = 'login.php'; }, 2000);
                      </script>";
                  } else {
                      $sweetType = "error";
                      $sweetMsg  = "❌ Error: " . addslashes($conn->error);
                  }
              }
          }
      }
  }

  if (!empty($sweetMsg)) {
      $jsonType = json_encode($sweetType);
      $jsonMsg  = json_encode($sweetMsg);
      echo "<script>
        document.addEventListener('DOMContentLoaded', () => {
          Swal.fire({
            icon: {$jsonType},
            title: {$jsonMsg},
            confirmButtonColor: '#0077b6',
            background: '#fff',
            color: '#000'
          });
        });
      </script>";
  }
  ?>

  <form method="post" action="">
    <div class="mb-3">
      <label class="form-label">Full Name</label>
      <input type="text" name="name" class="form-control" required>
    </div>

    <div class="mb-3">
      <label class="form-label">Email</label>
      <input type="email" name="email" class="form-control" required>
    </div>

    <!-- Password with toggle -->
    <div class="mb-3">
      <label class="form-label">Password</label>
      <div class="input-group">
        <input type="password" name="password" class="form-control rounded-start" id="password" required>
        <span class="input-group-text" id="togglePassword"><i class="bi bi-eye-slash"></i></span>
      </div>

      <!-- Strength Bar -->
      <div class="progress mt-2">
        <div id="strengthBar" class="progress-bar" role="progressbar"></div>
      </div>

      <!-- Validation Checklist -->
      <ul class="password-rules mt-2 text-start">
        <li id="lengthRule"><i class="bi bi-x-circle text-danger"></i> At least 8 characters</li>
        <li id="upperRule"><i class="bi bi-x-circle text-danger"></i> Contains uppercase letter</li>
        <li id="lowerRule"><i class="bi bi-x-circle text-danger"></i> Contains lowercase letter</li>
        <li id="numberRule"><i class="bi bi-x-circle text-danger"></i> Contains number</li>
        <li id="specialRule"><i class="bi bi-x-circle text-danger"></i> Contains special character</li>
      </ul>
    </div>

    <!-- Confirm Password -->
    <div class="mb-3">
      <label class="form-label">Confirm Password</label>
      <div class="input-group">
        <input type="password" name="confirm_password" class="form-control rounded-start" id="confirm_password" required>
        <span class="input-group-text" id="toggleConfirm"><i class="bi bi-eye-slash"></i></span>
      </div>
    </div>

    <div class="action-buttons">
      <button type="submit" name="Submit" class="btn btn-primary w-100"><i class="bi bi-person-plus-fill"></i> Register</button>
    </div>

    <p class="mt-3 text-center">Already have an account? <a href="login.php">Login</a></p>
  </form>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
  // Password visibility toggle
  const togglePassword = document.querySelector('#togglePassword');
  const toggleConfirm  = document.querySelector('#toggleConfirm');
  const password        = document.querySelector('#password');
  const confirmPassword = document.querySelector('#confirm_password');

  function toggleVisibility(input, icon) {
    const type = input.type === 'password' ? 'text' : 'password';
    input.type = type;
    icon.classList.toggle('bi-eye');
    icon.classList.toggle('bi-eye-slash');
  }

  togglePassword.addEventListener('click', () => toggleVisibility(password, togglePassword.querySelector('i')));
  toggleConfirm.addEventListener('click', () => toggleVisibility(confirmPassword, toggleConfirm.querySelector('i')));

  // Live password strength + validation
  const strengthBar = document.getElementById('strengthBar');
  const rules = {
    length: document.getElementById('lengthRule'),
    upper: document.getElementById('upperRule'),
    lower: document.getElementById('lowerRule'),
    number: document.getElementById('numberRule'),
    special: document.getElementById('specialRule')
  };

  password.addEventListener('input', () => {
    const val = password.value;
    let score = 0;

    const conditions = {
      length: val.length >= 8,
      upper: /[A-Z]/.test(val),
      lower: /[a-z]/.test(val),
      number: /[0-9]/.test(val),
      special: /[^A-Za-z0-9]/.test(val)
    };

    // Update icons
    Object.keys(conditions).forEach(key => {
      const li = rules[key];
      if (conditions[key]) {
        li.querySelector('i').className = 'bi bi-check-circle text-success';
        score++;
      } else {
        li.querySelector('i').className = 'bi bi-x-circle text-danger';
      }
    });

    // Update progress bar
    const percentage = (score / 5) * 100;
    strengthBar.style.width = percentage + '%';
    if (percentage < 40) {
      strengthBar.className = 'progress-bar bg-danger';
    } else if (percentage < 80) {
      strengthBar.className = 'progress-bar bg-warning';
    } else {
      strengthBar.className = 'progress-bar bg-success';
    }
  });
</script>
</body>
</html>
