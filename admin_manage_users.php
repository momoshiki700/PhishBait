<?php 
$page = 'users'; 
session_start(); 
include 'db.php';

// ✅ Only allow admins
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
  header("Location: login.php"); 
  exit();
}

/* =====================================================
   ✅ Handle New Admin Registration
===================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['addAdmin'])) {
  $name     = trim($_POST['name']);
  $email    = trim($_POST['email']);
  $password = $_POST['password'];
  $role     = "admin";

  if (empty($name) || empty($email) || empty($password)) {
    header("Location: admin_manage_users.php?error=missing_fields");
    exit();
  }

  $uppercase    = preg_match('@[A-Z]@', $password);
  $lowercase    = preg_match('@[a-z]@', $password);
  $number       = preg_match('@[0-9]@', $password);
  $specialChars = preg_match('@[^\w]@', $password);

  if (strlen($password) < 8 || !$uppercase || !$lowercase || !$number || !$specialChars) {
    header("Location: admin_manage_users.php?error=weak_password");
    exit();
  }

  $check = $conn->prepare("SELECT users_id FROM users WHERE email = ?");
  $check->bind_param("s", $email);
  $check->execute();
  $check->store_result();

  if ($check->num_rows > 0) {
    header("Location: admin_manage_users.php?error=email_exists");
    exit();
  }
  $check->close();

  $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
  $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())");
  $stmt->bind_param("ssss", $name, $email, $hashedPassword, $role);

  if ($stmt->execute()) {
    header("Location: admin_manage_users.php?success=added");
  } else {
    header("Location: admin_manage_users.php?error=add_failed");
  }

  $stmt->close();
  $conn->close();
  exit();
}

/* =====================================================
   ✅ Fetch Admins and Students
===================================================== */
$admins = [];
$sql = "SELECT users_id, name, email FROM users WHERE role = 'admin' ORDER BY created_at DESC";
$result = $conn->query($sql);
while ($row = $result->fetch_assoc()) $admins[] = $row;

