<?php 
$page = 'settings'; 
session_start();
include 'db.php';

// ✅ Require login
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
  header("Location: login.php");
  exit();
}

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];
$success = $error = "";

// ✅ Fetch or create profile record
$stmt = $conn->prepare("SELECT * FROM user_profiles WHERE users_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
  $stmt = $conn->prepare("INSERT INTO user_profiles (users_id, full_name, notifications_enabled, language) VALUES (?, '', 1, 'en')");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $stmt->close();

  $stmt = $conn->prepare("SELECT * FROM user_profiles WHERE users_id = ?");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $user = $stmt->get_result()->fetch_assoc();
  $stmt->close();
}

$language = $user['language'] ?? 'en';
$notifications_enabled = $user['notifications_enabled'] ?? 1;

// ✅ Handle updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify($_POST['csrf_token'] ?? null);

  if (isset($_POST['update_preferences'])) {
    $language = $_POST['language'] ?? 'en';
    $notifications_enabled = isset($_POST['notifications_enabled']) ? 1 : 0;
    $stmt = $conn->prepare("UPDATE user_profiles SET language=?, notifications_enabled=?, last_updated=CURRENT_TIMESTAMP WHERE users_id=?");
    $stmt->bind_param("sii", $language, $notifications_enabled, $user_id);
    if ($stmt->execute()) $success = "✅ Preferences updated successfully!";
    else $error = "❌ Failed to update preferences.";
    $stmt->close();
  }

  if (isset($_POST['update_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $stmt = $conn->prepare("SELECT password FROM users WHERE users_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$result) {
      $error = "⚠️ User not found.";
    } elseif (!password_verify($current_password, $result['password'])) {
      $error = "⚠️ Current password is incorrect.";
    } elseif (strlen($new_password) < 8) {
      $error = "⚠️ Password must be at least 8 characters.";
    } elseif (!preg_match('/[A-Z]/', $new_password) || !preg_match('/[a-z]/', $new_password) || !preg_match('/[0-9]/', $new_password)) {
      $error = "⚠️ Password must include uppercase, lowercase, and a number.";
    } elseif ($new_password !== $confirm_password) {
      $error = "⚠️ New passwords do not match.";
    } else {
      $hashed = password_hash($new_password, PASSWORD_DEFAULT);
      $stmt = $conn->prepare("UPDATE users SET password = ? WHERE users_id = ?");
      $stmt->bind_param("si", $hashed, $user_id);
      if ($stmt->execute()) $success = "🔒 Password updated successfully!";
      else $error = "❌ Failed to update password.";
      $stmt->close();
    }
  }

  if ($role === 'admin' && isset($_POST['update_system'])) {
    $sysLang = $_POST['language'] ?? 'en';
    $maintenance = $_POST['maintenance'] ?? 'off';
    $success = "🧭 System settings saved (Language: $sysLang | Maintenance: $maintenance)";
  }

  $stmt = $conn->prepare("SELECT * FROM user_profiles WHERE users_id = ?");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $user = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  $language = $user['language'] ?? 'en';
  $notifications_enabled = $user['notifications_enabled'] ?? 1;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PhishBait - Settings</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(135deg, #0077b6, #00b4d8);
      min-height: 100vh;
      font-family: 'Segoe UI', sans-serif;
      animation: fadeInBody .8s ease-in-out;
    }
    @keyframes fadeInBody { from {opacity:0; transform:translateY(20px);} to {opacity:1; transform:translateY(0);} }
    .card { border-radius:1rem; box-shadow:0 8px 20px rgba(0,0,0,0.2); background:#fff; transition:.3s; }
    .card:hover { transform:translateY(-6px); box-shadow:0 12px 25px rgba(0,0,0,0.25); }
    .section-header { font-weight:600; color:#0077b6; border-left:5px solid #00b4d8; padding-left:10px; margin-bottom:1rem; }
    .btn-gradient { background:linear-gradient(90deg,#0077b6,#00b4d8); color:#fff; border:none; border-radius:.5rem; transition:.3s; }
    .btn-gradient:hover { background:linear-gradient(90deg,#0096c7,#00b4d8); transform:scale(1.05); box-shadow:0 4px 12px rgba(0,0,0,.25); }
    .alert { border-radius:.5rem; box-shadow:0 2px 10px rgba(0,0,0,.1); }
    .input-group-text { background:transparent; border-left:none; cursor:pointer; }
    #strengthBar { height: 8px; border-radius: 5px; transition: width 0.3s, background-color 0.3s; }
    .password-rules { font-size: 0.9rem; margin-top: 10px; display: none; }
    .password-rules li { list-style: none; margin: 3px 0; }
    .password-rules i { margin-right: 6px; }
  </style>
</head>
<body>

  <?php if ($role === 'student') include 'navbar_student.php'; else include 'navbar_admin.php'; ?>

  <div class="container my-5">
    <h2 class="text-white fw-bold mb-4"><i class="bi bi-gear-fill me-2"></i>Settings</h2>

    <?php if ($success): ?>
      <div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle-fill me-1"></i><?= $success ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php elseif ($error): ?>
      <div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-octagon-fill me-1"></i><?= $error ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <?php if ($role === 'student'): ?>
      <!-- 🌐 Language & Notifications -->
      <div class="card p-4 mb-4">
        <h5 class="section-header"><i class="bi bi-translate me-1"></i>Language & Notifications</h5>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
          <div class="mb-3">
            <label class="form-label"><i class="bi bi-flag me-1"></i>Language</label>
            <select class="form-select" name="language">
              <option value="en" <?= ($language == 'en') ? 'selected' : '' ?>>English</option>
              <option value="ms" <?= ($language == 'ms') ? 'selected' : '' ?>>Bahasa Melayu</option>
            </select>
          </div>
          <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" name="notifications_enabled" id="notifications_enabled" <?= ($notifications_enabled) ? 'checked' : '' ?>>
            <label class="form-check-label" for="notifications_enabled"><i class="bi bi-bell-fill me-1"></i>Enable Notifications</label>
          </div>
          <button type="submit" name="update_preferences" class="btn btn-gradient"><i class="bi bi-save2 me-1"></i>Update Preferences</button>
        </form>
      </div>

      <!-- 🔒 Security -->
      <div class="card p-4">
        <h5 class="section-header"><i class="bi bi-shield-lock-fill me-1"></i>Security</h5>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label"><i class="bi bi-key-fill me-1"></i>Current Password</label>
              <div class="input-group">
                <input type="password" class="form-control rounded-start" name="current_password" id="current_password" required>
                <span class="input-group-text toggle-pass"><i class="bi bi-eye-slash"></i></span>
              </div>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label"><i class="bi bi-lock-fill me-1"></i>New Password</label>
              <div class="input-group">
                <input type="password" class="form-control rounded-start" name="new_password" id="new_password" required>
                <span class="input-group-text toggle-pass"><i class="bi bi-eye-slash"></i></span>
              </div>

              <!-- Progress bar & checklist -->
              <div class="progress mt-2">
                <div id="strengthBar" class="progress-bar"></div>
              </div>
              <ul class="password-rules mt-2 text-start" id="passwordRules">
                <li id="lengthRule"><i class="bi bi-x-circle text-danger"></i> At least 8 characters</li>
                <li id="upperRule"><i class="bi bi-x-circle text-danger"></i> Contains uppercase letter</li>
                <li id="lowerRule"><i class="bi bi-x-circle text-danger"></i> Contains lowercase letter</li>
                <li id="numberRule"><i class="bi bi-x-circle text-danger"></i> Contains number</li>
                <li id="specialRule"><i class="bi bi-x-circle text-danger"></i> Contains special character</li>
              </ul>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label"><i class="bi bi-lock-fill me-1"></i>Confirm Password</label>
              <div class="input-group">
                <input type="password" class="form-control rounded-start" name="confirm_password" id="confirm_password" required>
                <span class="input-group-text toggle-pass"><i class="bi bi-eye-slash"></i></span>
              </div>
            </div>
          </div>
          <button type="submit" name="update_password" class="btn btn-gradient"><i class="bi bi-key-fill me-1"></i>Change Password</button>
          <a href="logout.php" class="btn btn-danger ms-2"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
        </form>
      </div>

    <?php else: ?>
      <!-- 🧭 ADMIN SETTINGS + Security -->
      <div class="card p-4 mb-4">
        <h5 class="section-header"><i class="bi bi-gear-wide-connected me-1"></i>System Settings</h5>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
          <div class="mb-3">
            <label class="form-label"><i class="bi bi-translate me-1"></i>System Language</label>
            <select class="form-select" name="language">
              <option value="en">English</option>
              <option value="ms">Bahasa Melayu</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label"><i class="bi bi-tools me-1"></i>Maintenance Mode</label>
            <select class="form-select" name="maintenance">
              <option value="off">Off</option>
              <option value="on">On</option>
            </select>
          </div>
          <button type="submit" name="update_system" class="btn btn-gradient"><i class="bi bi-save-fill me-1"></i>Save Settings</button>
        </form>
      </div>

      <div class="card p-4">
        <h5 class="section-header"><i class="bi bi-shield-lock-fill me-1"></i>Security</h5>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label"><i class="bi bi-lock-fill me-1"></i>New Password</label>
              <div class="input-group">
                <input type="password" class="form-control rounded-start" name="new_password" id="admin_new_password" required>
                <span class="input-group-text toggle-pass"><i class="bi bi-eye-slash"></i></span>
              </div>

              <div class="progress mt-2">
                <div id="admin_strengthBar" class="progress-bar"></div>
              </div>
              <ul class="password-rules mt-2 text-start" id="admin_passwordRules">
                <li id="admin_lengthRule"><i class="bi bi-x-circle text-danger"></i> At least 8 characters</li>
                <li id="admin_upperRule"><i class="bi bi-x-circle text-danger"></i> Contains uppercase letter</li>
                <li id="admin_lowerRule"><i class="bi bi-x-circle text-danger"></i> Contains lowercase letter</li>
                <li id="admin_numberRule"><i class="bi bi-x-circle text-danger"></i> Contains number</li>
                <li id="admin_specialRule"><i class="bi bi-x-circle text-danger"></i> Contains special character</li>
              </ul>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label"><i class="bi bi-lock-fill me-1"></i>Confirm Password</label>
              <div class="input-group">
                <input type="password" class="form-control rounded-start" name="confirm_password" id="admin_confirm_password" required>
                <span class="input-group-text toggle-pass"><i class="bi bi-eye-slash"></i></span>
              </div>
            </div>
          </div>
          <button type="submit" name="update_password" class="btn btn-gradient"><i class="bi bi-key-fill me-1"></i>Change Password</button>
          <a href="logout.php" class="btn btn-danger ms-2"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
        </form>
      </div>
    <?php endif; ?>
  </div>


  <!-- ✅ Password Toggle + Strength Script -->
  <script>
    document.querySelectorAll('.toggle-pass').forEach(toggle => {
      toggle.addEventListener('click', function() {
        const input = this.previousElementSibling;
        const icon = this.querySelector('i');
        input.type = input.type === 'password' ? 'text' : 'password';
        icon.classList.toggle('bi-eye');
        icon.classList.toggle('bi-eye-slash');
      });
    });

    function initStrengthTracker(passwordId, barId, listPrefix) {
      const password = document.getElementById(passwordId);
      const strengthBar = document.getElementById(barId);
      const rules = {
        length: document.getElementById(listPrefix + '_lengthRule'),
        upper: document.getElementById(listPrefix + '_upperRule'),
        lower: document.getElementById(listPrefix + '_lowerRule'),
        number: document.getElementById(listPrefix + '_numberRule'),
        special: document.getElementById(listPrefix + '_specialRule')
      };
      const checklist = document.getElementById(listPrefix + '_passwordRules');

      password.addEventListener('input', () => {
        const val = password.value;
        checklist.style.display = val ? 'block' : 'none';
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
    }

    // Student + Admin trackers
    if (document.getElementById('new_password')) initStrengthTracker('new_password', 'strengthBar', 'password');
    if (document.getElementById('admin_new_password')) initStrengthTracker('admin_new_password', 'admin_strengthBar', 'admin');
  </script>
</body>
</html>
