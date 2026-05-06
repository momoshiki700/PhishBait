<?php 
$page = 'reports';
session_start();
include 'db.php';
require_once __DIR__ . '/fpdf186/fpdf.php';
require_once __DIR__ . '/vendor/autoload.php';

// ✅ Ensure only students
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'student') {
  header("Location: login.php");
  exit();
}

$student_id = (int)($_SESSION['user_id'] ?? 0);

/* --------------------------- 1️⃣ Quiz Performance ---------------------------- */
$sql = "SELECT COUNT(*) AS total_attempts,
               SUM(is_correct) AS correct_attempts,
               SUM(CASE WHEN is_correct = 0 THEN 1 ELSE 0 END) AS mistakes
        FROM quiz_attempt_details
        WHERE users_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc() ?: [];

$total_attempts   = (int)($stats['total_attempts'] ?? 0);
$correct_attempts = (int)($stats['correct_attempts'] ?? 0);
$mistakes         = (int)($stats['mistakes'] ?? 0);
$quiz_score       = $total_attempts > 0 ? (int) round(($correct_attempts / $total_attempts) * 100) : 0;

/* --------------------------- 2️⃣ Training Progress by Module ---------------------------- */
$sql2 = "SELECT m.modules_id, m.title AS module_title,
                COUNT(d.attempt_details_id) AS total_questions,
                COALESCE(SUM(d.is_correct),0) AS correct_answers,
                CASE WHEN COUNT(d.attempt_details_id)=0 THEN 0
                     ELSE ROUND((SUM(d.is_correct)/COUNT(d.attempt_details_id))*100,0)
                END AS score
         FROM modules m
         LEFT JOIN quiz_questions q ON m.modules_id = q.modules_id
         LEFT JOIN quiz_attempt_details d ON q.quiz_id = d.question_id AND d.users_id = ?
         GROUP BY m.modules_id, m.title
         ORDER BY m.title ASC";
$stmt2 = $conn->prepare($sql2);
$stmt2->bind_param("i", $student_id);
$stmt2->execute();
$modules_progress = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC) ?: [];

$training_score = 0;
if ($modules_progress) {
  $sum = array_sum(array_column($modules_progress, 'score'));
  $training_score = round($sum / count($modules_progress));
}

/* --------------------------- 3️⃣ Simulation Inbox Activity ---------------------------- */
$sql3 = "SELECT simulation_id, email_id, choice, is_correct, attempted_at, marks
         FROM simulation_attempts
         WHERE users_id = ?
         ORDER BY attempted_at DESC
         LIMIT 10";
$stmt3 = $conn->prepare($sql3);
$stmt3->bind_param("i", $student_id);
$stmt3->execute();
$simulation_logs = $stmt3->get_result()->fetch_all(MYSQLI_ASSOC) ?: [];

$stmtCount = $conn->prepare("SELECT COUNT(*) AS c FROM simulation_attempts WHERE users_id = ?");
$stmtCount->bind_param("i", $student_id);
$stmtCount->execute();
$total_scans = (int)($stmtCount->get_result()->fetch_assoc()['c'] ?? 0);

/* ✅ Compute Simulation Score */
$sqlSim = "SELECT COUNT(*) AS total_actions, SUM(CASE WHEN is_correct=1 THEN 1 ELSE 0 END) AS correct_actions
           FROM simulation_attempts WHERE users_id = ?";
$stmtSim = $conn->prepare($sqlSim);
$stmtSim->bind_param("i", $student_id);
$stmtSim->execute();
$sim = $stmtSim->get_result()->fetch_assoc();

$total_actions = (int)($sim['total_actions'] ?? 0);
$correct_actions = (int)($sim['correct_actions'] ?? 0);
$simulation_score = $total_actions > 0 ? round(($correct_actions / $total_actions) * 100) : 0;

/* --------------------------- 4️⃣ Awareness Summary ---------------------------- */
$overall_score = (int) round(($quiz_score + $simulation_score) / 2);

/* --------------------------- 5️⃣ Detailed Quiz Attempts ---------------------------- */
$sql4 = "SELECT d.attempts_at, q.question_text, o.option_text, d.is_correct
         FROM quiz_attempt_details d
         JOIN quiz_questions q ON d.question_id = q.quiz_id
         LEFT JOIN quiz_options o ON d.options_id = o.options_id
         WHERE d.users_id = ?
         ORDER BY d.attempts_at DESC
         LIMIT 20";
$stmt4 = $conn->prepare($sql4);
$stmt4->bind_param("i", $student_id);
$stmt4->execute();
$attempts_history = $stmt4->get_result()->fetch_all(MYSQLI_ASSOC) ?: [];

