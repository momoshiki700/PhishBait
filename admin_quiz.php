 

// ✅ Ensure only admin
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
  header("Location: login.php"); 
  exit();
}

// ✅ Get Lesson ID
$lessonId = isset($_GET['lesson_id']) ? (int)$_GET['lesson_id'] : 0;

// ✅ Fetch modules (for dropdown)
$modulesList = [];
$modRes = $conn->query("SELECT modules_id, title FROM modules ORDER BY created_at DESC");
while ($row = $modRes->fetch_assoc()) {
  $modulesList[] = $row;
}

// ✅ Fetch quiz questions and options
$questions = [];
$sql = "SELECT q.quiz_id, q.question_text, q.points, q.explanation, q.question_type,
               o.options_id, o.option_text, o.is_correct, 
               m.title AS module_title, q.modules_id
        FROM quiz_questions q
        LEFT JOIN quiz_options o ON q.quiz_id = o.question_id
        LEFT JOIN modules m ON q.modules_id = m.modules_id
        ORDER BY q.modules_id ASC, q.quiz_id ASC, o.options_id ASC";
$stmt = $conn->prepare($sql);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
  $qid = $row['quiz_id'];
  if (!isset($questions[$qid])) {
    $questions[$qid] = [
      'id' => $qid,
      'module_id' => $row['modules_id'],
      'module_title' => $row['module_title'],
      'text' => $row['question_text'],
      'points' => $row['points'],
      'explanation' => $row['explanation'],
      'type' => $row['question_type'],
      'options' => []
    ];
  }
  if ($row['options_id']) {
    $questions[$qid]['options'][] = [
      'id' => $row['options_id'],
      'text' => $row['option_text'],
      'is_correct' => $row['is_correct']
    ];
  }
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PhishBait - Manage Quiz</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    body {
      background: linear-gradient(135deg, #0077b6, #00b4d8);
      min-height: 100vh;
      animation: fadeInBody 1s ease-in;
    }
    @keyframes fadeInBody { from {opacity:0;} to {opacity:1;} }

    .card {
      border-radius:1rem; 
      box-shadow:0 6px 15px rgba(0,0,0,0.2);
      background:#fff;
      animation: slideUp 0.8s ease-out;
    }
    @keyframes slideUp { from {transform:translateY(40px);opacity:0;} to {transform:translateY(0);opacity:1;} }

    .table-container { overflow-x: auto; }
    .table { min-width: 1000px; } /* keep table readable */
    .table thead th {
      white-space: nowrap;
      text-align: center;
      vertical-align: middle;
      padding: 10px 12px;
    }

    .table tbody tr:hover { background:#f1faff; }
    .table td {
      vertical-align: middle;
      word-wrap: break-word;
      white-space: normal;
      max-width: 350px;
    }

    .badge-correct { 
      display: inline-block; 
      max-width: 220px; 
      word-break: break-word; 
      white-space: normal; 
      text-align: center; 
      padding: 6px 10px;
    }

    .action-buttons { display: flex; flex-wrap: wrap; gap: 6px; justify-content: center; }
    .action-buttons .btn { flex: 1 1 auto; min-width: 85px; }
    .btn:hover { transform: scale(1.05); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }
  </style>
</head>
<body>

  <?php include 'navbar_admin.php'; ?>

  <div class="container my-4">
    <h2 class="text-white"><i class="bi bi-question-circle-fill me-2"></i>Manage Quiz Questions</h2>
    <p class="text-light">Add, edit, or delete quiz questions and assign them to lessons.</p>

    <div class="mb-3">
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addQuestionModal">
        <i class="bi bi-plus-circle me-1"></i>Add New Question
      </button>
      <a href="admin_modules.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left-circle me-1"></i>Back to Modules
      </a>
    </div>

    <div class="card p-3">
      <div class="table-container">
        <table class="table table-striped align-middle text-center">
          <thead class="table-dark">
            <tr>
              <th>No.</th>
              <th><i class="bi bi-journal-text me-1"></i>Module</th>
              <th><i class="bi bi-chat-left-text me-1"></i>Question</th>
              <th><i class="bi bi-ui-checks-grid me-1"></i>Type</th>
              <th><i class="bi bi-list-ul me-1"></i>Options</th>
              <th><i class="bi bi-check-circle-fill me-1"></i>Correct Answer</th>
              <th><i class="bi bi-star-fill me-1"></i>Points</th>
              <th><i class="bi bi-gear me-1"></i>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($questions)): ?>
              <?php $i=1; foreach($questions as $q): ?>
                <tr>
                  <td><?= $i++; ?></td>
                  <td><strong><?= htmlspecialchars($q['module_title']); ?></strong></td>
                  <td>
                    <span data-bs-toggle="tooltip" title="<?= htmlspecialchars($q['text']); ?>">
                      <?= htmlspecialchars(substr($q['text'], 0, 80)); ?>
                      <?= strlen($q['text']) > 80 ? '...' : '' ?>
                    </span>
                  </td>
                  <td><span class="badge bg-info text-dark"><i class="bi bi-ui-checks me-1"></i><?= htmlspecialchars($q['type']); ?></span></td>
                  <td>
                    <ul class="mb-0 text-start">
                      <?php foreach($q['options'] as $opt): ?>
                        <li>
                          <span data-bs-toggle="tooltip" title="<?= htmlspecialchars($opt['text']); ?>">
                            <?= htmlspecialchars(substr($opt['text'], 0, 60)); ?>
                            <?= strlen($opt['text']) > 60 ? '...' : '' ?>
                          </span>
                        </li>
                      <?php endforeach; ?>
                    </ul>
                  </td>
                  <td>
                    <?php foreach($q['options'] as $opt): ?>
                      <?php if ($opt['is_correct']): ?>
                        <span class="badge bg-success badge-correct" data-bs-toggle="tooltip" title="<?= htmlspecialchars($opt['text']); ?>">
                          <i class="bi bi-check2-circle me-1"></i>
                          <?= htmlspecialchars(substr($opt['text'], 0, 35)); ?>
                          <?= strlen($opt['text']) > 35 ? '...' : '' ?>
                        </span>
                      <?php endif; ?>
                    <?php endforeach; ?>
                  </td>
                  <td><i class="bi bi-award-fill text-warning me-1"></i><?= (int)$q['points']; ?></td>
                  <td>
                    <div class="action-buttons">
                      <button class="btn btn-sm btn-outline-warning editBtn"
                              data-id="<?= $q['id']; ?>"
                              data-text="<?= htmlspecialchars($q['text']); ?>"
                              data-explanation="<?= htmlspecialchars($q['explanation']); ?>"
                              data-points="<?= $q['points']; ?>"
                              data-type="<?= $q['type']; ?>"
                              data-module="<?= $q['module_id']; ?>"
                              data-options='<?= htmlspecialchars(json_encode($q['options'])); ?>'>
                        <i class="bi bi-pencil-square me-1"></i>Edit
                      </button>
                      <button class="btn btn-sm btn-outline-danger delete-btn" data-id="<?= $q['id']; ?>" data-lesson="<?= $lessonId; ?>">
                        <i class="bi bi-trash3-fill me-1"></i>Delete
                      </button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="8" class="text-center text-muted"><i class="bi bi-journal-x me-1"></i>No quiz questions yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ✅ Add Question Modal -->
  <div class="modal fade" id="addQuestionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><i class="bi bi-plus-circle-fill text-primary me-2"></i>Add New Question</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <form method="post" action="quiz_add.php">
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-journal-text me-1"></i>Assign to Module</label>
              <select name="lesson_id" class="form-select" required>
                <option value="">Select Module</option>
                <?php foreach($modulesList as $m): ?>
                  <option value="<?= $m['modules_id']; ?>"><?= htmlspecialchars($m['title']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-chat-left-text me-1"></i>Question</label>
              <input type="text" name="question_text" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-info-circle me-1"></i>Explanation (optional)</label>
              <textarea name="explanation" class="form-control" rows="2"></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-star-fill text-warning me-1"></i>Points</label>
              <input type="number" name="points" class="form-control" value="1" min="1" required>
            </div>
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-ui-checks-grid me-1"></i>Question Type</label>
              <select name="question_type" id="question_type" class="form-select" onchange="handleQuestionType()" required>
                <option value="multiple_choice" selected>Multiple Choice</option>
                <option value="true_false">True / False</option>
                <option value="multiple_select">Multiple Select (Checkbox)</option>
                <option value="fill_in_blank">Fill in the Blank</option>
              </select>
            </div>
            <label class="form-label"><i class="bi bi-list-ul me-1"></i>Answer Options</label>
            <div id="optionsContainer"></div>
            <button type="button" id="addOptionBtn" class="btn btn-sm btn-secondary mb-3" onclick="addOption()">
              <i class="bi bi-plus-circle me-1"></i>Add Option
            </button>
            <br>
            <button type="submit" class="btn btn-primary w-100">
              <i class="bi bi-save-fill me-1"></i>Save Question
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script>
    const container = document.getElementById("optionsContainer");
    const addOptionBtn = document.getElementById("addOptionBtn");

    function handleQuestionType() {
      const type = document.getElementById("question_type").value;
      container.innerHTML = "";

      if (type === "true_false") {
        // ✅ True / False: fixed two options, 1 correct radio
        container.innerHTML = `
          <div class="input-group mb-2">
            <input type="text" name="options[]" class="form-control" value="True" readonly>
            <div class="input-group-text"><input type="radio" name="correctOption" value="0" required></div>
          </div>
          <div class="input-group mb-2">
            <input type="text" name="options[]" class="form-control" value="False" readonly>
            <div class="input-group-text"><input type="radio" name="correctOption" value="1"></div>
          </div>`;
        addOptionBtn.style.display = "none";

      } else if (type === "multiple_select") {
        // ✅ Multiple Select: multiple choice with checkboxes (can select >1)
        container.innerHTML = `
          <div class="input-group mb-2">
            <input type="text" name="options[]" class="form-control" placeholder="Option 1" required>
            <div class="input-group-text"><input type="checkbox" name="correctOption[]" value="0"></div>
          </div>
          <div class="input-group mb-2">
            <input type="text" name="options[]" class="form-control" placeholder="Option 2" required>
            <div class="input-group-text"><input type="checkbox" name="correctOption[]" value="1"></div>
          </div>`;
        addOptionBtn.style.display = "inline-block";

      } else {
        // ✅ Multiple Choice & Fill in Blank: radio (1 correct)
        container.innerHTML = `
          <div class="input-group mb-2">
            <input type="text" name="options[]" class="form-control" placeholder="Option 1" required>
            <div class="input-group-text"><input type="radio" name="correctOption" value="0" required></div>
          </div>
          <div class="input-group mb-2">
            <input type="text" name="options[]" class="form-control" placeholder="Option 2" required>
            <div class="input-group-text"><input type="radio" name="correctOption" value="1"></div>
          </div>`;
        addOptionBtn.style.display = "inline-block";
      }
    }

    function addOption() {
      const type = document.getElementById("question_type").value;
      const count = container.querySelectorAll(".input-group").length;
      const div = document.createElement("div");
      div.className = "input-group mb-2";

      if (type === "multiple_select") {
        div.innerHTML = `
          <input type="text" name="options[]" class="form-control" placeholder="Option ${count+1}" required>
          <div class="input-group-text"><input type="checkbox" name="correctOption[]" value="${count}"></div>`;
      } else {
        div.innerHTML = `
          <input type="text" name="options[]" class="form-control" placeholder="Option ${count+1}" required>
          <div class="input-group-text"><input type="radio" name="correctOption" value="${count}"></div>`;
      }
      container.appendChild(div);
    }

    // Initialize with default type
    handleQuestionType();

    // Tooltip
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    [...tooltipTriggerList].map(el => new bootstrap.Tooltip(el));
  </script>
</body>
</html>
