<?php
$page = 'training';
session_start();
include 'db.php';

// ✅ Ensure only students
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'student') {
  header("Location: login.php");
  exit();
}

$user_id = $_SESSION['user_id'];

/* =====================================================
   1️⃣ Fetch all modules + student progress
===================================================== */
$sql = "
  SELECT 
    m.modules_id, m.title, m.description, m.difficulty, m.is_active,
    qas.score, qas.percentage, qas.status
  FROM modules m
  LEFT JOIN quiz_attempt_summary qas 
    ON m.modules_id = qas.modules_id AND qas.users_id = ?
  WHERE m.is_active = 1
  ORDER BY m.modules_id ASC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$modules = [];
while ($row = $result->fetch_assoc()) $modules[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>PhishBait - Training Modules</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
  body {
    background: linear-gradient(135deg, #0077b6, #00b4d8);
    min-height: 100vh;
    animation: fadeInBody 1s ease-in;
  }
  @keyframes fadeInBody { from { opacity:0; } to { opacity:1; } }

  .card {
    border-radius: 1rem;
    box-shadow: 0 6px 15px rgba(0,0,0,0.2);
    transition: transform 0.3s, box-shadow 0.3s;
    animation: slideUp 0.8s ease-out;
  }
  .card:hover { transform: translateY(-4px); box-shadow: 0 12px 20px rgba(0,0,0,0.25); }
  @keyframes slideUp { from { transform: translateY(40px); opacity:0; } to { transform: translateY(0); opacity:1; } }

  .badge-easy { background-color: #2ecc71; }
  .badge-medium { background-color: #f1c40f; color: #000; }
  .badge-hard { background-color: #e74c3c; }

  .btn-training {
    border-radius: 50px;
    font-weight: 600;
    transition: all 0.25s ease;
  }
  .btn-training:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
  }

  .completed {
    background: linear-gradient(90deg, #198754, #00b894);
    color: #fff;
  }
  .retry {
    background: linear-gradient(90deg, #f39c12, #f1c40f);
    color: #000;
  }
  .start {
    background: linear-gradient(90deg, #0077b6, #00b4d8);
    color: #fff;
  }
</style>
</head>
<body>

<?php include 'navbar_student.php'; ?>

<div class="container my-4">
  <h2 class="text-white mb-3">
    <i class="bi bi-mortarboard-fill me-2"></i>PhishBait Training Modules
  </h2>
  <p class="text-light mb-4">
    <i class="bi bi-lightbulb-fill me-1"></i> Enhance your phishing awareness by completing each module. 
    Achieve <b>80%</b> or higher to earn a certificate!
  </p>

  <div class="row g-4">
    <?php if (!empty($modules)): ?>
      <?php foreach ($modules as $m): ?>
        <div class="col-md-6 col-lg-4">
          <div class="card h-100 p-3">
            <div class="card-body">
              <h5 class="card-title fw-bold">
                <i class="bi bi-journal-text me-2"></i><?= htmlspecialchars($m['title']); ?>
              </h5>
              <p class="card-text text-muted">
                <i class="bi bi-info-circle me-1"></i><?= htmlspecialchars($m['description']); ?>
              </p>
              <span class="badge 
                <?= ($m['difficulty'] == 'Easy') ? 'badge-easy' : (($m['difficulty'] == 'Medium') ? 'badge-medium' : 'badge-hard'); ?>">
                <i class="bi bi-bar-chart-fill me-1"></i><?= $m['difficulty']; ?>
              </span>

              <div class="mt-3">
                <?php 
                $statusLabel = '';
                $btnClass = '';
                $btnText = '';
                $disabled = false;

                if (!is_null($m['percentage'])) {
                  if ($m['percentage'] >= 80 && $m['status'] == 'completed') {
                    $statusLabel = "<span class='badge bg-success'><i class='bi bi-check-circle-fill me-1'></i>Completed</span>";
                    $btnClass = 'completed';
                    $btnText = '<i class="bi bi-patch-check-fill me-1"></i>Completed';
                    $disabled = true;
                  } elseif ($m['percentage'] < 80) {
                    $statusLabel = "<span class='badge bg-warning text-dark'><i class='bi bi-arrow-repeat me-1'></i>Retry</span>";
                    $btnClass = 'retry';
                    $btnText = '<i class="bi bi-arrow-repeat me-1"></i>Retry Quiz';
                  }
                } else {
                  $statusLabel = "<span class='badge bg-primary'><i class='bi bi-flag-fill me-1'></i>New</span>";
                  $btnClass = 'start';
                  $btnText = '<i class="bi bi-play-circle-fill me-1"></i>Start Quiz';
                }
                ?>
                
                <div class="d-flex justify-content-between align-items-center">
                  <div><?= $statusLabel; ?></div>
                  <div>
                    <?php if (!$disabled): ?>
                      <a href="quiz.php?id=<?= $m['modules_id']; ?>" 
                         class="btn btn-training <?= $btnClass; ?> btn-sm">
                         <?= $btnText; ?>
                      </a>
                    <?php else: ?>
                      <button class="btn btn-training <?= $btnClass; ?> btn-sm" disabled><?= $btnText; ?></button>
                    <?php endif; ?>
                  </div>
                </div>

                <?php if (!is_null($m['percentage'])): ?>
                  <div class="mt-2 small text-muted">
                    <i class="bi bi-graph-up-arrow me-1"></i> Best Score: <?= round($m['percentage'], 2); ?>%
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <p class="text-white text-center">
        <i class="bi bi-exclamation-triangle-fill me-1"></i> No modules available yet.
      </p>
    <?php endif; ?>
  </div>
</div>

<?php include 'music_player.php'; ?>

</body>
</html>
