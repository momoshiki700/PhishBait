<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include 'db.php';

// ✅ Ensure only students
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'student') {
  header("Location: login.php");
  exit();
}

$user_id = $_SESSION['user_id'];
$module_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($module_id <= 0) {
  header("Location: training.php");
  exit();
}

/* =====================================================
   1️⃣ Check if already completed (≥80%)
===================================================== */
$check = $conn->prepare("SELECT percentage, status FROM quiz_attempt_summary WHERE users_id=? AND modules_id=? LIMIT 1");
$check->bind_param("ii", $user_id, $module_id);
$check->execute();
$checkRes = $check->get_result();
if ($checkRes->num_rows > 0) {
  $attempt = $checkRes->fetch_assoc();
  if ($attempt['status'] === 'completed' && $attempt['percentage'] >= 80) {
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
    <script>
    Swal.fire({
      title: '🎉 Module Completed!',
      html: '<i class=\"bi bi-patch-check-fill text-success\"></i> You already achieved 80% or above for this module.',
      icon: 'success',
      confirmButtonColor: '#0077b6',
      confirmButtonText: '<i class=\"bi bi-arrow-left-circle\"></i> Back to Training',
      background: '#ffffff',
      color: '#333',
      backdrop: 'rgba(0, 119, 182, 0.4)'
    }).then(() => { window.location = \"training.php\"; });
    </script>";
    exit();
  }
}

/* =====================================================
   2️⃣ Fetch quiz data
===================================================== */
$sql = "SELECT m.title, q.quiz_id, q.question_text, q.question_type,
               o.options_id, o.option_text, o.is_correct
        FROM modules m
        LEFT JOIN quiz_questions q ON m.modules_id = q.modules_id
        LEFT JOIN quiz_options o ON q.quiz_id = o.question_id
        WHERE m.modules_id = ?
        ORDER BY q.quiz_id, o.options_id";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $module_id);
$stmt->execute();
$result = $stmt->get_result();

$module = ['title' => '', 'questions' => []];
while ($row = $result->fetch_assoc()) {
  $module['title'] = $row['title'] ?? 'Untitled Module';
  $qid = $row['quiz_id'];
  if (!isset($module['questions'][$qid])) {
    $module['questions'][$qid] = [
      'id' => $qid,
      'text' => $row['question_text'],
      'type' => $row['question_type'],
      'options' => []
    ];
  }
  if (!empty($row['options_id'])) {
    $module['questions'][$qid]['options'][] = [
      'id' => $row['options_id'],
      'text' => $row['option_text'],
      'correct' => $row['is_correct']
    ];
  }
}

/* =====================================================
   3️⃣ Fetch leaderboard
===================================================== */
$leaderboardData = [];
$lstmt = $conn->prepare("
  SELECT u.name, s.score, s.time_taken,
         CASE WHEN c.certificates_id IS NOT NULL THEN 1 ELSE 0 END AS has_cert
  FROM quiz_attempt_summary s
  JOIN users u ON s.users_id = u.users_id
  LEFT JOIN certificates c ON s.users_id = c.users_id AND s.modules_id = c.modules_id
  WHERE s.modules_id = ? AND s.status='completed'
  ORDER BY s.score DESC, s.time_taken ASC
");
$lstmt->bind_param("i", $module_id);
$lstmt->execute();
$lres = $lstmt->get_result();
while ($r = $lres->fetch_assoc()) $leaderboardData[] = $r;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($module['title']); ?> - Quiz | PhishBait</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>


<style>
  body {
    background: linear-gradient(135deg, #0077b6, #00b4d8, #48cae4, #0096c7);
    background-size: 400% 400%;
    animation: gradientMove 10s ease infinite;
    min-height: 100vh;
    color: #fff;
    overflow-x: hidden;
  }
  @keyframes gradientMove {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
  }
  .quiz-wrapper, .leaderboard, .start-screen {
    background: #fff; color: #000; padding: 40px; border-radius: 1rem;
    box-shadow: 0 8px 25px rgba(0,0,0,0.3);
    max-width: 700px; width: 100%;
  }
  .option-btn {
    border: none; background: #f1faff; color: #333; padding: 12px; border-radius: 12px;
    width: 100%; text-align: left; margin-bottom: 10px; font-weight: 500; transition: 0.3s;
  }
  .option-btn:hover { background: #caf0f8; transform: scale(1.02); }
  .option-btn.correct { background: #90ee90 !important; color: #000; }
  .option-btn.wrong { background: #ffb3b3 !important; color: #000; }
  .leaderboard table { width: 100%; margin-top: 20px; }
  .leaderboard th, .leaderboard td { padding: 10px; border-bottom: 1px solid #ccc; }
  .badge-medal { color: gold; font-size: 1.2em; }
  .highlight-row { background-color: #e0f7fa !important; font-weight: bold; }
  .btn { font-weight: 600; border-radius: 50px; transition: all 0.25s ease; }
  .btn:hover { transform: scale(1.05); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }
  .btn-phish { background: linear-gradient(90deg, #0077b6, #00b4d8); color: #fff !important; border: none; }
  .btn-outline-phish { color: #0077b6; border: 2px solid #00b4d8; background: transparent; }
  .btn-outline-phish:hover { background: linear-gradient(90deg, #0077b6, #00b4d8); color: #fff; }
</style>
</head>
<body>

<div class="container d-flex justify-content-center align-items-center min-vh-100 flex-column">

  <!-- 🟢 START SCREEN -->
  <div id="startScreen" class="start-screen text-center">
    <h3 class="fw-bold mb-3"><i class="bi bi-mortarboard-fill text-primary me-2"></i><?= htmlspecialchars($module['title']); ?></h3>
    <p class="text-muted"><i class="bi bi-lightbulb-fill me-1"></i> Test your understanding by answering quick questions from this module.</p>
    <button class="btn btn-lg btn-phish px-5 mt-3" id="startBtn"><i class="bi bi-play-circle me-1"></i> Start Quiz</button>
  </div>

  <!-- QUIZ -->
  <div id="quizContainer" class="quiz-wrapper" style="display:none;">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <h5 class="m-0 fw-bold"><i class="bi bi-clipboard-check me-1"></i><?= htmlspecialchars($module['title']); ?> Quiz</h5>
      <div class="timer text-primary"><i class="bi bi-stopwatch-fill me-1"></i><span id="timer">00:00</span></div>
    </div>
    <div class="progress mb-3">
      <div id="progressBar" class="progress-bar bg-success" role="progressbar" style="width: 0%">0%</div>
    </div>
    <div id="quizQuestion" class="fw-bold mb-3"></div>
    <div id="quizOptions"></div>
    <div class="text-end mt-3">
      <button id="nextBtn" class="btn btn-outline-phish" disabled><i class="bi bi-arrow-right-circle me-1"></i> Next</button>
    </div>
  </div>

  <!-- LEADERBOARD -->
  <div id="leaderboard" class="leaderboard mt-4 text-center" style="display:none;">
    <h3><i class="bi bi-trophy-fill text-warning me-1"></i> Quiz Complete!</h3>
    <p id="finalScore" class="lead fw-semibold"></p>
    <div id="userRank" class="alert alert-info text-center py-2 fw-bold"></div>
    <h5 class="mt-4"><i class="bi bi-bar-chart-fill me-1"></i> Leaderboard - <?= htmlspecialchars($module['title']); ?></h5>
    <table class="table table-striped mt-3">
      <thead><tr><th>#</th><th>User</th><th>Score</th><th>Time</th></tr></thead>
      <tbody id="leaderboardBody">
        <?php if ($leaderboardData): $rank = 1; foreach ($leaderboardData as $lb): ?>
          <tr>
            <td><?= $rank++; ?></td>
            <td><?= htmlspecialchars($lb['name']); ?> <?= $lb['has_cert'] ? '<i class="bi bi-award-fill text-warning"></i>' : ''; ?></td>
            <td><?= $lb['score']; ?></td>
            <td><?= htmlspecialchars($lb['time_taken']); ?></td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="4">No one has completed this quiz yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
    <div id="quizActions" class="mt-4">
      <a href="training.php" class="btn btn-outline-phish btn-lg w-100 shadow-sm mb-2">
        <i class="bi bi-arrow-left-circle me-1"></i> Back to Training
      </a>
      <a href="certificates.php" id="certBtn" class="btn btn-success btn-lg w-100 shadow-sm" style="display:none;">
        <i class="bi bi-patch-check-fill me-1"></i> View My Certificates
      </a>
    </div>
  </div>
</div>

<script>
const moduleData = <?= json_encode($module); ?>;
const moduleId = <?= intval($module_id); ?>;
const startScreen = document.getElementById('startScreen');
const quizContainer = document.getElementById('quizContainer');
const leaderboard = document.getElementById('leaderboard');
const questionEl = document.getElementById('quizQuestion');
const optionsEl = document.getElementById('quizOptions');
const nextBtn = document.getElementById('nextBtn');
const progressBar = document.getElementById('progressBar');
const timerEl = document.getElementById('timer');

let questions = Object.values(moduleData.questions);
let currentIndex = 0;
let score = 0;
let startTime;
let timerInterval;
let quizDetails = []; // store question-by-question data

function formatTime(sec) {
  const m = String(Math.floor(sec / 60)).padStart(2, '0');
  const s = String(sec % 60).padStart(2, '0');
  return `${m}:${s}`;
}

function startTimer() {
  startTime = Date.now();
  timerInterval = setInterval(() => {
    const elapsed = Math.floor((Date.now() - startTime) / 1000);
    timerEl.textContent = formatTime(elapsed);
  }, 1000);
}

function showQuestion() {
  const q = questions[currentIndex];
  questionEl.textContent = q.text;
  optionsEl.innerHTML = '';
  nextBtn.disabled = true;

  if (q.type === 'multiple_select') {
    // ✅ multiple select: checkboxes
    q.options.forEach(opt => {
      const div = document.createElement('div');
      div.className = 'form-check mb-2';
      div.innerHTML = `
        <input class="form-check-input" type="checkbox" name="multiSelect" value="${opt.id}">
        <label class="form-check-label">${opt.text}</label>
      `;
      optionsEl.appendChild(div);
    });

    optionsEl.addEventListener('change', () => {
      const anyChecked = document.querySelectorAll('input[name="multiSelect"]:checked').length > 0;
      nextBtn.disabled = !anyChecked;
    });

  } else {
    // ✅ single choice (MCQ / TrueFalse / FillBlank)
    q.options.forEach(opt => {
      const btn = document.createElement('button');
      btn.className = 'option-btn';
      btn.textContent = opt.text;
      btn.onclick = () => selectOption(btn, opt.correct);
      optionsEl.appendChild(btn);
    });
  }

  progressBar.style.width = (currentIndex / questions.length * 100) + '%';
  progressBar.textContent = Math.round(currentIndex / questions.length * 100) + '%';
}

function selectOption(btn, isCorrect) {
  const allBtns = document.querySelectorAll('.option-btn');
  allBtns.forEach(b => b.disabled = true);

  if (isCorrect) {
    btn.classList.add('correct');
    score++;
  } else {
    btn.classList.add('wrong');
  }

  quizDetails.push({
    question_id: questions[currentIndex].id,
    option_id: questions[currentIndex].options.find(o => o.text === btn.textContent)?.id || 0,
    is_correct: isCorrect ? 1 : 0
  });

  nextBtn.disabled = false;
}

function evaluateMultiSelect() {
  const q = questions[currentIndex];
  const selected = Array.from(document.querySelectorAll('input[name="multiSelect"]:checked')).map(c => parseInt(c.value));
  const correctIds = q.options.filter(o => o.correct == 1).map(o => o.id);
  const allMatch = correctIds.length === selected.length && correctIds.every(id => selected.includes(id));

  // visual
  q.options.forEach(o => {
    const label = [...document.querySelectorAll('label')].find(l => l.textContent === o.text);
    if (label) {
      if (o.correct) label.style.color = 'green';
      else if (selected.includes(o.id)) label.style.color = 'red';
    }
  });

  quizDetails.push({
    question_id: q.id,
    selected_options: selected,
    is_correct: allMatch ? 1 : 0
  });

  if (allMatch) score++;
}

function nextQuestion() {
  const q = questions[currentIndex];
  if (q.type === 'multiple_select') evaluateMultiSelect();

  currentIndex++;
  if (currentIndex < questions.length) {
    showQuestion();
  } else {
    finishQuiz();
  }
}

function finishQuiz() {
  clearInterval(timerInterval);
  const timeTaken = Math.floor((Date.now() - startTime) / 1000);

  quizContainer.style.display = 'none';
  leaderboard.style.display = 'block';

  const percent = Math.round((score / questions.length) * 100);
  document.getElementById('finalScore').textContent = `Your Score: ${score}/${questions.length} (${percent}%)`;

  if (percent >= 80) document.getElementById('certBtn').style.display = 'block';
  confetti();

  // ✅ Auto-save to database
  saveQuizResult({
    module_id: moduleId,
    score: score,
    total: questions.length,
    time: timeTaken,
    details: quizDetails
  });
}

function saveQuizResult(payload){
  fetch('save_quiz_result.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  })
  .then(res => res.json())
  .then(data => {
    console.log('Save result:', data);

    if (data.status === 'success') {
      document.getElementById('userRank').textContent = `Your Rank: #${data.rank}`;

      // ✅ SweetAlert2 toast
      Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: 'Results saved!',
        showConfirmButton: false,
        timer: 2000,
        timerProgressBar: true
      });
    } else {
      document.getElementById('userRank').textContent = 'Could not save result.';
    }
  })
  .catch(err => {
    console.error('Save error:', err);
    document.getElementById('userRank').textContent = 'Error saving results.';
  });
  }

document.getElementById('startBtn').addEventListener('click', () => {
  startScreen.style.display = 'none';
  quizContainer.style.display = 'block';
  startTimer();
  showQuestion();
});

nextBtn.addEventListener('click', nextQuestion);
</script>



<?php include 'music_player.php'; ?>
</body>
</html>
