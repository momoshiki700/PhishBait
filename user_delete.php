<?php
session_start();
include 'db.php';

// ✅ Only allow admins
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
  header("Location: login.php");
  exit();
}

// ✅ Support both GET (SweetAlert redirect) and POST (form fallback)
$userId = $_GET['id'] ?? ($_POST['delete_id'] ?? null);
$userId = intval($userId);

if ($userId > 0) {
  // Prevent accidental self-deletion
  if ($userId == $_SESSION['user_id']) {
    header("Location: admin_manage_users.php?error=cannot_delete_self");
    exit();
  }

  // ✅ Delete user
  $stmt = $conn->prepare("DELETE FROM users WHERE users_id = ?");
  $stmt->bind_param("i", $userId);

  if ($stmt->execute()) {
    header("Location: admin_manage_users.php?deleted");
    exit();
  } else {
    header("Location: admin_manage_users.php?error=delete_failed");
    exit();
  }

  $stmt->close();
  $conn->close();
} else {
  header("Location: admin_manage_users.php?error=no_id");
  exit();
}
?>
