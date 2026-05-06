<?php 
$page = 'dashboard'; 
session_start();
include 'db.php';

// ✅ Ensure only students
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
  header("Location: login.php");
  exit();
}

$user_id = $_SESSION['user_id'];
$studentName = $_SESSION['name'] ?? 'Student';

// --- Awareness Score ---
$sql = "SELECT AVG(percentage) AS awareness FROM quiz_attempt_summary WHERE users_id = ? AND status = 'completed'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$awarenessScore = $res && $res['awareness'] ? round($res['awareness']) : 0;

// --- Phishing Caught & Mistakes ---
$phishingCaught = 0; $mistakes = 0;
$sql2 = "SELECT is_correct FROM simulation_attempts WHERE users_id = ?";
$stmt2 = $conn->prepare($sql2);
$stmt2->bind_param("i", $user_id);
$stmt2->execute();
$res2 = $stmt2->get_result();
while ($r = $res2->fetch_assoc()) {
  if ($r['is_correct']) $phishingCaught++;
  else $mistakes++;
}

// --- Training Progress ---
$totalModules = $conn->query("SELECT COUNT(*) AS total FROM modules")->fetch_assoc()['total'] ?? 0;
$stmt3 = $conn->prepare("SELECT COUNT(*) AS completed FROM quiz_attempt_summary WHERE users_id = ? AND status='completed'");
$stmt3->bind_param("i", $user_id);
$stmt3->execute();
$completedModules = $stmt3->get_result()->fetch_assoc()['completed'] ?? 0;
$progressPercent = $totalModules > 0 ? round(($completedModules / $totalModules) * 100) : 0;
$certificatesEarned = ($progressPercent >= 100) ? 1 : 0;

