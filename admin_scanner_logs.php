<?php 
$page = 'scanner_logs'; 
session_start();
include 'db.php';

// ✅ Only allow admins
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
  header("Location: login.php"); 
  exit();
}

// --- Capture filters ---
$search   = $_GET['search']   ?? '';
$result   = $_GET['result']   ?? '';
$student  = $_GET['student']  ?? '';

// --- Build SQL dynamically ---
$sql = "SELECT l.scanner_id, u.name as student, l.subject, l.sender, l.result, l.confidence, l.scanned_at
        FROM scanner_logs l
        JOIN users u ON l.users_id = u.users_id
        WHERE 1=1";
$params = [];
$types  = "";

// 🔎 Search (subject/sender)
if (!empty($search)) {
  $sql .= " AND (l.subject LIKE ? OR l.sender LIKE ?)";
  $params[] = "%$search%";
  $params[] = "%$search%";
  $types .= "ss";
}

// 🔹 Filter by result
if (!empty($result)) {
  $sql .= " AND l.result = ?";
  $params[] = $result;
  $types .= "s";
}

// 👩‍🎓 Filter by student
if (!empty($student)) {
  $sql .= " AND u.name = ?";
  $params[] = $student;
  $types .= "s";
}

$sql .= " ORDER BY l.scanned_at DESC";
$stmt = $conn->prepare($sql);
if (!empty($params)) {
  $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$logs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// --- Summary for charts ---
$totalPhishing = $conn->query("SELECT COUNT(*) as c FROM scanner_logs WHERE result='phishing'")->fetch_assoc()['c'] ?? 0;
$totalSafe     = $conn->query("SELECT COUNT(*) as c FROM scanner_logs WHERE result='safe'")->fetch_assoc()['c'] ?? 0;

$studentUsage = [];
$res = $conn->query("SELECT u.name, COUNT(*) AS scans 
                     FROM scanner_logs s 
                     JOIN users u ON s.users_id=u.users_id 
                     GROUP BY u.name");
while($row = $res->fetch_assoc()) {
  $studentUsage[$row['name']] = $row['scans'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PhishBait - Fraud Detector Logs</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
      background: #fff;
      transition: transform 0.3s, box-shadow 0.3s;
    }
    .card:hover { transform: translateY(-4px); box-shadow: 0 12px 20px rgba(0,0,0,0.25); }

    @keyframes slideUp { from { transform: translateY(40px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

    .btn { transition: transform 0.2s, box-shadow 0.3s; }
    .btn:hover { transform: scale(1.05); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }

    .table tbody tr { transition: background 0.3s; }
    .table tbody tr:hover { background: #f1faff; }

    .action-buttons {
      display: flex; flex-wrap: wrap; gap: 10px; justify-content: center;
    }
    .action-buttons .btn { flex: 1 1 auto; min-width: 140px; }

    .filter-card .form-control, 
    .filter-card .form-select { border-radius: 0.5rem; }

    /* ✅ Force single-line table headers */
    .table-container { overflow-x: auto; }
    .table thead th {
      white-space: nowrap;
      vertical-align: middle;
      text-align: center;
      padding: 10px 12px;
    }
  </style>
</head>
<body>

  <?php include 'navbar_admin.php'; ?>

  <div class="container my-4 text-white">
    <h2><i class="bi bi-shield-check me-2"></i>Fraud Scanner Logs</h2>
    <p class="text-light">All scanned emails by students are recorded here for monitoring and analysis.</p>

    <!-- Analytics -->
    <div class="row g-4 mb-4">
      <div class="col-md-6">
        <div class="card p-3">
          <h5 class="text-center"><i class="bi bi-pie-chart-fill me-2 text-danger"></i>Phishing vs Safe</h5>
          <canvas id="resultChart" height="150"></canvas>
        </div>
      </div>
      <div class="col-md-6">
        <div class="card p-3">
          <h5 class="text-center"><i class="bi bi-bar-chart-fill me-2 text-primary"></i>Top Students by Scans</h5>
          <canvas id="studentChart" height="150"></canvas>
        </div>
      </div>
    </div>

    <!-- Filters -->
    <div class="card p-3 mb-3 filter-card">
      <form class="row g-3 align-items-end" method="GET" action="">
        <div class="col-md-4">
          <label class="form-label text-dark fw-semibold"><i class="bi bi-search me-1"></i>Search</label>
          <input type="text" class="form-control" name="search" value="<?= htmlspecialchars($search); ?>" placeholder="Search by subject or sender">
        </div>
        <div class="col-md-3">
          <label class="form-label text-dark fw-semibold"><i class="bi bi-funnel-fill me-1"></i>Result</label>
          <select class="form-select" name="result">
            <option value="">All Results</option>
            <option value="phishing" <?= $result=="phishing"?'selected':''; ?>>Phishing</option>
            <option value="safe" <?= $result=="safe"?'selected':''; ?>>Safe</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label text-dark fw-semibold"><i class="bi bi-person-fill me-1"></i>Student</label>
          <select class="form-select" name="student">
            <option value="">All Students</option>
            <?php foreach(array_keys($studentUsage) as $stu): ?>
              <option value="<?= htmlspecialchars($stu); ?>" <?= $student==$stu?'selected':''; ?>><?= htmlspecialchars($stu); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
          <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-funnel me-1"></i>Filter
          </button>
          <a href="admin_scanner_logs.php" class="btn btn-outline-secondary w-100">
            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
          </a>
        </div>
      </form>
    </div>

    <!-- Logs Table -->
    <div class="card p-3 mb-4 table-container">
      <table class="table table-striped align-middle text-center">
        <thead class="table-dark">
          <tr>
            <th>No.</th>
            <th><i class="bi bi-person-circle me-1"></i>Student</th>
            <th><i class="bi bi-envelope-open me-1"></i>Subject</th>
            <th><i class="bi bi-send-fill me-1"></i>Sender</th>
            <th><i class="bi bi-flag-fill me-1"></i>Result</th>
            <th><i class="bi bi-activity me-1"></i>Confidence</th>
            <th><i class="bi bi-calendar-event me-1"></i>Scanned At</th>
          </tr>
        </thead>
        <tbody>
        <?php if(!empty($logs)): $count=1; foreach($logs as $log): ?>
          <tr>
            <td><?= $count++; ?></td>
            <td><?= htmlspecialchars($log['student']); ?></td>
            <td>
              <span data-bs-toggle="tooltip" title="<?= htmlspecialchars($log['subject']); ?>">
                <?= htmlspecialchars(substr($log['subject'], 0, 60)); ?><?= strlen($log['subject']) > 60 ? '...' : '' ?>
              </span>
            </td>
            <td>
              <span data-bs-toggle="tooltip" title="<?= htmlspecialchars($log['sender']); ?>">
                <?= htmlspecialchars(substr($log['sender'], 0, 40)); ?><?= strlen($log['sender']) > 40 ? '...' : '' ?>
              </span>
            </td>
            <td>
              <?php if($log['result'] == 'phishing'): ?>
                <span class="badge bg-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i>Phishing</span>
              <?php else: ?>
                <span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i>Safe</span>
              <?php endif; ?>
            </td>
            <td><i class="bi bi-graph-up-arrow me-1 text-info"></i><?= $log['confidence']; ?>%</td>
            <td><i class="bi bi-clock-history me-1 text-secondary"></i><?= $log['scanned_at']; ?></td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="7" class="text-center text-muted"><i class="bi bi-journal-x me-1"></i>No logs found</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Export Buttons -->
    <div class="card p-3 text-center">
      <h5><i class="bi bi-box-arrow-up-right me-2"></i>Export Scanner Logs</h5>
      <div class="action-buttons mt-2">
        <form action="scanner_pdf.php" method="post">
          <button type="submit" class="btn btn-outline-danger">
            <i class="bi bi-file-earmark-pdf-fill me-1"></i>Export PDF
          </button>
        </form>
        <form action="scanner_excel.php" method="post">
          <button type="submit" class="btn btn-outline-success">
            <i class="bi bi-file-earmark-excel-fill me-1"></i>Export Excel
          </button>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script>
    // 🧠 Tooltips
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));

    // Chart.js
    new Chart(document.getElementById('resultChart'), {
      type: 'doughnut',
      data: { labels: ['Phishing', 'Safe'], datasets: [{ data: [<?= $totalPhishing; ?>, <?= $totalSafe; ?>], backgroundColor: ['#dc3545','#198754'] }] },
      options: { plugins: { legend: { position: 'bottom' } } }
    });

    new Chart(document.getElementById('studentChart'), {
      type: 'bar',
      data: { labels: <?= json_encode(array_keys($studentUsage)); ?>, datasets: [{ label: 'Scans', data: <?= json_encode(array_values($studentUsage)); ?>, backgroundColor: '#0d6efd' }] },
      options: { scales: { y: { beginAtZero: true } }, plugins: { legend: { display: false } } }
    });
  </script>
</body>
</html>