/* --------------------------- 6️⃣ Awareness Trend ---------------------------- */
$sqlTrend = "SELECT YEARWEEK(attempts_at,1) AS week_id,
                    ROUND(AVG(is_correct)*100,0) AS quiz_score,
                    MIN(attempts_at) AS first_date_in_week
             FROM quiz_attempt_details
             WHERE users_id = ?
             GROUP BY YEARWEEK(attempts_at,1)
             ORDER BY week_id ASC";
$stmtTrend = $conn->prepare($sqlTrend);
$stmtTrend->bind_param("i", $student_id);
$stmtTrend->execute();
$quizTrend = $stmtTrend->get_result()->fetch_all(MYSQLI_ASSOC) ?: [];

$weekMap = [];
foreach ($quizTrend as $row) $weekMap[(int)$row['week_id']] = (int)$row['quiz_score'];

$trendLabels = []; $trendScores = [];
if ($weekMap) {
  $weekIds = array_keys($weekMap);
  sort($weekIds);
  $start = $weekIds[0];
  $end   = end($weekIds);
  $toDate = fn($wid) => (new DateTime())->setISODate(intdiv($wid,100), $wid%100);
  $cur = $toDate($start);
  $endDt = $toDate($end);
  while ($cur <= $endDt) {
    $wid = $cur->format('o')*100 + $cur->format('W');
    $trendLabels[] = $cur->format('M d');
    $trendScores[] = $weekMap[$wid] ?? 0;
    $cur->modify('+7 day');
  }
}

