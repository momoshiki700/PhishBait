<?php 
$page = 'admin_emails'; 
session_start();
include 'db.php';

// Only allow admins
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
  header("Location: login.php"); 
  exit();
}

$redirect = "";

// --- Handle Create Email ---
if (isset($_POST['create_email'])) {
  $subject     = trim($_POST['subject']);
  $sender      = trim($_POST['sender']);
  $body        = trim($_POST['body']);
  $is_phishing = isset($_POST['is_phishing']) ? 1 : 0;

  // Handle attachment upload
  $attachment = "";
  if (!empty($_FILES['attachment']['name'])) {
    $allowedExt = ['pdf', 'txt', 'jpg', 'jpeg', 'png', 'eml'];
    $fileExt = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));

    if (in_array($fileExt, $allowedExt)) {
      $filename = time() . "_" . basename($_FILES['attachment']['name']); 
      $targetPath = "uploads/" . $filename;
      if (move_uploaded_file($_FILES['attachment']['tmp_name'], $targetPath)) {
        $attachment = $filename;
      }
    } else {
      header("Location: admin_emails.php?error=filetype");
      exit();
    }
  }

  $stmt = $conn->prepare("INSERT INTO emails_simulation (subject, sender, body, attachment, is_phishing, is_read, created_at) 
                          VALUES (?, ?, ?, ?, ?, 0, NOW())");
  $stmt->bind_param("ssssi", $subject, $sender, $body, $attachment, $is_phishing);

  if ($stmt->execute()) {
    header("Location: admin_emails.php?success=created");
    exit();
  } else {
    header("Location: admin_emails.php?error=createfail");
    exit();
  }
  $stmt->close();
}

// --- Handle Edit Email ---
if (isset($_POST['edit_email'])) {
  $email_id    = $_POST['email_id'];
  $subject     = trim($_POST['subject']);
  $sender      = trim($_POST['sender']);
  $body        = trim($_POST['body']);
  $is_phishing = isset($_POST['is_phishing']) ? 1 : 0;
  $attachment  = $_POST['existing_attachment'];

  // Remove attachment
  if (isset($_POST['remove_attachment']) && $_POST['remove_attachment'] == "1") {
    if (!empty($attachment) && file_exists("uploads/" . $attachment)) {
      unlink("uploads/" . $attachment);
    }
    $attachment = "";
  }
  // Upload new attachment
  elseif (!empty($_FILES['attachment']['name'])) {
    $allowedExt = ['pdf', 'txt', 'jpg', 'jpeg', 'png', 'eml'];
    $fileExt = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));

    if (in_array($fileExt, $allowedExt)) {
      $filename = time() . "_" . basename($_FILES['attachment']['name']); 
      $targetPath = "uploads/" . $filename;
      if (move_uploaded_file($_FILES['attachment']['tmp_name'], $targetPath)) {
        if (!empty($attachment) && file_exists("uploads/" . $attachment)) {
          unlink("uploads/" . $attachment);
        }
        $attachment = $filename;
      }
    } else {
      header("Location: admin_emails.php?error=filetype");
      exit();
    }
  }

  $stmt = $conn->prepare("UPDATE emails_simulation 
                          SET subject=?, sender=?, body=?, attachment=?, is_phishing=? 
                          WHERE email_id=?");
  $stmt->bind_param("ssssii", $subject, $sender, $body, $attachment, $is_phishing, $email_id);

  if ($stmt->execute()) {
    header("Location: admin_emails.php?success=updated");
    exit();
  } else {
    header("Location: admin_emails.php?error=updatefail");
    exit();
  }
  $stmt->close();
}

// --- Handle Delete ---
if (isset($_GET['delete'])) {
  $email_id = intval($_GET['delete']);
  $stmt = $conn->prepare("SELECT attachment FROM emails_simulation WHERE email_id = ?");
  $stmt->bind_param("i", $email_id);
  $stmt->execute();
  $stmt->bind_result($attachment);
  $stmt->fetch();
  $stmt->close();

  $stmt = $conn->prepare("DELETE FROM emails_simulation WHERE email_id = ?");
  $stmt->bind_param("i", $email_id);
  if ($stmt->execute()) {
    if (!empty($attachment) && file_exists("uploads/" . $attachment)) {
      unlink("uploads/" . $attachment);
    }
    header("Location: admin_emails.php?success=deleted");
    exit();
  } else {
    header("Location: admin_emails.php?error=deletefail");
    exit();
  }
}

