<?php
$page = 'simulation';
session_start();
include 'db.php';

// ✅ Ensure only students
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'student') {
  header("Location: login.php");
  exit();
}

$student_id = (int)($_SESSION['user_id'] ?? 0);
$email_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// ✅ Validate email_id
if ($email_id <= 0) {
  die("<div class='alert alert-danger text-center mt-5'>Invalid email ID.</div>");
}

/* ---------------------------
   Fetch Email Simulation Details
---------------------------- */
$sql = "SELECT e.email_id, e.subject, e.sender, e.body, e.attachment, e.created_at,
               CASE WHEN e.is_phishing = 1 THEN 'Phishing' ELSE 'Genuine' END AS category
        FROM emails_simulation e
        WHERE e.email_id = ?
          AND EXISTS (
            SELECT 1 FROM simulation_attempts sa
            WHERE sa.email_id = e.email_id AND sa.users_id = ?
          )
        LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $email_id, $student_id);
$stmt->execute();
$email = $stmt->get_result()->fetch_assoc();

if (!$email) {
  die("<div class='alert alert-warning text-center mt-5'>Email not found.</div>");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>PhishBait - View Simulation Email</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(135deg, #0077b6, #00b4d8);
      min-height: 100vh;
      font-family: 'Segoe UI', sans-serif;
    }
    .card {
      border-radius: 1rem;
      box-shadow: 0 6px 15px rgba(0,0,0,0.2);
      background: #fff;
      margin-top: 30px;
    }
    .email-header {
      border-bottom: 1px solid #ddd;
      padding-bottom: 10px;
      margin-bottom: 15px;
    }
    .email-body {
      white-space: pre-wrap;
      line-height: 1.6;
    }
    .btn-back {
      margin-top: 20px;
    }
  </style>
</head>
<body>

<?php include 'navbar_student.php'; ?>

<div class="container mt-4 mb-5">
  <div class="card p-4">
    <div class="email-header">
      <h4 class="mb-1"><i class="bi bi-envelope-open text-primary"></i> <?= htmlspecialchars($email['subject']); ?></h4>
      <p class="mb-1"><strong>From:</strong> <?= htmlspecialchars($email['sender']); ?></p>
      <p class="mb-1"><strong>Category:</strong>
        <?= $email['category'] === 'Phishing'
            ? "<span class='badge bg-danger'><i class='bi bi-exclamation-triangle-fill'></i> Phishing</span>"
            : "<span class='badge bg-success'><i class='bi bi-check-circle-fill'></i> Genuine</span>"; ?>
      </p>
      <small class="text-muted">Received on <?= htmlspecialchars($email['created_at']); ?></small>
    </div>

    <div class="email-body">
      <?= nl2br(htmlspecialchars($email['body'])); ?>
    </div>

    <?php if (!empty($email['attachment'])): ?>
      <div class="mt-4">
        <h6><i class="bi bi-paperclip"></i> Attachment</h6>
        <a href="uploads/<?= htmlspecialchars($email['attachment']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
          <i class="bi bi-eye"></i> View Attachment
        </a>
      </div>
    <?php endif; ?>

    <div class="text-center btn-back">
      <a href="reports.php" class="btn btn-secondary"><i class="bi bi-arrow-left-circle"></i> Back to Reports</a>
    </div>
  </div>
</div>

</body>
</html>
