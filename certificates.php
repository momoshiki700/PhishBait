<?php
$page = 'certificates';
session_start();
include 'db.php';

// ✅ Ensure only logged-in students can access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
  header("Location: login.php");
  exit();
}

$user_id = $_SESSION['user_id'];

// ✅ Fetch certificates
$sql = $conn->prepare("
  SELECT c.certificates_id, c.issue_date, c.certificate_code, m.title AS module_title
  FROM certificates c
  JOIN modules m ON c.modules_id = m.modules_id
  WHERE c.users_id = ?
");
$sql->bind_param("i", $user_id);
$sql->execute();
$result = $sql->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>My Certificates</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(135deg, #0077b6, #00b4d8);
      min-height: 100vh;
      animation: fadeInBody 1s ease-in;
    }
    @keyframes fadeInBody { from { opacity: 0; } to { opacity: 1; } }

    .container { animation: slideUp 0.8s ease-out; }
    @keyframes slideUp { from { transform: translateY(40px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

    table {
      background: #fff;
      border-radius: 0.75rem;
      overflow: hidden;
      box-shadow: 0 6px 15px rgba(0,0,0,0.2);
      animation: fadeInTable 1s ease-in;
    }
    @keyframes fadeInTable { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

    .table tbody tr { transition: background 0.3s; }
    .table tbody tr:hover { background: #f1faff; }

    .alert { animation: fadeInAlert 0.7s ease-in; }
    @keyframes fadeInAlert { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

    .btn {
      font-weight: 600;
      border-radius: 50px;
      transition: all 0.25s ease;
    }
    .btn:hover { transform: scale(1.05); box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2); }

    .btn-primary {
      background: linear-gradient(90deg, #0077b6, #00b4d8);
      border: none;
    }
    .btn-primary:hover { background: linear-gradient(90deg, #00b4d8, #0077b6); color: #fff; }

    .btn-success {
      background: linear-gradient(90deg, #198754, #28a745);
      border: none;
    }
    .btn-success:hover { background: linear-gradient(90deg, #28a745, #198754); color: #fff; }

    @media (max-width: 576px) {
      .btn-sm { width: 100%; margin-bottom: 8px; }
    }
  </style>
</head>
<body>

  <?php include 'navbar_student.php'; ?>

  <div class="container my-5">
    <h2 class="mb-4 text-white">
      <i class="bi bi-award-fill me-2"></i>My Certificates
    </h2>

    <?php if ($result->num_rows > 0): ?>
      <table class="table table-bordered table-striped align-middle">
        <thead class="table-dark">
          <tr>
            <th><i class="bi bi-journal-text me-1"></i>Module</th>
            <th><i class="bi bi-calendar-date me-1"></i>Issue Date</th>
            <th><i class="bi bi-upc-scan me-1"></i>Certificate Code</th>
            <th><i class="bi bi-gear-fill me-1"></i>Action</th>
          </tr>
        </thead>
        <tbody>
        <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($row['module_title']) ?></td>
            <td><?= htmlspecialchars($row['issue_date']) ?></td>
            <td><?= htmlspecialchars($row['certificate_code']) ?></td>
            <td>
              <a href="view_certificate.php?id=<?= $row['certificates_id'] ?>" class="btn btn-primary btn-sm me-1">
                <i class="bi bi-eye-fill me-1"></i>View
              </a>
              <a href="download_certificate.php?id=<?= $row['certificates_id'] ?>" class="btn btn-success btn-sm">
                <i class="bi bi-download me-1"></i>Download
              </a>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    <?php else: ?>
      <div class="alert alert-info text-center">
        <i class="bi bi-info-circle-fill me-1"></i>You don’t have any certificates yet. Complete modules to earn one.
      </div>
    <?php endif; ?>
  </div>

</body>
</html>
