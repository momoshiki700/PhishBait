<?php 
$page = 'modules'; 
session_start(); 
include 'db.php';

// ✅ Ensure only admin can access
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
  header("Location: login.php"); 
  exit();
}

// ✅ Fetch all modules
$modules = [];
$stmt = $conn->prepare("SELECT modules_id, title, description, difficulty, is_active, created_at 
                        FROM modules ORDER BY created_at DESC");
$stmt->execute();
$result = $stmt->get_result();
if ($result && $result->num_rows > 0) {
  while($row = $result->fetch_assoc()) {
    $modules[] = $row;
  }
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PhishBait - Manage Training Modules</title>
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
      border-radius: 1rem;
      box-shadow: 0 6px 15px rgba(0,0,0,0.2);
      animation: slideUp 0.8s ease-out;
      background: #fff;
    }
    @keyframes slideUp { from {transform: translateY(40px); opacity:0;} to {transform: translateY(0); opacity:1;} }

    .table-container { max-height: 400px; overflow-y:auto; }
    .table tbody tr:hover { background:#f1faff; }

    .table td {
      vertical-align: middle;
      word-wrap: break-word;
      white-space: normal;
      max-width: 300px;
    }

    .action-buttons {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      justify-content: center;
    }
    .action-buttons .btn {
      flex: 1 1 auto;
      min-width: 90px;
    }

    .btn:hover { transform: scale(1.05); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }

    .modal-content { border-radius:1rem; animation: fadeInModal 0.5s ease-in; }
    @keyframes fadeInModal { from {opacity:0; transform:scale(0.95);} to {opacity:1; transform:scale(1);} }
  </style>
</head>
<body>

  <?php include 'navbar_admin.php'; ?>

  <div class="container my-4">
    <h2 class="text-white"><i class="bi bi-journal-bookmark-fill me-2"></i>Manage Training Modules</h2>
    <p class="text-light">Add, edit, or delete phishing awareness lessons.</p>

    <!-- Add Module Button -->
    <div class="mb-3">
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
        <i class="bi bi-plus-circle me-1"></i>Add New Lesson
      </button>
    </div>

    <!-- Lessons Table -->
    <div class="card p-3">
      <div class="table-container">
        <table class="table table-striped align-middle">
          <thead class="table-dark">
            <tr>
              <th>No.</th>
              <th><i class="bi bi-journal-text me-1"></i>Lesson Title</th>
              <th><i class="bi bi-card-text me-1"></i>Description</th>
              <th><i class="bi bi-graph-up me-1"></i>Difficulty</th>
              <th><i class="bi bi-toggle-on me-1"></i>Status</th>
              <th><i class="bi bi-calendar-date me-1"></i>Created At</th>
              <th><i class="bi bi-gear me-1"></i>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($modules)): ?>
              <?php foreach($modules as $index => $m): ?>
                <tr>
                  <td><?= $index + 1 ?></td>
                  <td><?= htmlspecialchars($m['title']) ?></td>
                  
                  <!-- 🧾 Description with tooltip -->
                  <td>
                    <span data-bs-toggle="tooltip" data-bs-placement="top" 
                          title="<?= htmlspecialchars($m['description']) ?>">
                      <?= htmlspecialchars(substr($m['description'], 0, 80)) ?>
                      <?= strlen($m['description']) > 80 ? '...' : '' ?>
                    </span>
                  </td>

                  <td>
                    <span class="badge <?= 
                      $m['difficulty']=='Easy' ? 'bg-success' : 
                      ($m['difficulty']=='Medium' ? 'bg-warning text-dark' : 'bg-danger') ?>">
                      <i class="bi <?= 
                        $m['difficulty']=='Easy' ? 'bi-emoji-smile-fill' : 
                        ($m['difficulty']=='Medium' ? 'bi-lightbulb-fill' : 'bi-fire') ?> me-1"></i>
                      <?= $m['difficulty'] ?>
                    </span>
                  </td>

                  <td>
                    <span class="badge <?= $m['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
                      <i class="bi <?= $m['is_active'] ? 'bi-check-circle-fill' : 'bi-x-circle-fill' ?> me-1"></i>
                      <?= $m['is_active'] ? 'Active' : 'Inactive' ?>
                    </span>
                  </td>

                  <td><?= date('Y-m-d', strtotime($m['created_at'])) ?></td>
                  
                  <td>
                    <div class="action-buttons">
                      <a href="admin_quiz.php?lesson_id=<?= $m['modules_id'] ?>" class="btn btn-sm btn-outline-info">
                        <i class="bi bi-question-circle-fill me-1"></i>Manage Quiz
                      </a>
                      <button class="btn btn-sm btn-outline-warning editBtn" 
                              data-id="<?= $m['modules_id'] ?>"
                              data-title="<?= htmlspecialchars($m['title']) ?>"
                              data-description="<?= htmlspecialchars($m['description']) ?>"
                              data-difficulty="<?= $m['difficulty'] ?>"
                              data-status="<?= $m['is_active'] ?>">
                        <i class="bi bi-pencil-square me-1"></i>Edit
                      </button>
                      <button class="btn btn-sm btn-outline-danger delete-btn" 
                              data-id="<?= $m['modules_id']; ?>">
                        <i class="bi bi-trash3-fill me-1"></i>Delete
                      </button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="7" class="text-center text-muted"><i class="bi bi-journal-x me-1"></i>No modules found.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- ✅ Add Lesson Modal -->
  <div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><i class="bi bi-plus-circle-fill me-2 text-primary"></i>Add New Lesson</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <form method="post" action="module_add.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-journal-text me-1"></i>Lesson Title</label>
              <input type="text" name="title" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-card-text me-1"></i>Description</label>
              <textarea name="description" class="form-control" rows="3" required></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-graph-up me-1"></i>Difficulty</label>
              <select name="difficulty" class="form-select">
                <option value="Easy">Easy</option>
                <option value="Medium" selected>Medium</option>
                <option value="Hard">Hard</option>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-toggle-on me-1"></i>Status</label>
              <select name="is_active" class="form-select">
                <option value="1" selected>Active</option>
                <option value="0">Inactive</option>
              </select>
            </div>
            <button type="submit" class="btn btn-primary w-100">
              <i class="bi bi-save-fill me-1"></i>Save Lesson
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- ✅ Edit Lesson Modal -->
  <div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><i class="bi bi-pencil-square me-2 text-warning"></i>Edit Lesson</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <form method="post" action="module_update.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <input type="hidden" name="modules_id" id="edit_id">
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-journal-text me-1"></i>Lesson Title</label>
              <input type="text" name="title" id="edit_title" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-card-text me-1"></i>Description</label>
              <textarea name="description" id="edit_description" class="form-control" rows="3" required></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-graph-up me-1"></i>Difficulty</label>
              <select name="difficulty" id="edit_difficulty" class="form-select">
                <option value="Easy">Easy</option>
                <option value="Medium">Medium</option>
                <option value="Hard">Hard</option>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-toggle-on me-1"></i>Status</label>
              <select name="is_active" id="edit_status" class="form-select">
                <option value="1">Active</option>
                <option value="0">Inactive</option>
              </select>
            </div>
            <button type="submit" class="btn btn-success w-100">
              <i class="bi bi-save-fill me-1"></i>Update Lesson
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Bootstrap + SweetAlert -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <script>
    // ✏️ Populate Edit Modal
    document.querySelectorAll('.editBtn').forEach(btn => {
      btn.addEventListener('click', () => {
        document.getElementById('edit_id').value = btn.dataset.id;
        document.getElementById('edit_title').value = btn.dataset.title;
        document.getElementById('edit_description').value = btn.dataset.description;
        document.getElementById('edit_difficulty').value = btn.dataset.difficulty;
        document.getElementById('edit_status').value = btn.dataset.status;
        new bootstrap.Modal(document.getElementById('editModal')).show();
      });
    });

    // 🗑️ SweetAlert2 Delete Confirmation
    document.querySelectorAll('.delete-btn').forEach(button => {
      button.addEventListener('click', function() {
        const moduleId = this.getAttribute('data-id');
        Swal.fire({
          title: 'Are you sure?',
          text: "This module and its quizzes will be permanently deleted.",
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#d33',
          cancelButtonColor: '#3085d6',
          confirmButtonText: 'Yes, delete it!',
          cancelButtonText: 'Cancel'
        }).then(result => {
          if (result.isConfirmed) window.location.href = `module_delete.php?id=${moduleId}`;
        });
      });
    });

    // ✨ Enable tooltips
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltipTriggerList.forEach(el => new bootstrap.Tooltip(el));
  </script>

  <!-- ✅ SweetAlert2 Toast Notifications -->
  <?php if(isset($_GET['success'])): ?>
  <script>
  Swal.fire({toast:true,position:'top-end',icon:'success',title:'Module Added Successfully!',showConfirmButton:false,timer:2000});
  </script>
  <?php endif; ?>

  <?php if(isset($_GET['updated'])): ?>
  <script>
  Swal.fire({toast:true,position:'top-end',icon:'success',title:'Module Updated Successfully!',showConfirmButton:false,timer:2000});
  </script>
  <?php endif; ?>

  <?php if(isset($_GET['deleted'])): ?>
  <script>
  Swal.fire({toast:true,position:'top-end',icon:'success',title:'Module Deleted Successfully!',showConfirmButton:false,timer:2000});
  </script>
  <?php endif; ?>
</body>
</html>
