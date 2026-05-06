<?php
session_start();
include 'db.php';

// ✅ Ensure only admin can access
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
  header("Location: login.php");
  exit();
}

// ✅ Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_verify($_POST['csrf_token'] ?? null);

  $title = trim($_POST['title']);
  $description = trim($_POST['description']);
  $difficulty = $_POST['difficulty'] ?? 'Medium';
  $is_active = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;

  // ✅ Validate inputs
  if (empty($title) || empty($description)) {
    header("Location: admin_modules.php?error=empty_fields");
    exit();
  }

  // ✅ Insert new module
  $stmt = $conn->prepare("
    INSERT INTO modules (title, description, difficulty, is_active, created_at)
    VALUES (?, ?, ?, ?, NOW())
  ");
  $stmt->bind_param("sssi", $title, $description, $difficulty, $is_active);

  if ($stmt->execute()) {
    header("Location: admin_modules.php?success=1");
    exit();
  } else {
    echo "<p style='color:red;'>Error adding module: " . htmlspecialchars($conn->error) . "</p>";
  }

  $stmt->close();
}
?>