$students = [];
$sql2 = "SELECT users_id, name, email FROM users WHERE role = 'student' ORDER BY created_at DESC";
$result2 = $conn->query($sql2);
while ($row = $result2->fetch_assoc()) $students[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PhishBait - Manage Users</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(135deg, #0077b6, #00b4d8);
      min-height: 100vh;
      animation: fadeInBody 1s ease-in;
    }
    @keyframes fadeInBody { from {opacity:0;} to {opacity:1;} }

    .card {
      border-radius: 1rem;
      box-shadow: 0 6px 15px rgba(0,0,0,0.2);
      background: #fff;
      transition: transform 0.3s, box-shadow 0.3s;
    }
    .card:hover { transform: translateY(-4px); box-shadow: 0 12px 20px rgba(0,0,0,0.25); }

    .badge-admin { background-color: #0d6efd; }
    .badge-student { background-color: #198754; }

    .action-buttons { display: flex; flex-wrap: wrap; gap: 6px; justify-content: center; }
    .action-buttons .btn { flex: 1 1 auto; min-width: 90px; transition: transform 0.2s, box-shadow 0.3s; }
    .action-buttons .btn:hover { transform: scale(1.05); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }

    .modal-content { border-radius: 1rem; animation: fadeInModal 0.5s ease-in; }
    @keyframes fadeInModal { from {opacity:0; transform:scale(0.95);} to {opacity:1; transform:scale(1);} }

    .input-group-text { cursor: pointer; }

    #resetStrengthBar, #addStrengthBar { height: 8px; border-radius: 5px; transition: width 0.3s, background-color 0.3s; }
    .password-rules { font-size: 0.9rem; margin-top: 10px; display: none; }
    .password-rules li { list-style: none; margin: 3px 0; }
    .password-rules i { margin-right: 6px; }

    thead th {
      white-space: nowrap;
      text-align: center;
      vertical-align: middle;
      padding: 10px 12px;
    }
  </style>
</head>
<body>

  <?php include 'navbar_admin.php'; ?>

  <div class="container my-4">
    <h2 class="text-white"><i class="bi bi-people-fill me-2"></i>Manage Users</h2>
    <p class="text-light">Admins can add new admins, reset passwords, or review students.</p>

    <!-- Add Admin Button -->
    <div class="mb-3">
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAdminModal">
        <i class="bi bi-person-plus-fill me-1"></i> Add New Admin
      </button>
    </div>

    <!-- Admins Table -->
    <div class="card p-3 mb-4">
      <h4><i class="bi bi-shield-lock-fill me-2 text-primary"></i>Admin Accounts</h4>
      <table class="table table-striped align-middle text-center">
        <thead class="table-dark">
          <tr>
            <th><i class="bi bi-hash me-1"></i>No.</th>
            <th><i class="bi bi-person-badge me-1"></i>Name</th>
            <th><i class="bi bi-envelope-fill me-1"></i>Email</th>
            <th><i class="bi bi-award-fill me-1"></i>Role</th>
            <th><i class="bi bi-gear-fill me-1"></i>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($admins)): foreach($admins as $index=>$a): ?>
            <tr>
              <td><?= $index+1; ?></td>
              <td><?= htmlspecialchars($a['name']); ?></td>
              <td><?= htmlspecialchars($a['email']); ?></td>
              <td><span class="badge badge-admin"><i class="bi bi-person-gear me-1"></i>Admin</span></td>
              <td>
                <div class="action-buttons">
                  <button class="btn btn-sm btn-outline-secondary reset-btn" data-id="<?= $a['users_id']; ?>" data-name="<?= htmlspecialchars($a['name']); ?>" data-email="<?= htmlspecialchars($a['email']); ?>">
                    <i class="bi bi-key-fill me-1"></i>Reset
                  </button>
                  <button class="btn btn-sm btn-outline-danger delete-btn" data-id="<?= $a['users_id']; ?>" data-name="<?= htmlspecialchars($a['name']); ?>">
                    <i class="bi bi-trash3-fill me-1"></i>Delete
                  </button>
                </div>
              </td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="5" class="text-center text-muted">No admins found</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Students Table -->
    <div class="card p-3">
      <h4><i class="bi bi-mortarboard-fill me-2 text-success"></i>Student Accounts</h4>
      <table class="table table-striped align-middle text-center">
        <thead class="table-dark">
          <tr>
            <th><i class="bi bi-hash me-1"></i>No.</th>
            <th><i class="bi bi-person-badge me-1"></i>Name</th>
            <th><i class="bi bi-envelope-fill me-1"></i>Email</th>
            <th><i class="bi bi-award-fill me-1"></i>Role</th>
            <th><i class="bi bi-gear-fill me-1"></i>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($students)): foreach($students as $index=>$s): ?>
            <tr>
              <td><?= $index+1; ?></td>
              <td><?= htmlspecialchars($s['name']); ?></td>
              <td><?= htmlspecialchars($s['email']); ?></td>
              <td><span class="badge badge-student"><i class="bi bi-person-fill me-1"></i>Student</span></td>
              <td>
                <div class="action-buttons">
                  <a href="admin_student_view.php?id=<?= $s['users_id']; ?>" class="btn btn-sm btn-outline-info">
                    <i class="bi bi-eye-fill me-1"></i>View
                  </a>
                  <button class="btn btn-sm btn-outline-secondary reset-btn" data-id="<?= $s['users_id']; ?>" data-name="<?= htmlspecialchars($s['name']); ?>" data-email="<?= htmlspecialchars($s['email']); ?>">
                    <i class="bi bi-key-fill me-1"></i>Reset
                  </button>
                  <button class="btn btn-sm btn-outline-danger delete-btn" data-id="<?= $s['users_id']; ?>" data-name="<?= htmlspecialchars($s['name']); ?>">
                    <i class="bi bi-trash3-fill me-1"></i>Delete
                  </button>
                </div>
              </td>
            </tr>
          <?php endforeach; else: ?>
            <tr><td colspan="5" class="text-center text-muted">No students found</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- ✅ Add Admin Modal (with Password Strength + Checklist) -->
  <div class="modal fade" id="addAdminModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><i class="bi bi-person-plus-fill me-2 text-primary"></i>Register New Admin</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <form method="post" action="">
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-person me-1"></i>Full Name</label>
              <input type="text" name="name" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-envelope-at me-1"></i>Email</label>
              <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-lock-fill me-1"></i>Password</label>
              <div class="input-group">
                <input type="password" class="form-control rounded-start" id="addAdminPassword" name="password" required>
                <span class="input-group-text bg-white" id="toggleAddPassword"><i class="bi bi-eye-slash"></i></span>
              </div>
              <div class="progress mt-2">
                <div id="addStrengthBar" class="progress-bar"></div>
              </div>
              <ul class="password-rules mt-2 text-start" id="addPasswordRules">
                <li id="addLengthRule"><i class="bi bi-x-circle text-danger"></i> At least 8 characters</li>
                <li id="addUpperRule"><i class="bi bi-x-circle text-danger"></i> Contains uppercase letter</li>
                <li id="addLowerRule"><i class="bi bi-x-circle text-danger"></i> Contains lowercase letter</li>
                <li id="addNumberRule"><i class="bi bi-x-circle text-danger"></i> Contains number</li>
                <li id="addSpecialRule"><i class="bi bi-x-circle text-danger"></i> Contains special character</li>
              </ul>
            </div>
            <button type="submit" name="addAdmin" class="btn btn-primary w-100">
              <i class="bi bi-save-fill me-1"></i>Save Admin
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- ✅ Reset Password Modal (kept identical) -->
  <div class="modal fade" id="resetModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><i class="bi bi-key-fill me-2 text-success"></i>Reset Password</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <form method="post" action="user_reset_password.php">
            <input type="hidden" name="user_id" id="resetUserId">
            <p id="resetUser" class="fw-bold"></p>
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-lock-fill me-1"></i>New Password</label>
              <div class="input-group">
                <input type="password" class="form-control rounded-start" id="resetPassword" name="new_password" required>
                <span class="input-group-text bg-white" id="toggleResetPassword"><i class="bi bi-eye-slash"></i></span>
              </div>
              <div class="progress mt-2">
                <div id="resetStrengthBar" class="progress-bar"></div>
              </div>
              <ul class="password-rules mt-2 text-start" id="resetPasswordRules">
                <li id="lengthRule"><i class="bi bi-x-circle text-danger"></i> At least 8 characters</li>
                <li id="upperRule"><i class="bi bi-x-circle text-danger"></i> Contains uppercase letter</li>
                <li id="lowerRule"><i class="bi bi-x-circle text-danger"></i> Contains lowercase letter</li>
                <li id="numberRule"><i class="bi bi-x-circle text-danger"></i> Contains number</li>
                <li id="specialRule"><i class="bi bi-x-circle text-danger"></i> Contains special character</li>
              </ul>
            </div>
            <button type="submit" name="resetPassword" class="btn btn-success w-100">
              <i class="bi bi-save-fill me-1"></i>Save New Password
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    // 👁️ Toggle Add Admin Password
    document.getElementById('toggleAddPassword').addEventListener('click', function() {
      const input = document.getElementById('addAdminPassword');
      const icon = this.querySelector('i');
      input.type = input.type === 'password' ? 'text' : 'password';
      icon.classList.toggle('bi-eye');
      icon.classList.toggle('bi-eye-slash');
    });

    // 🔒 Add Admin Password Strength
    const addPwd = document.getElementById('addAdminPassword');
    const addBar = document.getElementById('addStrengthBar');
    const addRules = {
      length: document.getElementById('addLengthRule'),
      upper: document.getElementById('addUpperRule'),
      lower: document.getElementById('addLowerRule'),
      number: document.getElementById('addNumberRule'),
      special: document.getElementById('addSpecialRule')
    };

    addPwd.addEventListener('input', () => {
      const val = addPwd.value;
      document.getElementById('addPasswordRules').style.display = val ? 'block' : 'none';
      let score = 0;
      const checks = {
        length: val.length >= 8,
        upper: /[A-Z]/.test(val),
        lower: /[a-z]/.test(val),
        number: /[0-9]/.test(val),
        special: /[^A-Za-z0-9]/.test(val)
      };

      Object.keys(checks).forEach(k => {
        const li = addRules[k];
        if (checks[k]) { li.querySelector('i').className = 'bi bi-check-circle text-success'; score++; }
        else { li.querySelector('i').className = 'bi bi-x-circle text-danger'; }
      });

      const pct = (score / 5) * 100;
      addBar.style.width = pct + '%';
      if (pct < 40) addBar.className = 'progress-bar bg-danger';
      else if (pct < 80) addBar.className = 'progress-bar bg-warning';
      else addBar.className = 'progress-bar bg-success';
    });

    // 👁️ Toggle Reset Password
    document.getElementById('toggleResetPassword').addEventListener('click', function() {
      const input = document.getElementById('resetPassword');
      const icon = this.querySelector('i');
      input.type = input.type === 'password' ? 'text' : 'password';
      icon.classList.toggle('bi-eye');
      icon.classList.toggle('bi-eye-slash');
    });

    // 🔒 Reset Password Strength
    const resetPwd = document.getElementById('resetPassword');
    const resetBar = document.getElementById('resetStrengthBar');
    const resetRulesList = document.getElementById('resetPasswordRules');
    const resetRules = {
      length: document.getElementById('lengthRule'),
      upper: document.getElementById('upperRule'),
      lower: document.getElementById('lowerRule'),
      number: document.getElementById('numberRule'),
      special: document.getElementById('specialRule')
    };

    resetPwd.addEventListener('input', () => {
      const val = resetPwd.value;
      resetRulesList.style.display = val ? 'block' : 'none';
      let score = 0;

      const checks = {
        length: val.length >= 8,
        upper: /[A-Z]/.test(val),
        lower: /[a-z]/.test(val),
        number: /[0-9]/.test(val),
        special: /[^A-Za-z0-9]/.test(val)
      };

      Object.keys(checks).forEach(k => {
        const li = resetRules[k];
        if (checks[k]) { 
          li.querySelector('i').className = 'bi bi-check-circle text-success';
          score++;
        } else {
          li.querySelector('i').className = 'bi bi-x-circle text-danger';
        }
      });

      const pct = (score / 5) * 100;
      resetBar.style.width = pct + '%';
      if (pct < 40) resetBar.className = 'progress-bar bg-danger';
      else if (pct < 80) resetBar.className = 'progress-bar bg-warning';
      else resetBar.className = 'progress-bar bg-success';
    });

    // 🔁 Reset Modal
    document.querySelectorAll('.reset-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        document.getElementById('resetUserId').value = btn.dataset.id;
        document.getElementById('resetUser').textContent = `Reset password for: ${btn.dataset.name} (${btn.dataset.email})`;
        new bootstrap.Modal(document.getElementById('resetModal')).show();
      });
    });

    // 🗑️ Delete Confirmation
    document.querySelectorAll('.delete-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        const id = btn.dataset.id, name = btn.dataset.name;
        Swal.fire({
          title: 'Delete this user?',
          text: `User "${name}" will be permanently removed.`,
          icon: 'warning', showCancelButton: true,
          confirmButtonText: 'Yes, delete it!', cancelButtonText: 'Cancel'
        }).then(r => { if (r.isConfirmed) window.location.href = `user_delete.php?id=${id}`; });
      });
    });

    // ✅ Toasts
    const Toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 2000, timerProgressBar: true });
    <?php if(isset($_GET['success']) && $_GET['success']=='added'): ?>Toast.fire({icon:'success',title:'Admin Added Successfully!'});<?php endif;?>
    <?php if(isset($_GET['reset'])): ?>Toast.fire({icon:'info',title:'Password Reset Successfully!'});<?php endif;?>
    <?php if(isset($_GET['deleted'])): ?>Toast.fire({icon:'success',title:'User Deleted Successfully!'});<?php endif;?>
    <?php if(isset($_GET['error']) && $_GET['error']=='email_exists'): ?>Toast.fire({icon:'error',title:'Email already exists!'});<?php endif;?>
    <?php if(isset($_GET['error']) && $_GET['error']=='weak_password'): ?>Toast.fire({icon:'warning',title:'Weak password! Use A-Z, a-z, 0-9 & symbol.'});<?php endif;?>
  </script>
</body>
</html>
