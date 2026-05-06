<?php 
$page = 'reports'; 
session_start();
include 'db.php';

// ✅ Only allow admins
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
  header("Location: login.php"); 
  exit();
}

/* ======================================================
   1️⃣ Total Users
====================================================== */
$totalUsers = $conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'] ?? 0;

/* ======================================================
   2️⃣ Average Awareness Score (Weighted: Quiz + Simulation Inbox)
====================================================== */
$quizScore = $simScore = 0;

// Quiz awareness
$resQuiz = $conn->query("
  SELECT 
    SUM(is_correct = 1) AS correct, 
    COUNT(*) AS total 
  FROM quiz_attempt_details
");
if ($resQuiz && $row = $resQuiz->fetch_assoc()) {
  $quizScore = ($row['total'] > 0) ? round(($row['correct'] / $row['total']) * 100, 1) : 0;
}

// Simulation Inbox awareness
if ($conn->query("SHOW TABLES LIKE 'simulation_attempts'")->num_rows > 0) {
  $resSim = $conn->query("
    SELECT 
      SUM(is_correct = 1) AS correct, 
      COUNT(*) AS total 
    FROM simulation_attempts
  ");
  if ($resSim && $row2 = $resSim->fetch_assoc()) {
    $simScore = ($row2['total'] > 0) ? round(($row2['correct'] / $row2['total']) * 100, 1) : 0;
  }
}

// Combine awareness
$awarenessScore = round(($quizScore + $simScore) / 2, 1);

/* ======================================================
   3️⃣ Total Phishing Caught & Mistakes (Simulation Inbox)
====================================================== */
$totalPhishing = $totalMistakes = 0;
if ($conn->query("SHOW TABLES LIKE 'simulation_attempts'")->num_rows > 0) {
  $row3 = $conn->query("
    SELECT 
      SUM(is_correct = 1) AS caught, 
      SUM(is_correct = 0) AS mistakes 
    FROM simulation_attempts
  ")->fetch_assoc();
  $totalPhishing = (int)($row3['caught'] ?? 0);
  $totalMistakes = (int)($row3['mistakes'] ?? 0);
}

/* ======================================================
   4️⃣ Awareness Trend (Last 6 Weeks: Combined Quiz + Simulation)
====================================================== */
$trendWeeks = [];
$trendScores = [];

$resTrend = $conn->query("
  SELECT DATE_FORMAT(a.date_label, '%Y-%u') AS week_label, 
         ROUND(AVG(a.avg_score), 1) AS avg_score
  FROM (
    SELECT YEARWEEK(attempts_at, 1) AS week_no, DATE(attempts_at) AS date_label, AVG(is_correct)*100 AS avg_score 
    FROM quiz_attempt_details
    GROUP BY YEARWEEK(attempts_at, 1)
    UNION ALL
    SELECT YEARWEEK(attempted_at, 1) AS week_no, DATE(attempted_at) AS date_label, AVG(is_correct)*100 AS avg_score 
    FROM simulation_attempts
    GROUP BY YEARWEEK(attempted_at, 1)
  ) a
  GROUP BY YEARWEEK(a.date_label, 1)
  ORDER BY YEARWEEK(a.date_label, 1)
");
if ($resTrend && $resTrend->num_rows > 0) {
  while ($r = $resTrend->fetch_assoc()) {
    $trendWeeks[] = 'Week ' . substr($r['week_label'], -2);
    $trendScores[] = (float)$r['avg_score'];
  }
} else {
  $trendWeeks = ['W-5','W-4','W-3','W-2','W-1','This Week'];
  $trendScores = [50, 60, 68, 72, 80, 85];
}

/* ======================================================
   5️⃣ Mistakes by Module (Quiz Data)
====================================================== */
$barLabels = [];
$barData = [];
$res3 = $conn->query("
  SELECT m.title, 
         SUM(CASE WHEN d.is_correct = 0 THEN 1 ELSE 0 END) AS mistakes
  FROM quiz_attempt_details d
  JOIN quiz_questions q ON d.question_id = q.quiz_id
  JOIN modules m ON q.modules_id = m.modules_id
  GROUP BY m.title
  ORDER BY mistakes DESC
");
if ($res3->num_rows > 0) {
  while ($r = $res3->fetch_assoc()) {
    $barLabels[] = $r['title'];
    $barData[] = (int)$r['mistakes'];
  }
} else {
  $barLabels = ['Email Safety','Links Safety','Social Engineering'];
  $barData = [4, 6, 3];
}

/* ======================================================
   6️⃣ Radar Chart - Module Awareness (Quiz)
====================================================== */
$radarLabels = [];
$radarTop = [];
$radarLow = [];
$res4 = $conn->query("
  SELECT m.title,
         ROUND(AVG(CASE WHEN d.is_correct = 1 THEN 1 ELSE 0 END) * 100, 1) AS avg_score
  FROM quiz_attempt_details d
  JOIN quiz_questions q ON d.question_id = q.quiz_id
  JOIN modules m ON q.modules_id = m.modules_id
  GROUP BY m.title
  ORDER BY avg_score DESC
  LIMIT 6
");
if ($res4->num_rows > 0) {
  while ($r = $res4->fetch_assoc()) {
    $radarLabels[] = $r['title'];
    $radarTop[] = $r['avg_score'];
    $radarLow[] = max(0, 100 - $r['avg_score']);
  }
} else {
  $radarLabels = ['Email Safety','Links Safety','Passwords','Attachments'];
  $radarTop = [90, 78, 85, 73];
  $radarLow = [10, 22, 15, 27];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PhishBait - Admin Reports</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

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
      animation: slideUp 0.8s ease-out;
      transition: transform 0.3s, box-shadow 0.3s;
      background: #fff;
      overflow: hidden;
    }
    .card:hover { transform: translateY(-4px); box-shadow: 0 12px 20px rgba(0,0,0,0.25); }

    .btn { transition: transform 0.2s, box-shadow 0.3s; }
    .btn:hover { transform: scale(1.05); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }

    .action-buttons {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      justify-content: center;
    }
    .action-buttons .btn {
      flex: 1 1 auto;
      min-width: 180px;
    }
  </style>
</head>
<body>

  <?php include 'navbar_admin.php'; ?>

  <div class="container my-4 text-white">
    <h2><i class="bi bi-graph-up-arrow me-2"></i>System-Wide Reports</h2>
    <p class="text-light">Analytics and awareness insights across all students.</p>

    <!-- Summary Cards -->
    <div class="row g-4 mb-4">
      <div class="col-md-3">
        <div class="card text-center p-3">
          <h6><i class="bi bi-people-fill text-primary me-1"></i>Total Users</h6>
          <h2 class="text-primary"><?= $totalUsers; ?></h2>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-center p-3">
          <h6><i class="bi bi-lightbulb-fill text-success me-1"></i>Average Awareness</h6>
          <h2 class="text-success"><?= $awarenessScore; ?>%</h2>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-center p-3">
          <h6><i class="bi bi-shield-fill-check text-info me-1"></i>Total Phishing Caught</h6>
          <h2 class="text-info"><?= $totalPhishing; ?></h2>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-center p-3">
          <h6><i class="bi bi-exclamation-triangle-fill text-danger me-1"></i>Total Mistakes</h6>
          <h2 class="text-danger"><?= $totalMistakes; ?></h2>
        </div>
      </div>
    </div>

    <!-- Charts Row 1 -->
    <div class="row g-4 mb-4">
      <div class="col-md-6">
        <div class="card p-3">
          <h5><i class="bi bi-activity me-2 text-primary"></i>Awareness Trend (Last 6 Weeks)</h5>
          <canvas id="lineChart" height="120"></canvas>
        </div>
      </div>
      <div class="col-md-6">
        <div class="card p-3">
          <h5><i class="bi bi-bar-chart-line-fill me-2 text-danger"></i>Mistakes by Module</h5>
          <canvas id="barChart" height="120"></canvas>
        </div>
      </div>
    </div>

    <!-- Charts Row 2 -->
    <div class="row g-4 mb-4">
      <div class="col-md-12">
        <div class="card p-3">
          <h5><i class="bi bi-trophy-fill me-2 text-warning"></i>Top vs Low Performing Modules</h5>
          <canvas id="radarChart" height="120"></canvas>
        </div>
      </div>
    </div>

    <!-- ✅ Export Buttons -->
    <div class="card p-3 text-center mt-4">
      <h5><i class="bi bi-box-arrow-up-right me-2"></i>Export Reports</h5>
      <div class="action-buttons mt-2 justify-content-center">
        <form action="admin_export_pdf.php" method="post">
          <button type="submit" class="btn btn-outline-danger">
            <i class="bi bi-file-earmark-pdf-fill me-1"></i>Export All Reports (PDF)
          </button>
        </form>
        <form action="admin_export_excel.php" method="post">
          <button type="submit" class="btn btn-outline-success">
            <i class="bi bi-file-earmark-excel-fill me-1"></i>Export All Reports (Excel)
          </button>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script>
    const trendWeeks = <?= json_encode($trendWeeks); ?>;
    const trendScores = <?= json_encode($trendScores); ?>;
    const barLabels = <?= json_encode($barLabels); ?>;
    const barData = <?= json_encode($barData); ?>;
    const radarLabels = <?= json_encode($radarLabels); ?>;
    const radarTop = <?= json_encode($radarTop); ?>;
    const radarLow = <?= json_encode($radarLow); ?>;

    new Chart(document.getElementById('lineChart'), {
      type: 'line',
      data: { labels: trendWeeks, datasets: [{ label: 'Avg Awareness (%)', data: trendScores, borderColor: '#0d6efd', backgroundColor: 'rgba(13,110,253,0.2)', fill: true, tension: 0.3 }] },
      options: { scales: { y: { beginAtZero: true, max: 100 } } }
    });

    new Chart(document.getElementById('barChart'), {
      type: 'bar',
      data: { labels: barLabels, datasets: [{ label: 'Mistakes', data: barData, backgroundColor: '#dc3545', borderRadius: 5 }] },
      options: { scales: { y: { beginAtZero: true } } }
    });

    new Chart(document.getElementById('radarChart'), {
      type: 'radar',
      data: { labels: radarLabels, datasets: [
        { label: 'Top Awareness (%)', data: radarTop, borderColor: '#198754', backgroundColor: 'rgba(25,135,84,0.2)' },
        { label: 'Low Awareness (%)', data: radarLow, borderColor: '#dc3545', backgroundColor: 'rgba(220,53,69,0.2)' }
      ]},
      options: { scales: { r: { beginAtZero: true, max: 100 } } }
    });
  </script>
</body>
</html>
