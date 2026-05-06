<?php 
$page = 'dashboard'; 
session_start();
include 'db.php';

// Only allow admins
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
  header("Location: login.php");
  exit();
}

// --- Total Users ---
$sql1 = "SELECT COUNT(*) as total_users FROM users";
$totalUsers = $conn->query($sql1)->fetch_assoc()['total_users'] ?? 0;

// --- Total Scans ---
$sql2 = "SELECT COUNT(*) as total_scans FROM scanner_logs";
$totalScans = $conn->query($sql2)->fetch_assoc()['total_scans'] ?? 0;

// --- Phishing Caught ---
$sql3 = "SELECT COUNT(*) as caught FROM scanner_logs WHERE result = 'Phishing'";
$totalCaught = $conn->query($sql3)->fetch_assoc()['caught'] ?? 0;

// --- Training Completion (average %) ---
$sql4 = "
  SELECT AVG(progress) as avg_progress 
  FROM (
    SELECT u.users_id, 
           (COUNT(DISTINCT qa.question_id) / (SELECT COUNT(*) FROM modules)) * 100 AS progress
    FROM users u
    LEFT JOIN quiz_attempt_details qa ON u.users_id = qa.users_id AND qa.is_correct = 1
    WHERE u.role = 'student'
    GROUP BY u.users_id
  ) as student_progress
";
$avgProgress = round($conn->query($sql4)->fetch_assoc()['avg_progress'] ?? 0);

// --- Awareness by Module ---
$sql5 = "
  SELECT m.title AS module, 
         ROUND(AVG(CASE WHEN d.is_correct = 1 THEN 1 ELSE 0 END) * 100, 1) AS avg_awareness
  FROM quiz_attempt_details d
  JOIN quiz_questions q ON d.question_id = q.quiz_id
  JOIN modules m ON q.modules_id = m.modules_id
  GROUP BY m.title
  ORDER BY avg_awareness DESC
  LIMIT 6
";
$res5 = $conn->query($sql5);
$moduleLabels = [];
$moduleScores = [];
if ($res5 && $res5->num_rows > 0) {
  while ($row = $res5->fetch_assoc()) {
    $moduleLabels[] = $row['module'];
    $moduleScores[] = $row['avg_awareness'];
  }
}

// --- Result breakdown ---
$sql6 = "SELECT result, COUNT(*) as count FROM scanner_logs GROUP BY result";
$res6 = $conn->query($sql6);
$resultLabels = [];
$resultCounts = [];
while ($row = $res6->fetch_assoc()) {
  $resultLabels[] = $row['result'];
  $resultCounts[] = $row['count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PhishBait - Admin Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(135deg, #0077b6, #00b4d8);
      min-height: 100vh;
      animation: fadeInBody 1s ease-in;
    }
    @keyframes fadeInBody {
      from { opacity: 0; }
      to   { opacity: 1; }
    }

    .card {
      border-radius: 1rem;
      box-shadow: 0 6px 15px rgba(0,0,0,0.2);
      animation: slideUp 0.8s ease-out;
      transition: transform 0.3s, box-shadow 0.3s;
      background: #fff;
    }
    .card:hover {
      transform: translateY(-4px);
      box-shadow: 0 12px 20px rgba(0,0,0,0.25);
    }
    @keyframes slideUp {
      from { transform: translateY(40px); opacity: 0; }
      to   { transform: translateY(0); opacity: 1; }
    }

    #moduleBarChart, #resultPieChart {
      animation: fadeInChart 1s ease-in;
    }
    @keyframes fadeInChart {
      from { opacity: 0; transform: scale(0.95); }
      to   { opacity: 1; transform: scale(1); }
    }

    a .card {
      transition: transform 0.3s, box-shadow 0.3s;
    }
    a .card:hover {
      transform: scale(1.03);
      box-shadow: 0 10px 25px rgba(0,0,0,0.3);
    }

    .no-data {
      text-align: center;
      color: #777;
      font-style: italic;
      padding: 50px 0;
    }
  </style>
