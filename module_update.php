<?php
session_start();
include 'db.php';

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
  header("Location: login.php");
  exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
  csrf_verify($_POST['csrf_token'] ?? null);

  $id          = (int)($_POST['modules_id'] ?? 0);
  $title       = trim($_POST['title'] ?? '');
  $description = trim($_POST['description'] ?? '');
  $difficulty  = $_POST['difficulty'] ?? 'Medium';
  $is_active   = (int)($_POST['is_active'] ?? 1);

  $stmt = $conn->prepare("UPDATE modules SET title=?, description=?, difficulty=?, is_active=? WHERE modules_id=?");
  $stmt->bind_param("sssii", $title, $description, $difficulty, $is_active, $id);

  if($stmt->execute()){
    header("Location: admin_modules.php?updated=1");
  } else {
    echo "Error updating module: " . $conn->error;
  }
  $stmt->close();
  exit();
}
?>
