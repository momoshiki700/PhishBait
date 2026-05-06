<?php
$page = 'profile';
session_start();
include 'db.php';

// ✅ Ensure login
if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

/* =========================================================
   ✅ FETCH USER + PROFILE DATA
   ========================================================= */
$sql = "
  SELECT 
    u.name AS user_name,
    u.email,
    u.role AS user_role,
    p.phone_num, p.organization, p.country,
    p.profile_picture, p.bio, p.student_id_card, p.verified_status,
    p.total_modules_completed, p.average_awareness_score, 
    p.phishing_caught, p.mistakes_made, p.scanner_usage_count, 
    p.certificates_earned, p.awareness_level, p.last_updated
  FROM users u
  LEFT JOIN user_profiles p ON u.users_id = p.users_id
  WHERE u.users_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

/* =========================================================
   ✅ AUTO-SYNC PROGRESS (students only)
   ========================================================= */
if ($role === 'student') {
  $q1 = $conn->prepare("SELECT COUNT(*) AS total FROM quiz_attempt_summary WHERE users_id=? AND status='completed'");
  $q1->bind_param("i", $user_id);
  $q1->execute();
  $totalModules = $q1->get_result()->fetch_assoc()['total'] ?? 0;

  $q2 = $conn->prepare("SELECT AVG(percentage) AS avg_score FROM quiz_attempt_summary WHERE users_id=? AND status='completed'");
  $q2->bind_param("i", $user_id);
  $q2->execute();
  $avgScore = round($q2->get_result()->fetch_assoc()['avg_score'] ?? 0, 2);

  $q3 = $conn->prepare("SELECT 
                          SUM(CASE WHEN is_correct=1 THEN 1 ELSE 0 END) AS caught, 
                          SUM(CASE WHEN is_correct=0 THEN 1 ELSE 0 END) AS mistakes 
                        FROM simulation_attempts WHERE users_id=?");
  $q3->bind_param("i", $user_id);
  $q3->execute();
  $phishData = $q3->get_result()->fetch_assoc();
  $phishingCaught = $phishData['caught'] ?? 0;
  $mistakes = $phishData['mistakes'] ?? 0;

  $q4 = $conn->prepare("SELECT COUNT(*) AS scans FROM scanner_logs WHERE users_id=?");
  $q4->bind_param("i", $user_id);
  $q4->execute();
  $scannerUsage = $q4->get_result()->fetch_assoc()['scans'] ?? 0;

  $q5 = $conn->prepare("SELECT COUNT(*) AS certs FROM certificates WHERE users_id=?");
  $q5->bind_param("i", $user_id);
  $q5->execute();
  $certificates = $q5->get_result()->fetch_assoc()['certs'] ?? 0;

  if ($avgScore >= 80) $level = "Expert";
  elseif ($avgScore >= 60) $level = "Advanced";
  elseif ($avgScore >= 40) $level = "Intermediate";
  else $level = "Beginner";

  $update = $conn->prepare("
    UPDATE user_profiles 
    SET total_modules_completed=?, average_awareness_score=?, phishing_caught=?, mistakes_made=?, 
        scanner_usage_count=?, certificates_earned=?, awareness_level=?, last_updated=NOW()
    WHERE users_id=?");
  $update->bind_param("idiiiisi", 
    $totalModules, $avgScore, $phishingCaught, $mistakes, 
    $scannerUsage, $certificates, $level, $user_id
  );
  $update->execute();
}

/* =========================================================
   ✅ HANDLE FORM SUBMISSIONS
   ========================================================= */
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  csrf_verify($_POST['csrf_token'] ?? null);

  // --- Edit Profile ---
  if (isset($_POST['save_profile'])) {
    $name         = trim($_POST['name']);
    $organization = trim($_POST['organization']);
    $role_title   = trim($_POST['role']); // same as user.role now
    $country      = trim($_POST['country']);
    $phone_num    = trim($_POST['phone_num']);
    $bio          = trim($_POST['bio']);

    // ✅ Handle profile picture upload
    $profilePic = $user['profile_picture'] ?? 'uploads/profile_pics/default-avatar.png';
    if (!empty($_FILES['profile_picture']['name']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
      $allowedMime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
      $allowedExt  = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
      $finfo       = new finfo(FILEINFO_MIME_TYPE);
      $mimeType    = $finfo->file($_FILES['profile_picture']['tmp_name']);
      $ext         = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));

      if (in_array($mimeType, $allowedMime) && in_array($ext, $allowedExt)) {
        $targetDir = "uploads/profile_pics/";
        if (!file_exists($targetDir)) mkdir($targetDir, 0755, true);
        $fileName = time() . "_" . bin2hex(random_bytes(8)) . "." . $ext;
        $targetFilePath = $targetDir . $fileName;
        if (move_uploaded_file($_FILES["profile_picture"]["tmp_name"], $targetFilePath)) {
          $profilePic = $targetFilePath;
        }
      }
    }

    // ✅ Ensure profile exists
    $check = $conn->prepare("SELECT COUNT(*) AS cnt FROM user_profiles WHERE users_id=?");
    $check->bind_param("i", $user_id);
    $check->execute();
    $exists = $check->get_result()->fetch_assoc()['cnt'] ?? 0;
    if ($exists == 0) {
      $insert = $conn->prepare("INSERT INTO user_profiles (users_id) VALUES (?)");
      $insert->bind_param("i", $user_id);
      $insert->execute();
    }

    // ✅ Update `users` table (main info)
    $stmt1 = $conn->prepare("UPDATE users SET name=?, role=? WHERE users_id=?");
    $stmt1->bind_param("ssi", $name, $role_title, $user_id);
    $stmt1->execute();

    // ✅ Update `user_profiles` table (details)
    $stmt2 = $conn->prepare("
      UPDATE user_profiles 
      SET organization=?, country=?, phone_num=?, bio=?, profile_picture=?, last_updated=NOW()
      WHERE users_id=?");
    $stmt2->bind_param("sssssi", 
      $organization, $country, $phone_num, $bio, $profilePic, $user_id
    );
    $stmt2->execute();

    $_SESSION['name'] = $name;
    $_SESSION['role'] = $role_title;

    header("Location: profile.php?success=updated");
    exit();
  }

  // --- Upload Student ID ---
  if ($role === 'student' && isset($_POST['upload_verification'])) {
    if (!empty($_FILES['student_id_card']['name'])) {
      $targetDir = "uploads/student_cards/";
      if (!file_exists($targetDir)) mkdir($targetDir, 0777, true);
      $fileName = time() . "_" . basename($_FILES["student_id_card"]["name"]);
      $targetFilePath = $targetDir . $fileName;
      if (move_uploaded_file($_FILES["student_id_card"]["tmp_name"], $targetFilePath)) {
        $stmt = $conn->prepare("
          UPDATE user_profiles 
          SET student_id_card=?, verified_status='Pending', last_updated=NOW() 
          WHERE users_id=?");
        $stmt->bind_param("si", $targetFilePath, $user_id);
        $stmt->execute();
        header("Location: profile.php?success=verify");
        exit();
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PhishBait - Profile</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
  body { background: linear-gradient(135deg, #0077b6, #00b4d8); color: #fff; min-height: 100vh; }
  .card { border-radius: 1rem; box-shadow: 0 6px 15px rgba(0,0,0,0.2); background: #fff; animation: fadeUp 0.6s ease-out; }
  @keyframes fadeUp { from {opacity:0;transform:translateY(20px);} to {opacity:1;transform:translateY(0);} }
  .profile-pic { width:130px;height:130px;border-radius:50%;object-fit:cover;border:5px solid #00b4d8;transition:0.3s; }
  .profile-pic:hover { transform:scale(1.05); }
  .btn-primary { background-color:#0077b6; border:none; }
  .btn-primary:hover { background-color:#0096c7; }
  .btn-upload, .btn-edit {
    background: linear-gradient(90deg, #00b4d8, #0077b6);
    color: #fff; font-weight:600; border:none; border-radius:0.5rem;
    padding:10px 22px; box-shadow:0 3px 8px rgba(0,0,0,0.3); transition:all 0.3s;
  }
  .btn-upload:hover, .btn-edit:hover { transform:translateY(-2px); background:linear-gradient(90deg,#0077b6,#00b4d8); }
  .section-title { color:#0077b6; font-weight:600; }
  .stat-card { border-radius:1rem; color:#fff; padding:20px; text-align:center; box-shadow:0 5px 12px rgba(0,0,0,0.2); }
  .bg-blue { background:linear-gradient(135deg,#0077b6,#00b4d8); }
  .bg-green { background:linear-gradient(135deg,#00b09b,#96c93d); }
  .bg-red { background:linear-gradient(135deg,#ff416c,#ff4b2b); }
  .bg-purple { background:linear-gradient(135deg,#8e2de2,#4a00e0); }
  .bg-orange { background:linear-gradient(135deg,#ff8008,#ffc837); }
  .bg-silver { background:linear-gradient(135deg,#bdc3c7,#2c3e50); }
</style>
</head>
<body>

<?php 
if ($role === 'student') include 'navbar_student.php'; 
else include 'navbar_admin.php';
?>

<div class="container my-5">
  <div class="card p-4">
    <div class="text-center mb-4">
      <img src="<?= htmlspecialchars($user['profile_picture'] ?? 'uploads/profile_pics/default-avatar.png') ?>" 
           alt="Profile Picture" class="profile-pic mb-3">
      <h4 class="fw-bold text-dark"><i class="bi bi-person-circle me-1 text-primary"></i><?= htmlspecialchars($user['user_name']) ?></h4>
      <p class="text-muted"><i class="bi bi-envelope-at me-1"></i><?= htmlspecialchars($user['email']) ?></p>
      <span class="badge bg-primary"><i class="bi bi-person-badge me-1"></i><?= htmlspecialchars(ucfirst($user['user_role'])) ?></span>
    </div>

    <!-- ✅ Action Buttons -->
    <div class="action-buttons mb-4 text-center">
      <button type="button" class="btn btn-edit me-2" data-bs-toggle="modal" data-bs-target="#editModal">
        <i class="bi bi-pencil-square me-1"></i>Edit Profile
      </button>

      <?php if ($role === 'student'): ?>
      <form method="POST" enctype="multipart/form-data" class="d-inline-block">
        <input type="hidden" name="upload_verification" value="1">
        <input type="file" name="student_id_card" id="studentCardInput" class="d-none" accept="image/*">
        <button type="button" id="uploadCardBtn" class="btn btn-upload">
          <i class="bi bi-file-earmark-arrow-up me-1"></i>Upload Student ID
        </button>
      </form>
      <?php endif; ?>
    </div>

    <!-- ℹ️ User Details -->
    <div class="mb-4 text-dark">
      <h5 class="section-title mb-3"><i class="bi bi-person-lines-fill me-1"></i>Profile Information</h5>
      <p><b><i class="bi bi-building me-1"></i>Organization:</b> <?= htmlspecialchars($user['organization'] ?? '—') ?></p>
      <p><b><i class="bi bi-geo-alt-fill me-1"></i>Country:</b> <?= htmlspecialchars($user['country'] ?? '—') ?></p>
      <p><b><i class="bi bi-telephone-fill me-1"></i>Phone:</b> <?= htmlspecialchars($user['phone_num'] ?? '—') ?></p>
      <p><b><i class="bi bi-chat-left-text me-1"></i>Bio:</b> <?= htmlspecialchars($user['bio'] ?? '—') ?></p>
    </div>

    <!-- 🪪 Student ID & Stats -->
    <?php if ($role === 'student'): ?>
      <hr>
      <div class="text-center my-4">
        <?php if (!empty($user['student_id_card'])): ?>
          <img src="<?= htmlspecialchars($user['student_id_card']); ?>" alt="Student ID Card" class="img-thumbnail mb-3" width="350">
          <div>
            <span class="badge <?= $user['verified_status'] === 'Approved' ? 'bg-success' : ($user['verified_status'] === 'Pending' ? 'bg-warning text-dark' : 'bg-secondary'); ?>">
              <i class="bi bi-patch-check-fill me-1"></i><?= htmlspecialchars($user['verified_status'] ?? 'Not Uploaded'); ?>
            </span>
          </div>
        <?php else: ?>
          <p class="text-muted fst-italic"><i class="bi bi-card-image me-1"></i>No student ID uploaded yet.</p>
        <?php endif; ?>
      </div>

      <h5 class="section-title mb-3 text-center"><i class="bi bi-bar-chart-fill me-1"></i>Training Overview</h5>
      <div class="row g-4 text-center mb-4">
        <div class="col-md-4 col-lg-3"><div class="stat-card bg-blue"><i class="bi bi-book-half"></i><h6>Modules</h6><h3><?= $user['total_modules_completed'] ?></h3></div></div>
        <div class="col-md-4 col-lg-3"><div class="stat-card bg-green"><i class="bi bi-graph-up-arrow"></i><h6>Score</h6><h3><?= $user['average_awareness_score'] ?>%</h3></div></div>
        <div class="col-md-4 col-lg-3"><div class="stat-card bg-purple"><i class="bi bi-bug-fill"></i><h6>Phishing</h6><h3><?= $user['phishing_caught'] ?></h3></div></div>
        <div class="col-md-4 col-lg-3"><div class="stat-card bg-red"><i class="bi bi-x-circle"></i><h6>Mistakes</h6><h3><?= $user['mistakes_made'] ?></h3></div></div>
        <div class="col-md-4 col-lg-3"><div class="stat-card bg-orange"><i class="bi bi-search"></i><h6>Scans</h6><h3><?= $user['scanner_usage_count'] ?></h3></div></div>
        <div class="col-md-4 col-lg-3"><div class="stat-card bg-silver"><i class="bi bi-award-fill"></i><h6>Certificates</h6><h3><?= $user['certificates_earned'] ?></h3></div></div>
        <div class="col-md-4 col-lg-3"><div class="stat-card bg-green"><i class="bi bi-lightbulb-fill"></i><h6>Level</h6><h4><?= $user['awareness_level'] ?></h4></div></div>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- ✏️ Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-person-gear me-1 text-primary"></i>Edit Profile</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold text-primary"><i class="bi bi-person-fill me-1"></i>Name</label>
              <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['user_name']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold text-primary"><i class="bi bi-person-badge me-1"></i>Role</label>
              <input type="text" name="role" class="form-control" value="<?= htmlspecialchars($user['user_role']) ?>" readonly>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold text-primary"><i class="bi bi-building me-1"></i>Organization</label>
              <input type="text" name="organization" class="form-control" value="<?= htmlspecialchars($user['organization']) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold text-primary"><i class="bi bi-geo-alt-fill me-1"></i>Country</label>
              <input type="text" name="country" class="form-control" value="<?= htmlspecialchars($user['country']) ?>">
            </div>
                        <div class="col-md-6">
              <label class="form-label fw-semibold text-primary">
                <i class="bi bi-telephone-fill me-1"></i>Phone Number
              </label>
              <input type="text" name="phone_num" class="form-control"
                     value="<?= htmlspecialchars($user['phone_num'] ?? '') ?>">
            </div>

            <div class="col-md-6">
              <label class="form-label fw-semibold text-primary">
                <i class="bi bi-image-fill me-1"></i>Profile Picture
              </label>
              <input type="file" name="profile_picture" class="form-control" accept="image/*">
            </div>

            <div class="col-md-12">
              <label class="form-label fw-semibold text-primary">
                <i class="bi bi-chat-left-text-fill me-1"></i>Bio
              </label>
              <textarea name="bio" rows="3" class="form-control"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="submit" name="save_profile" class="btn btn-primary">
            <i class="bi bi-save2 me-1"></i>Save Changes
          </button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
            <i class="bi bi-x-circle me-1"></i>Cancel
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ✅ SweetAlert & Upload Logic -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
  <?php if(isset($_GET['success']) && $_GET['success'] == 'updated'): ?>
    Swal.fire({
      toast: true,
      position: 'top-end',
      icon: 'success',
      title: 'Profile updated successfully!',
      showConfirmButton: false,
      timer: 2000
    });
  <?php elseif(isset($_GET['success']) && $_GET['success'] == 'verify'): ?>
    Swal.fire({
      toast: true,
      position: 'top-end',
      icon: 'success',
      title: 'Student ID uploaded! Awaiting verification.',
      showConfirmButton: false,
      timer: 2500
    });
  <?php endif; ?>

  // 🎓 Upload Student ID
  const uploadBtn = document.getElementById('uploadCardBtn');
  if (uploadBtn) {
    uploadBtn.addEventListener('click', () => document.getElementById('studentCardInput').click());
    const input = document.getElementById('studentCardInput');
    input.addEventListener('change', () => {
      if (input.files.length > 0) {
        Swal.fire({
          title: 'Upload Student ID?',
          text: 'Confirm upload for verification.',
          icon: 'question',
          showCancelButton: true,
          confirmButtonColor: '#0077b6',
          cancelButtonColor: '#6c757d',
          confirmButtonText: 'Yes, upload'
        }).then(res => { if (res.isConfirmed) input.closest('form').submit(); });
      }
    });
  }
</script>

</body>
</html>