// --- Scanner Stats ---
$totalScans = 0; $phishDetected = 0; $genuineDetected = 0;
$stmt4 = $conn->prepare("SELECT result, COUNT(*) AS cnt FROM scanner_logs WHERE users_id = ? GROUP BY result");
$stmt4->bind_param("i", $user_id);
$stmt4->execute();
$res4 = $stmt4->get_result();
while ($row = $res4->fetch_assoc()) {
  $totalScans += $row['cnt'];
  $r = strtolower($row['result']);
  if ($r === "phishing") $phishDetected += $row['cnt'];
  elseif ($r === "genuine") $genuineDetected += $row['cnt'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PhishBait - Student Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <style>
    body {
      background: linear-gradient(135deg, #0077b6, #00b4d8);
      min-height: 100vh;
      animation: fadeInBody 1s ease-in;
    }
    @keyframes fadeInBody { from {opacity: 0;} to {opacity: 1;} }

    .card {
      border-radius: 1rem;
      box-shadow: 0 6px 15px rgba(0,0,0,0.2);
      animation: slideUp 0.8s ease-out;
      background: #fff;
      transition: transform 0.3s, box-shadow 0.3s;
    }
    .card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.25); }
    @keyframes slideUp { from {transform: translateY(50px); opacity:0;} to {transform: translateY(0); opacity:1;} }

    .progress { height: 20px; border-radius: 10px; overflow: hidden; }
    .progress-bar { transition: width 1s ease; }

    .feedback-good { background-color: rgba(46,204,113,0.15); color: #2ecc71; border: 1px solid rgba(46,204,113,0.4); }
    .feedback-medium { background-color: rgba(241,196,15,0.15); color: #f1c40f; border: 1px solid rgba(241,196,15,0.4); }
    .feedback-bad { background-color: rgba(231,76,60,0.15); color: #e74c3c; border: 1px solid rgba(231,76,60,0.4); }

    .action-buttons {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      justify-content: center;
    }

    .btn {
      font-weight: 600;
      border-radius: 0.5rem;
      transition: transform 0.2s, box-shadow 0.3s;
    }
    .btn:hover {
      transform: scale(1.05);
      box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    }

    .btn-primary {
      background-color: #0077b6;
      border: none;
    }
    .btn-primary:hover {
      background-color: #00b4d8;
    }

    .btn-outline-light {
      color: #fff;
      border-color: #fff;
    }
    .btn-outline-light:hover {
      background-color: #fff;
      color: #0077b6;
    }

    .btn-outline-phish {
      color: #0077b6;
      border: 2px solid #00b4d8;
      background: transparent;
    }
    .btn-outline-phish:hover {
      background-color: #00b4d8;
      color: #fff;
    }
  </style>
</head>
<body>

<?php include 'navbar_student.php'; ?>

<div class="container my-4">
  <h2 class="text-white"><i class="bi bi-speedometer2 me-2"></i>Welcome, <?= htmlspecialchars($studentName); ?>!</h2>
  <p class="text-light"><i class="bi bi-lightbulb me-1"></i> Here’s a summary of your phishing awareness progress.</p>

  <!-- Top Stats -->
  <div class="row text-center mb-4">
    <div class="col-md-3">
      <div class="card p-3">
        <h4 class="text-primary mb-0"><i class="bi bi-bullseye me-1"></i><?= $awarenessScore ?>%</h4>
        <p class="text-muted mb-0">Awareness</p>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card p-3">
        <h4 class="text-success mb-0"><i class="bi bi-journal-check me-1"></i><?= $completedModules ?>/<?= $totalModules ?></h4>
        <p class="text-muted mb-0">Modules</p>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card p-3">
        <h4 class="text-success mb-0"><i class="bi bi-bug-fill me-1"></i><?= $phishingCaught ?></h4>
        <p class="text-muted mb-0">Phishing Caught</p>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card p-3">
        <h4 class="text-info mb-0"><i class="bi bi-bar-chart-fill me-1"></i><?= $totalScans ?></h4>
        <p class="text-muted mb-0">Total Scans</p>
      </div>
    </div>
  </div>

  <!-- Awareness Charts -->
  <div class="row g-4 mb-4">
    <div class="col-md-4">
      <div class="card text-center p-3 h-100">
        <h6><i class="bi bi-graph-up-arrow me-1"></i>Awareness Score</h6>
        <h2 class="text-primary"><?= $awarenessScore; ?>%</h2>
        <canvas id="awarenessChart" height="130"></canvas>
      </div>
    </div>

    <div class="col-md-8">
      <div class="card p-3 h-100">
        <h6><i class="bi bi-bar-chart-line-fill me-1"></i>Awareness Trend</h6>
        <canvas id="awarenessTrend" height="120"></canvas>

        <?php
          $stats = $conn->query("
            SELECT ROUND(AVG(percentage)) AS avg7, MAX(percentage) AS best, MIN(percentage) AS worst
            FROM quiz_attempt_summary
            WHERE users_id = $user_id AND status='completed'
              AND attempt_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
          ")->fetch_assoc();
          $avg7 = $stats['avg7'] ?? 0; $best = $stats['best'] ?? 0; $worst = $stats['worst'] ?? 0;
          $improve = ($best > $worst && $worst > 0) ? round((($best - $worst) / $worst) * 100) : 0;
          $feedbackClass = $awarenessScore >= 80 ? 'feedback-good' : ($awarenessScore >= 50 ? 'feedback-medium' : 'feedback-bad');
        ?>

        <div class="d-flex justify-content-around text-muted small mt-3">
          <span><i class="bi bi-activity me-1"></i>7-Day Avg: <b><?= $avg7 ?>%</b></span>
          <span><i class="bi bi-trophy-fill me-1"></i>Best: <b><?= $best ?>%</b></span>
          <span><i class="bi bi-rocket-takeoff-fill me-1"></i>Improvement: <b><?= $improve ?>%</b></span>
        </div>

        <div class="mt-3 p-3 rounded text-center <?= $feedbackClass ?>">
          <?php if ($awarenessScore >= 80): ?>
            <h6 class="mb-1"><i class="bi bi-emoji-smile-fill me-1"></i>Great job!</h6>
            <p class="small mb-0">Your awareness level is strong. Keep it up!</p>
          <?php elseif ($awarenessScore >= 50): ?>
            <h6 class="mb-1"><i class="bi bi-emoji-neutral-fill me-1"></i>Getting better</h6>
            <p class="small mb-0">You're improving — revisit previous modules to strengthen weak spots.</p>
          <?php else: ?>
            <h6 class="mb-1"><i class="bi bi-emoji-frown-fill me-1"></i>Needs Attention</h6>
            <p class="small mb-0">Consider redoing your training to improve awareness.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Training Progress -->
  <div class="card p-4 mb-4">
    <h5><i class="bi bi-mortarboard-fill me-1"></i>Training Progress</h5>
    <p>You have completed <b><?= $completedModules; ?> out of <?= $totalModules; ?></b> lessons.</p>
    <div class="progress mb-2">
      <div class="progress-bar bg-success" style="width: <?= $progressPercent; ?>%"><?= $progressPercent; ?>%</div>
    </div>
    <?php if ($certificatesEarned): ?>
      <div class="alert alert-success mt-3"><i class="bi bi-award-fill me-1"></i>Certificate earned! Download it from <a href="reports.php" class="alert-link">Reports</a>.</div>
    <?php else: ?>
      <p class="text-muted"><i class="bi bi-hourglass-split me-1"></i>Complete all lessons to earn your certificate.</p>
    <?php endif; ?>

    <div class="action-buttons mt-3">
      <a href="training.php" class="btn btn-outline-phish"><i class="bi bi-book-half me-1"></i> Continue Training</a>
    </div>
  </div>

  <!-- Scanner Summary -->
  <div class="card p-4 mb-4">
    <h5><i class="bi bi-shield-lock-fill me-1"></i>Scanner Summary</h5>
    <p><b><i class="bi bi-activity me-1"></i>Total Scans:</b> <?= $totalScans; ?></p>
    <p class="text-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i>Phishing Detected: <?= $phishDetected; ?></p>
    <p class="text-success"><i class="bi bi-check-circle-fill me-1"></i>Genuine Detected: <?= $genuineDetected; ?></p>
    <div class="action-buttons mt-3">
      <a href="scanner.php" class="btn btn-outline-phish"><i class="bi bi-shield-check me-1"></i> Open Scanner</a>
    </div>
  </div>

  <!-- Quick Links -->
  <div class="row g-4">
    <div class="col-md-4">
      <a href="inbox.php" class="text-decoration-none">
        <div class="card text-center p-4">
          <h4><i class="bi bi-envelope-paper-fill"></i></h4>
          <h6>Simulation Inbox</h6>
          <p class="text-muted">Practice identifying phishing emails</p>
        </div>
      </a>
    </div>
    <div class="col-md-4">
      <a href="scanner.php" class="text-decoration-none">
        <div class="card text-center p-4">
          <h4><i class="bi bi-shield-check"></i></h4>
          <h6>Fraud Scanner</h6>
          <p class="text-muted">Scan suspicious emails for phishing</p>
        </div>
      </a>
    </div>
    <div class="col-md-4">
      <a href="reports.php" class="text-decoration-none">
        <div class="card text-center p-4">
          <h4><i class="bi bi-graph-up"></i></h4>
          <h6>Reports</h6>
          <p class="text-muted">Check your performance & progress</p>
        </div>
      </a>
    </div>
  </div>
</div>

<!-- Charts -->
<script>
const ctx = document.getElementById('awarenessChart');
new Chart(ctx, {
  type: 'doughnut',
  data: { labels: ['Correct', 'Mistakes'], datasets: [{ data: [<?= $awarenessScore ?>, <?= 100 - $awarenessScore ?>], backgroundColor: ['#00b4d8','#ff6b6b'], borderWidth: 0 }] },
  options: { plugins: { legend: { position: 'bottom' } } }
});

const ctxTrend = document.getElementById('awarenessTrend');
const g = ctxTrend.getContext('2d').createLinearGradient(0,0,ctxTrend.width,0);
g.addColorStop(0,'#ff4d4d'); g.addColorStop(0.5,'#ffcc00'); g.addColorStop(1,'#00c853');

new Chart(ctxTrend, {
  type: 'line',
  data: {
    labels: [
      <?php
        $trend = $conn->query("SELECT DATE(attempt_date) AS day FROM quiz_attempt_summary WHERE users_id=$user_id AND status='completed' GROUP BY DATE(attempt_date) ORDER BY DATE(attempt_date) DESC LIMIT 7");
        $labels = []; while($t=$trend->fetch_assoc()) $labels[]='"'.date('M j',strtotime($t['day'])).'"';
        echo implode(',',array_reverse($labels));
      ?>
    ],
    datasets: [{
      label: 'Awareness %',
      data: [
        <?php
          $scores=$conn->query("SELECT ROUND(AVG(percentage)) AS avg_score FROM quiz_attempt_summary WHERE users_id=$user_id AND status='completed' GROUP BY DATE(attempt_date) ORDER BY DATE(attempt_date) DESC LIMIT 7");
          $vals=[]; while($r=$scores->fetch_assoc()) $vals[]=$r['avg_score'];
          echo implode(',',array_reverse($vals));
        ?>
      ],
      borderColor: g,
      backgroundColor: 'rgba(0,183,255,0.1)',
      fill: true, tension: 0.35, borderWidth: 3, pointRadius: 4, pointBackgroundColor: '#fff', pointBorderColor: g
    }]
  },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, max: 100 }, x: {} } }
});
</script>

<!-- SweetAlert2 Notifications -->
<?php if(isset($_SESSION['alert_success'])): ?>
<script>
Swal.fire({icon:'success',title:'Success',text:'<?= $_SESSION['alert_success']; ?>',background:'#fff',confirmButtonColor:'#0077b6',timer:2500,timerProgressBar:true});
</script>
<?php unset($_SESSION['alert_success']); endif; ?>

</body>
</html>