$js_moduleLabels = json_encode(array_column($modules_progress, 'module_title'));
$js_moduleScores = json_encode(array_column($modules_progress, 'score'));
$js_trendLabels  = json_encode($trendLabels);
$js_trendScores  = json_encode($trendScores);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>PhishBait - Reports</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    body {background: linear-gradient(135deg,#0077b6,#00b4d8);min-height:100vh;animation:fadeIn 1s ease-in;}
    @keyframes fadeIn{from{opacity:0;}to{opacity:1;}}
    .card{border-radius:1rem;box-shadow:0 6px 15px rgba(0,0,0,.2);background:#fff;}
    .card:hover{transform:translateY(-5px);transition:.3s;}
    .table-container{max-height:300px;overflow-y:auto;}
    .btn i{margin-right:6px;}
  </style>
</head>
<body>
<?php include 'navbar_student.php'; ?>

<div class="container my-4">
  <h2 class="text-white"><i class="bi bi-graph-up-arrow me-2"></i>Reports & Analytics</h2>
  <p class="text-light"><i class="bi bi-info-circle-fill me-1"></i> Detailed performance and awareness tracking.</p>

  <!-- ✅ Summary Cards -->
  <div class="row g-4 mb-4">
    <div class="col-md-3"><div class="card text-center p-3"><h6><i class="bi bi-shield-check me-1"></i>Overall Awareness</h6><h2 class="text-primary"><?= $overall_score ?>%</h2></div></div>
    <div class="col-md-3"><div class="card text-center p-3"><h6><i class="bi bi-journal-check me-1"></i>Quiz Score</h6><h2 class="text-success"><?= $quiz_score ?>%</h2></div></div>
    <div class="col-md-3"><div class="card text-center p-3"><h6><i class="bi bi-envelope-paper-fill me-1"></i>Simulation Inbox Score</h6><h2 class="text-info"><?= $simulation_score ?>%</h2></div></div>
    <div class="col-md-3"><div class="card text-center p-3"><h6><i class="bi bi-mailbox me-1"></i>Total Inbox Activity</h6><h2 class="text-warning"><?= $total_scans ?></h2></div></div>
  </div>

  <div class="card p-3 mb-4">
    <h5><i class="bi bi-bar-chart-fill me-2"></i>Training Progress by Module</h5>
    <canvas id="barChart" height="120"></canvas>
  </div>

  <div class="card p-3 mb-4">
    <h5><i class="bi bi-activity me-2"></i>Awareness Trend Over Time</h5>
    <canvas id="trendChart" height="120"></canvas>
  </div>

  <!-- 🧩 Recent Quiz Attempts -->
  <div class="card p-3 mb-4">
    <h5><i class="bi bi-clipboard-check-fill me-2"></i>Recent Quiz Attempts</h5>
    <div class="table-container">
      <table class="table table-striped align-middle">
        <thead class="table-dark">
          <tr>
            <th><i class="bi bi-calendar-event me-1"></i>Date</th>
            <th><i class="bi bi-question-circle me-1"></i>Question</th>
            <th><i class="bi bi-list-task me-1"></i>Option</th>
            <th><i class="bi bi-check2-circle me-1"></i>Result</th>
          </tr>
        </thead>
        <tbody>
        <?php if($attempts_history): foreach($attempts_history as $a): ?>
          <tr>
            <td><?= htmlspecialchars($a['attempts_at']) ?></td>
            <td><?= htmlspecialchars($a['question_text']) ?></td>
            <td><?= htmlspecialchars($a['option_text']) ?></td>
            <td><?= $a['is_correct'] 
              ? "<span class='badge bg-success'><i class=\"bi bi-check-circle-fill me-1\"></i>Correct</span>" 
              : "<span class='badge bg-danger'><i class=\"bi bi-x-circle-fill me-1\"></i>Wrong</span>" ?></td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="4" class="text-center text-muted"><i class="bi bi-inbox me-1"></i>No quiz attempts yet.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- 📨 Recent Simulation Inbox Activity -->
  <div class="card p-3 mb-4">
    <h5><i class="bi bi-envelope-open-fill me-2"></i>Recent Simulation Inbox Activity</h5>
    <div class="table-container">
      <table class="table table-striped align-middle">
        <thead class="table-dark">
          <tr>
            <th><i class="bi bi-calendar-date me-1"></i>Date</th>
            <th></i>Email ID</th>
            <th><i class="bi bi-hand-index-thumb me-1"></i>Choice</th>
            <th><i class="bi bi-check2-circle me-1"></i>Result</th>
            <th><i class="bi bi-star-fill me-1"></i>Marks</th>
            <th><i class="bi bi-eye-fill me-1"></i>Attachment</th>
          </tr>
        </thead>
        <tbody>
        <?php if($simulation_logs): foreach($simulation_logs as $log): ?>
          <tr>
            <td><?= htmlspecialchars($log['attempted_at']) ?></td>
            <td><?= htmlspecialchars($log['email_id']) ?></td>
            <td><?= ucfirst(htmlspecialchars($log['choice'])) ?></td>
            <td><?= $log['is_correct'] 
              ? "<span class='badge bg-success'><i class=\"bi bi-check-circle-fill me-1\"></i>Correct</span>" 
              : "<span class='badge bg-danger'><i class=\"bi bi-x-circle-fill me-1\"></i>Wrong</span>" ?></td>
            <td><?= htmlspecialchars($log['marks']) ?></td>
            <td><a href="view_email.php?id=<?= $log['email_id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i> View</a></td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="6" class="text-center text-muted"><i class="bi bi-inbox me-1"></i>No simulation activity yet.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- 📤 Export Section -->
  <div class="card p-3 text-center mt-4">
    <h5><i class="bi bi-box-arrow-up me-2"></i>Export Student Reports</h5>
    <div class="d-flex flex-wrap justify-content-center gap-2 mt-2">
      <button id="exportPDF" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf-fill"></i>Export All Reports (PDF)</button>
      <form action="export_excel.php" method="post">
        <button type="submit" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel-fill"></i>Export All Reports (Excel)</button>
      </form>
    </div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script>
const barCtx=document.getElementById('barChart');
const trendCtx=document.getElementById('trendChart');
const barChart=new Chart(barCtx,{type:'bar',data:{labels:<?= $js_moduleLabels ?>,datasets:[{label:'Module Score %',data:<?= $js_moduleScores ?>,borderWidth:1,backgroundColor:'#00b4d8'}]},options:{scales:{y:{beginAtZero:true,max:100}}}});
const trendChart=new Chart(trendCtx,{type:'line',data:{labels:<?= $js_trendLabels ?>,datasets:[{label:'Awareness %',data:<?= $js_trendScores ?>,borderWidth:2,borderColor:'#0077b6',fill:false,tension:.3}]},options:{scales:{y:{beginAtZero:true,max:100}}}});

// ✅ Export PDF button (send chart data to export_pdfs.php)
document.getElementById('exportPDF').addEventListener('click',async()=>{
  const chart1=barChart.toBase64Image();
  const chart2=trendChart.toBase64Image();
  const charts=[chart1,chart2];
  const res=await fetch('export_pdf.php',{
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body:JSON.stringify({charts})
  });
  if(!res.ok){alert('Export failed');return;}
  const blob=await res.blob();
  const url=URL.createObjectURL(blob);
  const a=document.createElement('a');
  a.href=url;
  a.download='PhishBait_Report.pdf';
  a.click();
  URL.revokeObjectURL(url);
});
</script>
</body>
</html>
