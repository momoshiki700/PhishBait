<?php 
$page = 'users'; 
session_start();
include 'db.php';

// ✅ Admin Access Only
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
  header("Location: login.php"); 
  exit();
}

// ✅ Ensure student ID provided
if (!isset($_GET['id'])) {
  die("⚠️ No student selected.");
}
$student_id = intval($_GET['id']);

// ✅ Handle verification approval / rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verification_action'])) {
  $action = $_POST['verification_action'];
  if (in_array($action, ['Approved', 'Rejected'])) {
    $stmt = $conn->prepare("UPDATE user_profiles SET verified_status = ?, last_updated = NOW() WHERE users_id = ?");
    $stmt->bind_param("si", $action, $student_id);
    $stmt->execute();
    header("Location: admin_student_view.php?id=$student_id&verified=1&status=$action");
    exit();
  }
}

// ✅ Fetch student info
$stmt = $conn->prepare("
  SELECT u.name, u.email, p.student_id_card, p.verified_status 
  FROM users u
  LEFT JOIN user_profiles p ON u.users_id = p.users_id
  WHERE u.users_id = ? AND u.role = 'student'
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
if (!$student) die("⚠️ Student not found.");

// --- Calculate stats ---
$score = 0; 
$phishingCaught = 0; 
$mistakes = 0;

// ✅ Quiz Score
$sqlQuiz = "SELECT AVG(percentage) AS score FROM quiz_attempt_summary WHERE users_id = ? AND status='completed'";
$stmt = $conn->prepare($sqlQuiz);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$resQuiz = $stmt->get_result()->fetch_assoc();
$score = round($resQuiz['score'] ?? 0);

// Simulation stats
$sqlSim = "SELECT choice, is_correct FROM simulation_attempts WHERE users_id = ?";
$stmt = $conn->prepare($sqlSim);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$resultSim = $stmt->get_result();
while ($row = $resultSim->fetch_assoc()) {
  if ($row['is_correct']) $phishingCaught++;
  else $mistakes++;
}

// --- Fetch simulation history ---
$simHistory = [];
$sql = "SELECT sa.simulation_id, sa.choice, sa.is_correct, sa.attempted_at, e.subject 
        FROM simulation_attempts sa
        JOIN emails_simulation e ON sa.email_id = e.email_id
        WHERE sa.users_id = ? 
        ORDER BY sa.attempted_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) $simHistory[] = $row;