// Fetch emails
$emails = [];
$sql = "SELECT * FROM emails_simulation ORDER BY email_id DESC";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $emails[] = $row;
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PhishBait - Manage Simulation Emails</title>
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
      border-radius: 1rem;
      box-shadow: 0 6px 15px rgba(0,0,0,0.2);
      animation: slideUp 0.8s ease-out;
      background: #fff;
      transition: transform 0.3s, box-shadow 0.3s;
    }
    .card:hover { transform: translateY(-4px); box-shadow: 0 12px 20px rgba(0,0,0,0.25); }

    .table-container { max-height: 400px; overflow-y: auto; animation: fadeInTable 0.9s ease-in; }
    .table-hover tbody tr:hover { background: #f1faff; }

    .btn { transition: transform 0.2s, box-shadow 0.3s; }
    .btn:hover { transform: scale(1.05); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }

    .action-buttons {
      display: flex; flex-wrap: wrap; gap: 6px; justify-content: center;
    }
    .action-buttons .btn { flex: 1 1 auto; min-width: 90px; }
  </style>
</head>
<body>

  <?php include 'navbar_admin.php'; ?>

  <div class="container my-4">
    <h2 class="text-white"><i class="bi bi-envelope-fill me-2"></i>Manage Simulation Emails</h2>
    <p class="text-light">Admins can create, edit, or delete phishing/genuine emails for training.</p>

    <!-- Create New Email -->
    <div class="card p-4 mb-4">
      <h5><i class="bi bi-envelope-plus-fill me-2 text-primary"></i>Create New Simulation Email</h5>
      <form method="post" enctype="multipart/form-data">
        <div class="mb-3">
          <label class="form-label"><i class="bi bi-chat-square-text me-1"></i>Subject</label>
          <input type="text" class="form-control" name="subject" required>
        </div>
        <div class="mb-3">
          <label class="form-label"><i class="bi bi-person-circle me-1"></i>Sender</label>
          <input type="text" class="form-control" name="sender" required>
        </div>
        <div class="mb-3">
          <label class="form-label"><i class="bi bi-body-text me-1"></i>Body</label>
          <textarea class="form-control" name="body" rows="6" required></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label"><i class="bi bi-paperclip me-1"></i>Attachment</label>
          <input type="file" class="form-control" name="attachment">
        </div>
        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" name="is_phishing" id="is_phishing">
          <label class="form-check-label" for="is_phishing"><i class="bi bi-exclamation-triangle-fill text-danger me-1"></i>Mark as Phishing Email</label>
        </div>
        <button type="submit" name="create_email" class="btn btn-primary">
          <i class="bi bi-save-fill me-1"></i>Create Email
        </button>
      </form>
    </div>

    <!-- Existing Emails -->
    <div class="card p-3">
      <h5><i class="bi bi-inbox-fill me-2 text-success"></i>Existing Simulation Emails</h5>
      <div class="table-container">
        <table class="table table-hover align-middle">
          <thead class="table-light">
            <tr>
              <th>No.</th>
              <th><i class="bi bi-chat-left-text me-1"></i>Subject</th>
              <th><i class="bi bi-person-fill me-1"></i>Sender</th>
              <th><i class="bi bi-shield-exclamation me-1"></i>Phishing?</th>
              <th><i class="bi bi-paperclip me-1"></i>Attachment</th>
              <th><i class="bi bi-calendar-date me-1"></i>Created At</th>
              <th class="text-center"><i class="bi bi-gear me-1"></i>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($emails)): ?>
              <?php foreach($emails as $email): ?>
                <tr class="<?= $email['is_phishing'] ? 'table-danger' : 'table-success'; ?>">
                  <td><?= $email['email_id']; ?></td>
                  <td><?= htmlspecialchars($email['subject']); ?></td>
                  <td><?= htmlspecialchars($email['sender']); ?></td>
                  <td><?= $email['is_phishing'] ? "<span class='badge bg-danger'><i class='bi bi-exclamation-octagon me-1'></i>Phishing</span>" : "<span class='badge bg-success'><i class='bi bi-shield-check me-1'></i>Safe</span>"; ?></td>
                  <td><?= $email['attachment'] ? "<a href='uploads/{$email['attachment']}' target='_blank'><i class='bi bi-paperclip'></i> View</a>" : "-"; ?></td>
                  <td><?= date("Y-m-d H:i", strtotime($email['created_at'])); ?></td>
                  <td>
                    <div class="action-buttons">
                      <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editModal<?= $email['email_id']; ?>">
                        <i class="bi bi-pencil-square me-1"></i>Edit
                      </button>
                      <button class="btn btn-sm btn-outline-danger delete-btn" data-id="<?= $email['email_id']; ?>">
                        <i class="bi bi-trash3-fill me-1"></i>Delete
                      </button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="7" class="text-center text-muted"><i class="bi bi-envelope-slash me-1"></i>No emails yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Edit Modals -->
  <?php foreach($emails as $email): ?>
    <div class="modal fade" id="editModal<?= $email['email_id']; ?>" tabindex="-1">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <form method="post" enctype="multipart/form-data">
            <div class="modal-header">
              <h5 class="modal-title"><i class="bi bi-pencil-square me-2 text-warning"></i>Edit Email</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <input type="hidden" name="email_id" value="<?= $email['email_id']; ?>">
              <input type="hidden" name="existing_attachment" value="<?= $email['attachment']; ?>">
              <div class="mb-3">
                <label class="form-label"><i class="bi bi-chat-square-text me-1"></i>Subject</label>
                <input type="text" class="form-control" name="subject" value="<?= htmlspecialchars($email['subject']); ?>" required>
              </div>
              <div class="mb-3">
                <label class="form-label"><i class="bi bi-person-circle me-1"></i>Sender</label>
                <input type="text" class="form-control" name="sender" value="<?= htmlspecialchars($email['sender']); ?>" required>
              </div>
              <div class="mb-3">
                <label class="form-label"><i class="bi bi-body-text me-1"></i>Body</label>
                <textarea class="form-control" name="body" rows="6" required><?= htmlspecialchars($email['body']); ?></textarea>
              </div>
              <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="is_phishing" <?= $email['is_phishing'] ? 'checked' : ''; ?>>
                <label class="form-check-label"><i class="bi bi-exclamation-triangle-fill text-danger me-1"></i>Mark as Phishing Email</label>
              </div>
            </div>
            <div class="modal-footer">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remove_attachment" value="1">
                <label class="form-check-label text-danger"><i class="bi bi-x-circle-fill me-1"></i>Remove existing attachment</label>
              </div>
              <button type="submit" name="edit_email" class="btn btn-primary">
                <i class="bi bi-save-fill me-1"></i>Save Changes
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
    
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <script>
    // 🗑️ Delete Confirmation
    document.querySelectorAll('.delete-btn').forEach(button => {
      button.addEventListener('click', function() {
        const emailId = this.getAttribute('data-id');
        Swal.fire({
          title: 'Delete Email?',
          text: "This email will be permanently deleted.",
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#d33',
          cancelButtonColor: '#3085d6',
          confirmButtonText: 'Yes, delete it!',
          cancelButtonText: 'Cancel'
        }).then((result) => {
          if (result.isConfirmed) {
            window.location.href = `admin_emails.php?delete=${emailId}`;
          }
        });
      });
    });

    // ✅ Toasts
    <?php if(isset($_GET['success']) && $_GET['success'] == 'created'): ?>
      Swal.fire({toast:true,position:'top-end',icon:'success',title:'Email Created Successfully!',showConfirmButton:false,timer:2000});
    <?php elseif(isset($_GET['success']) && $_GET['success'] == 'updated'): ?>
      Swal.fire({toast:true,position:'top-end',icon:'success',title:'Email Updated Successfully!',showConfirmButton:false,timer:2000});
    <?php elseif(isset($_GET['success']) && $_GET['success'] == 'deleted'): ?>
      Swal.fire({toast:true,position:'top-end',icon:'success',title:'Email Deleted Successfully!',showConfirmButton:false,timer:2000});
    <?php elseif(isset($_GET['error'])): ?>
      Swal.fire({toast:true,position:'top-end',icon:'error',title:'Action Failed!',showConfirmButton:false,timer:2000});
    <?php endif; ?>
  </script>
</body>
</html>
