<?php 
$page = 'inbox'; 
session_start();
include 'db.php';

// 🔒 Only allow logged-in students
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'student') {
  header("Location: login.php"); 
  exit();
}

$student_id = $_SESSION['user_id'];

/* =========================================================
   ✅ HANDLE STUDENT ACTIONS (REPORT / OPEN)
   ========================================================= */
if (isset($_POST['action'])) {
  $email_id = intval($_POST['email_id']);
  $choice   = $_POST['action'];

  // 🚫 Prevent multiple final answers
  $check = $conn->prepare("SELECT choice FROM simulation_attempts WHERE users_id=? AND email_id=?");
  $check->bind_param("ii", $student_id, $email_id);
  $check->execute();
  $check->bind_result($existing_choice);
  $check->fetch();
  $check->close();

  if ($existing_choice && in_array($existing_choice, ['report', 'open'])) {
    $_SESSION['toast'] = ['type'=>'warning', 'message'=>'⚠️ You already answered this email.'];
    header("Location: inbox.php");
    exit();
  }

  // Get ground truth
  $stmt = $conn->prepare("SELECT is_phishing FROM emails_simulation WHERE email_id = ?");
  $stmt->bind_param("i", $email_id);
  $stmt->execute();
  $stmt->bind_result($is_phishing);
  $stmt->fetch();
  $stmt->close();

  // ✅ Determine correctness & marks
  $correct = 0;
  $marks   = 0;
  if (($choice == "report" && $is_phishing == 1) || 
      ($choice == "open" && $is_phishing == 0)) {
    $correct = 1;
    $marks   = 2;
  } else {
    $marks = 0;
  }

  // If user previously previewed (ignored), update it instead of inserting new
  $stmt = $conn->prepare("SELECT simulation_id FROM simulation_attempts WHERE users_id=? AND email_id=? LIMIT 1");
  $stmt->bind_param("ii", $student_id, $email_id);
  $stmt->execute();
  $stmt->bind_result($attempt_id);
  $stmt->fetch();
  $stmt->close();

  if ($attempt_id) {
  $stmt = $conn->prepare("UPDATE simulation_attempts
                          SET choice=?, is_correct=?, marks=?, attempted_at=NOW()
                          WHERE simulation_id=?");
  $stmt->bind_param("siii", $choice, $correct, $marks, $attempt_id);
  } else {
    $stmt = $conn->prepare("INSERT INTO simulation_attempts 
      (users_id, email_id, choice, is_correct, marks, attempted_at) 
      VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param("iisii", $student_id, $email_id, $choice, $correct, $marks);
  }
  $stmt->execute();
  $stmt->close();

  $_SESSION['toast'] = [
    'type' => $correct ? 'success' : 'danger',
    'message' => $correct ? '✅ Correct choice! (+2 marks)' : '❌ Wrong choice! (0 marks)'
  ];
  header("Location: inbox.php");
  exit();
}

/* =========================================================
   ✅ FETCH EMAILS
   ========================================================= */
$emails = [];
$sql = "SELECT e.email_id, e.subject, e.sender, e.body, e.is_phishing,
               (SELECT choice FROM simulation_attempts sa 
                WHERE sa.email_id = e.email_id AND sa.users_id=? 
                AND sa.choice IN ('report','open') LIMIT 1) AS answered_choice
        FROM emails_simulation e
        ORDER BY RAND() LIMIT 10";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result && $result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $emails[] = $row;
  }
}
$stmt->close();

/* =========================================================
   ✅ FETCH STUDENT HISTORY
   ========================================================= */
$history = [];
$sql3 = "SELECT sa.choice, sa.is_correct, sa.marks, sa.attempted_at, e.subject, e.is_phishing
         FROM simulation_attempts sa 
         JOIN emails_simulation e ON sa.email_id = e.email_id 
         WHERE sa.users_id = ? 
         ORDER BY sa.attempted_at DESC 
         LIMIT 5";