// --- Fetch training history ---
$trainHistory = [];
$sql = "SELECT q.question_text, a.is_correct, a.attempts_at 
        FROM quiz_attempt_details a
        JOIN quiz_questions q ON a.question_id = q.quiz_id
        WHERE a.users_id = ? 
        ORDER BY a.attempts_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) $trainHistory[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PhishBait - Student Report</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    body {
      background: linear-gradient(135deg, #0077b6, #00b4d8);
      min-height: 100vh;
      animation: fadeInBody 1s ease-in;
    }
    @keyframes fadeInBody { from { opacity: 0; } to { opacity: 1; } }

    .card {
      border-radius: 1rem;
      box-shadow: 0 6px 15px rgba(0,0,0,0.2);
      background: #fff;
      animation: slideUp 0.8s ease-out;
    }
    @keyframes slideUp { from { transform: translateY(40px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

    .table-container { max-height: 300px; overflow-y: auto; }
    .table tbody tr:hover { background: #f1faff; }

    thead th {
      white-space: nowrap;
      text-align: center;
      vertical-align: middle;
    }

    .btn { transition: transform 0.2s, box-shadow 0.3s; }
    .btn:hover { transform: scale(1.05); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }

    .action-buttons {
      display: flex; flex-wrap: wrap; gap: 10px; justify-content: center;
    }
    .action-buttons .btn { flex: 1 1 auto; min-width: 140px; }
  </style>
</head>
<body>

<?php include 'navbar_admin.php'; ?>

<div class="container my-4">
  <h2 class="text-white"><i class="bi bi-file-earmark-person-fill me-2"></i>Student Report</h2>
  <p class="text-light">Detailed performance of <b><?= htmlspecialchars($student['name']); ?></b></p>

  <!-- ✅ SweetAlert2 Verification Success -->
  <?php if (isset($_GET['verified'])): ?>
    <script>
      Swal.fire({
        icon: 'success',
        title: 'Verification Updated',
        text: 'Student status set to "<?= $_GET['status']; ?>" successfully!',
        confirmButtonColor: '#0077b6'
      });
    </script>
  <?php endif; ?>

  <!-- Student Info -->
  <div class="card p-4 mb-4">
    <h5><i class="bi bi-person-vcard me-2 text-primary"></i>Student Information</h5>
    <p><b><i class="bi bi-person-fill me-1"></i>Name:</b> <?= htmlspecialchars($student['name']); ?></p>
    <p><b><i class="bi bi-envelope-fill me-1"></i>Email:</b> <?= htmlspecialchars($student['email']); ?></p>
    <p><b><i class="bi bi-bar-chart-fill me-1"></i>Awareness Score:</b> <?= $score; ?>%</p>
    <p><b><i class="bi bi-bug-fill me-1 text-danger"></i>Phishing Caught:</b> <?= $phishingCaught; ?></p>
    <p><b><i class="bi bi-x-octagon-fill me-1 text-danger"></i>Mistakes:</b> <?= $mistakes; ?></p>

    <hr>
    <h5><i class="bi bi-shield-check me-2 text-success"></i>Student Verification</h5>
    <?php if (!empty($student['student_id_card'])): ?>
      <p><b><i class="bi bi-patch-check-fill me-1"></i>Status:</b>
        <?php 
          $status = $student['verified_status'] ?? 'Pending';
          $badgeClass = $status === 'Approved' ? 'bg-success' : ($status === 'Rejected' ? 'bg-danger' : 'bg-warning text-dark');
          echo "<span class='badge $badgeClass px-3 py-2'>$status</span>";
        ?>
      </p>
      <p><b><i class="bi bi-card-image me-1"></i>Student ID Card:</b></p>
      <img src="<?= htmlspecialchars($student['student_id_card']); ?>" alt="Student ID Card" class="img-thumbnail mb-3" width="300">

      <?php if ($status === 'Pending' || empty($status)): ?>
      <form method="POST" id="verifyForm">
        <div class="action-buttons">
          <button type="button" class="btn btn-success" id="approveBtn"><i class="bi bi-check2-circle me-1"></i>Approve</button>
          <button type="button" class="btn btn-danger" id="rejectBtn"><i class="bi bi-x-circle me-1"></i>Reject</button>
          <input type="hidden" name="verification_action" id="verifyAction">
        </div>
      </form>
      <?php endif; ?>

    <?php else: ?>
      <p class="text-muted"><i class="bi bi-card-image me-1"></i>No student ID uploaded yet.</p>
    <?php endif; ?>
  </div>

  <!-- Export Section -->
  <div class="card p-3 text-center mb-4">
    <h5><i class="bi bi-box-arrow-up-right me-2 text-danger"></i>Export Student Report</h5>
    <div class="action-buttons mt-2">
      <form action="admin_export_pdf.php" method="post">
        <input type="hidden" name="student_id" value="<?= $student_id; ?>">
        <input type="hidden" name="export_scope" value="student">
        <button type="submit" class="btn btn-outline-danger">
          <i class="bi bi-file-earmark-pdf-fill me-1"></i>Export PDF
        </button>
      </form>
      <form action="admin_export_excel.php" method="post">
        <input type="hidden" name="student_id" value="<?= $student_id; ?>">
        <input type="hidden" name="export_scope" value="student">
        <button type="submit" class="btn btn-outline-success">
          <i class="bi bi-file-earmark-excel-fill me-1"></i>Export Excel
        </button>
      </form>
    </div>
  </div>

  <!-- Simulation History -->
  <div class="card p-3 mb-4">
    <h5><i class="bi bi-envelope-open-fill me-2 text-primary"></i>Simulation History</h5>
    <div class="table-container">
      <table class="table table-striped align-middle text-center" id="simTable">
        <thead class="table-dark">
          <tr>
            <th><i class="bi bi-calendar-event me-1"></i>Date</th>
            <th><i class="bi bi-file-earmark-text me-1"></i>Scenario</th>
            <th><i class="bi bi-hand-index me-1"></i>Choice</th>
            <th><i class="bi bi-check2-square me-1"></i>Correct?</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($simHistory)): foreach($simHistory as $sim): ?>
          <tr>
            <td><?= $sim['attempted_at']; ?></td>
            <td><?= htmlspecialchars($sim['subject']); ?></td>
            <td><?= $sim['choice']=='report'?'🚨 Reported':($sim['choice']=='open'?'📬 Opened':'🙈 Ignored'); ?></td>
            <td><?= $sim['is_correct'] ? "✅ Yes" : "❌ No"; ?></td>
          </tr>
          <?php endforeach; else: ?>
          <tr><td colspan="4" class="text-center text-muted"><i class="bi bi-exclamation-circle me-1"></i>No simulation data</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Training History -->
  <div class="card p-3 mb-4">
    <h5><i class="bi bi-book-fill me-2 text-success"></i>Training Module History</h5>
    <div class="table-container">
      <table class="table table-striped align-middle text-center" id="trainTable">
        <thead class="table-dark">
          <tr>
            <th><i class="bi bi-calendar-event me-1"></i>Date</th>
            <th><i class="bi bi-chat-left-dots me-1"></i>Question</th>
            <th><i class="bi bi-award-fill me-1"></i>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($trainHistory)): foreach($trainHistory as $train): ?>
          <tr>
            <td><?= $train['attempts_at']; ?></td>
            <td><?= htmlspecialchars($train['question_text']); ?></td>
            <td><?= $train['is_correct'] ? "✅ Correct" : "❌ Wrong"; ?></td>
          </tr>
          <?php endforeach; else: ?>
          <tr><td colspan="3" class="text-center text-muted"><i class="bi bi-exclamation-circle me-1"></i>No training history</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.getElementById('approveBtn')?.addEventListener('click', () => confirmAction('Approved'));
document.getElementById('rejectBtn')?.addEventListener('click', () => confirmAction('Rejected'));

function confirmAction(status) {
  Swal.fire({
    title: status === 'Approved' ? 'Approve Student?' : 'Reject Student?',
    text: 'You are about to set this student as ' + status + '.',
    icon: status === 'Approved' ? 'success' : 'warning',
    showCancelButton: true,
    confirmButtonColor: status === 'Approved' ? '#198754' : '#dc3545',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, ' + status
  }).then(result => {
    if (result.isConfirmed) {
      document.getElementById('verifyAction').value = status;
      document.getElementById('verifyForm').submit();
    }
  });
}
</script>
</body>
</html>
