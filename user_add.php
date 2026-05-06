<?php
session_start();
include 'db.php';

// ✅ Only allow admins
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
  header("Location: login.php");
  exit();
}

// ✅ Process Add Admin form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['addAdmin'])) {
  $name     = trim($_POST['name'] ?? '');
  $email    = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
  $role     = "admin";

  // 🧠 Validate basic input
  if (empty($name) || empty($email) || empty($password)) {
    header("Location: admin_manage_users.php?error=missing_fields");
    exit();
  }

  // ✅ Strong password validation
  $uppercase    = preg_match('@[A-Z]@', $password);
  $lowercase    = preg_match('@[a-z]@', $password);
  $number       = preg_match('@[0-9]@', $password);
  $specialChars = preg_match('@[^\w]@', $password);

  if (strlen($password) < 8 || !$uppercase || !$lowercase || !$number || !$specialChars) {
    header("Location: admin_manage_users.php?error=weak_password");
    exit();
  }

  // ✅ Check duplicate email
  $check = $conn->prepare("SELECT users_id FROM users WHERE email = ?");
  $check->bind_param("s", $email);
  $check->execute();
  $check->store_result();

  if ($check->num_rows > 0) {
    header("Location: admin_manage_users.php?error=email_exists");
    $check->close();
    $conn->close();
    exit();
  }
  $check->close();

  // ✅ Hash password securely
  $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

  // ✅ Insert new admin record
  $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())");
  $stmt->bind_param("ssss", $name, $email, $hashedPassword, $role);

  if ($stmt->execute()) {
    header("Location: admin_manage_users.php?success=added");
  } else {
    header("Location: admin_manage_users.php?error=add_failed");
  }

  $stmt->close();
  $conn->close();
  exit();
} else {
  // 🚫 Direct access without form submission
  header("Location: admin_manage_users.php");
  exit();
}
?>