$stmt = $conn->prepare($sql3);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result3 = $stmt->get_result();
if ($result3 && $result3->num_rows > 0) {
  while ($row = $result3->fetch_assoc()) {
    $history[] = $row;
  }
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PhishBait - Simulation Inbox</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(135deg, #0077b6, #00b4d8);
      min-height: 100vh;
      animation: fadeInBody 1s ease-in;
    }
    @keyframes fadeInBody { from { opacity: 0; } to { opacity: 1; } }
    .card {
      border-radius: 1rem; box-shadow: 0 6px 15px rgba(0,0,0,0.2);
      animation: slideUp 0.8s ease-out;
      transition: transform 0.3s, box-shadow 0.3s; background: #fff;
    }
    .card:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.25); }
    @keyframes slideUp { from { transform: translateY(50px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
    .email-list { max-height: 500px; overflow-y: auto; border-radius: 0.75rem; border: 1px solid #ddd; background: #fff; }
    .email-list .list-group-item {
      border: none; border-bottom: 1px solid #eee; padding: 12px 15px;
      display: flex; align-items: center; justify-content: space-between;
      transition: background 0.3s, transform 0.3s; opacity: 0; transform: translateY(20px);
    }
    .email-list .list-group-item:hover { background-color: #e0f7fa; transform: scale(1.02); }
    .email-list .list-group-item.show { animation: fadeSlideUp 0.6s forwards; }
    @keyframes fadeSlideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    .unread-text { font-weight: bold; color: #202124; }
    .email-preview { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 250px; }
    .btn[disabled] { cursor: not-allowed; }
    .btn:hover { transform: scale(1.05); }
    .table-responsive { overflow-x: auto; }
    .toast-container { position: fixed; top: 1rem; right: 1rem; z-index: 3000; }
  </style>
</head>
<body>

  <?php include 'navbar_student.php'; ?>

  <div class="container my-4">
    <h2 class="text-white"><i class="bi bi-envelope-paper-fill me-2"></i>Simulation Inbox</h2>
    <p class="text-light"><i class="bi bi-lightbulb me-1"></i> Practice identifying phishing vs genuine emails.</p>

    <div class="row">
      <!-- Email List -->
      <div class="col-md-4">
        <div class="list-group email-list" id="emailList" style="max-height: 500px; overflow-y: auto; overflow-x: hidden;">
          <?php foreach($emails as $email): ?>
            <a href="#"
               class="list-group-item list-group-item-action email-item"
               data-id="<?= $email['email_id']; ?>"
               data-subject="<?= htmlspecialchars($email['subject']); ?>"
               data-sender="<?= htmlspecialchars($email['sender']); ?>"
               data-body="<?= htmlspecialchars($email['body']); ?>"
               data-answered="<?= $email['answered_choice'] ? '1' : '0'; ?>">
              <div class="d-flex align-items-center">
                <i class="bi bi-envelope me-2 text-primary"></i>
                <span class="unread-text"><?= htmlspecialchars($email['subject']); ?></span>
              </div>
              <span class="email-preview"><?= substr(htmlspecialchars($email['body']), 0, 40); ?>...</span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Email Preview -->
      <div class="col-md-8">
        <div class="card p-3" id="emailContent">
          <h5><i class="bi bi-eye-fill me-1 text-primary"></i>Select an email to view</h5>
          <p class="text-muted">Click an email from the left list to see its details.</p>
        </div>
      </div>
    </div>

    <!-- Student History -->
    <div class="card p-3 mt-4">
      <h5><i class="bi bi-clock-history me-2"></i>Your Last Attempts</h5>
      <?php if (!empty($history)): ?>
        <div class="table-responsive">
          <table class="table table-striped align-middle">
            <thead class="table-light">
              <tr>
                <th>Date</th><th>Subject</th><th>Truth</th><th>Your Choice</th><th>Result</th><th>Marks</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($history as $h): ?>
                <tr>
                  <td><?= $h['attempted_at']; ?></td>
                  <td><?= htmlspecialchars($h['subject']); ?></td>
                  <td><?= $h['is_phishing'] ? "<span class='badge bg-danger'>Phishing</span>" : "<span class='badge bg-success'>Safe</span>"; ?></td>
                  <td>
                    <?php 
                      if ($h['choice'] == "report") echo "<i class='bi bi-flag-fill text-danger me-1'></i>Reported";
                      elseif ($h['choice'] == "open") echo "<i class='bi bi-envelope-open-fill text-success me-1'></i>Opened";
                      else echo "<i class='bi bi-eye-slash-fill text-secondary me-1'></i>Ignored";
                    ?>
                  </td>
                  <td><?= $h['is_correct'] ? "<span class='badge bg-success'>Correct</span>" : "<span class='badge bg-danger'>Wrong</span>"; ?></td>
                  <td><?= $h['marks']; ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p class="text-muted"><i class="bi bi-inbox me-1"></i>No attempts yet. Start practicing!</p>
      <?php endif; ?>
    </div>
  </div>

  <!-- 🔔 Toast -->
  <div class="toast-container">
    <?php if (isset($_SESSION['toast'])): 
      $toast = $_SESSION['toast']; unset($_SESSION['toast']); ?>
      <div id="toastMsg" class="toast align-items-center text-bg-<?= $toast['type']; ?> border-0">
        <div class="d-flex">
          <div class="toast-body"><?= htmlspecialchars($toast['message']); ?></div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <script>
  const emailItems = document.querySelectorAll(".email-item");
  const emailContent = document.getElementById("emailContent");

  emailItems.forEach((item, i) => setTimeout(() => item.classList.add("show"), i * 120));

  emailItems.forEach(item => {
    item.addEventListener("click", function(e) {
      e.preventDefault();
      let id = this.dataset.id, subject = this.dataset.subject, sender = this.dataset.sender, body = this.dataset.body, answered = this.dataset.answered;
      let reportBtn = `<button type="submit" name="action" value="report" class="btn btn-outline-danger btn-sm" ${answered == "1" ? "disabled" : ""}><i class='bi bi-flag-fill me-1'></i>Report</button>`;
      let openBtn   = `<button type="submit" name="action" value="open" class="btn btn-outline-success btn-sm" ${answered == "1" ? "disabled" : ""}><i class='bi bi-envelope-open-fill me-1'></i>Open</button>`;

      emailContent.innerHTML = `
        <div class="card shadow-sm border-0">
          <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center">
            <div>
              <h6 class="mb-0"><i class="bi bi-envelope-fill me-1 text-primary"></i>${subject || "(No subject)"}</h6>
              <small class="text-muted">From: ${sender}</small>
            </div>
            <div>
              <form method="post" class="d-inline">
                <input type="hidden" name="email_id" value="${id}">${reportBtn}
              </form>
              <form method="post" class="d-inline">
                <input type="hidden" name="email_id" value="${id}">${openBtn}
              </form>
            </div>
          </div>
          <div class="card-body" style="min-height: 250px;">
            <p style="white-space: pre-line;">${body}</p>
          </div>
        </div>`;

      // 🔥 Mark previewed as ignored (AJAX)
      if (answered == "0") {
        fetch("mark_preview.php", {
          method: "POST",
          headers: { "Content-Type": "application/x-www-form-urlencoded" },
          body: "email_id=" + id
        });
      }
    });
  });

  document.addEventListener("DOMContentLoaded", () => {
    const toastEl = document.getElementById("toastMsg");
    if (toastEl) new bootstrap.Toast(toastEl, { delay: 3000 }).show();
  });
  </script>
</body>
</html>