</head>
<body>

  <?php include 'navbar_admin.php'; ?>

  <div class="container my-4">
    <h2 class="text-white"><i class="bi bi-bar-chart-line-fill me-2"></i>Admin Dashboard</h2>
    <p class="text-light">System-wide phishing awareness overview.</p>

    <!-- Global Stats -->
    <div class="row g-4 mb-4">
      <div class="col-md-3">
        <div class="card text-center p-3">
          <h6><i class="bi bi-people-fill me-2 text-primary"></i>Total Users</h6>
          <h2 class="text-primary"><?= $totalUsers; ?></h2>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-center p-3">
          <h6><i class="bi bi-search me-2 text-success"></i>Total Scans</h6>
          <h2 class="text-success"><?= $totalScans; ?></h2>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-center p-3">
          <h6><i class="bi bi-bug-fill me-2 text-danger"></i>Phishing Caught</h6>
          <h2 class="text-danger"><?= $totalCaught; ?></h2>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card text-center p-3">
          <h6><i class="bi bi-trophy-fill me-2 text-warning"></i>Training Completion</h6>
          <h2 class="text-warning"><?= $avgProgress; ?>%</h2>
        </div>
      </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-4">
      <div class="col-md-6">
        <div class="card p-3">
          <h5><i class="bi bi-lightbulb-fill me-2 text-info"></i>Average Awareness by Module</h5>
          <?php if (!empty($moduleLabels)): ?>
            <canvas id="moduleBarChart" height="120"></canvas>
          <?php else: ?>
            <div class="no-data">No quiz data available yet.</div>
          <?php endif; ?>
        </div>
      </div>
      <div class="col-md-6">
        <div class="card p-3">
          <h5><i class="bi bi-pie-chart-fill me-2 text-secondary"></i>Scanner Logs</h5>
          <?php if (!empty($resultLabels)): ?>
            <canvas id="resultPieChart" height="120"></canvas>
          <?php else: ?>
            <div class="no-data">No scan data available yet.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Quick Links -->
  <div class="container my-4">
    <div class="row g-4">
      <div class="col-md-4">
        <a href="admin_manage_users.php" class="text-decoration-none">
          <div class="card text-center p-3">
            <h6><i class="bi bi-person-gear me-2 text-primary"></i>Manage Users</h6>
            <p class="text-muted small">Add admins, reset student passwords, review accounts</p>
          </div>
        </a>
      </div>
      <div class="col-md-4">
        <a href="admin_reports.php" class="text-decoration-none">
          <div class="card text-center p-3">
            <h6><i class="bi bi-file-earmark-bar-graph-fill me-2 text-success"></i>Reports</h6>
            <p class="text-muted small">View performance analytics and activity logs</p>
          </div>
        </a>
      </div>
      <div class="col-md-4">
        <a href="admin_modules.php" class="text-decoration-none">
          <div class="card text-center p-3">
            <h6><i class="bi bi-journal-richtext me-2 text-warning"></i>Training Modules</h6>
            <p class="text-muted small">Manage lessons, quizzes, and awareness content</p>
          </div>
        </a>
      </div>
    </div>
  </div>

  <!-- Bootstrap + Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script>
    <?php if (!empty($moduleLabels)): ?>
    const ctx1 = document.getElementById('moduleBarChart');
    new Chart(ctx1, {
      type: 'bar',
      data: {
        labels: <?= json_encode($moduleLabels); ?>,
        datasets: [{
          label: 'Average Awareness (%)',
          data: <?= json_encode($moduleScores); ?>,
          backgroundColor: '#0d6efd',
          borderRadius: 6
        }]
      },
      options: {
        responsive: true,
        scales: {
          y: { beginAtZero: true, max: 100, title: { display: true, text: 'Percentage (%)' } },
          x: { title: { display: true, text: 'Modules' } }
        },
        plugins: {
          legend: { display: false },
          tooltip: { callbacks: { label: ctx => `${ctx.parsed.y}% Awareness` } }
        }
      }
    });
    <?php endif; ?>

    <?php if (!empty($resultLabels)): ?>
    const ctx2 = document.getElementById('resultPieChart');
    new Chart(ctx2, {
      type: 'pie',
      data: {
        labels: <?= json_encode($resultLabels); ?>,
        datasets: [{
          data: <?= json_encode($resultCounts); ?>,
          backgroundColor: ['#dc3545', '#198754', '#6c757d']
        }]
      },
      options: { plugins: { legend: { position: 'bottom' } } }
    });
    <?php endif; ?>
  </script>
</body>
</html>
