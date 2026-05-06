<?php
session_start();
include 'db.php';

// ✅ Ensure only admin access
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
  header("Location: login.php");
  exit();
}

// ✅ Get and validate module ID
$id = $_GET['id'] ?? null;

if ($id) {
  // Delete module (related data removed via ON DELETE CASCADE if FK set)
  $stmt = $conn->prepare("DELETE FROM modules WHERE modules_id = ?");
  $stmt->bind_param("i", $id);

  if ($stmt->execute()) {
    header("Location: admin_modules.php?deleted=1");
    exit();
  } else {
    echo "Error deleting module: " . htmlspecialchars($conn->error);
  }
  $stmt->close();
} else {
  header("Location: admin_modules.php");
  exit();
}
?>
