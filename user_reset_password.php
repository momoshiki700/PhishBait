<?php
session_start();
include 'db.php';

// ✅ Only allow admins
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
  header("Location: login.php");
  exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $userId  = intval($_POST['user_id'] ?? 0);
  $newPass = trim($_POST['new_password'] ?? '');

  // 🔒 Validate inputs
  if ($userId <= 0 || empty($newPass)) {
    header("Location: admin_manage_users.php?error=missing_fields");
    exit();
  }

  // ✅ Strong password validation
  $uppercase    = preg_match('@[A-Z]@', $newPass);
  $lowercase    = preg_match('@[a-z]@', $newPass);
  $number       = preg_match('@[0-9]@', $newPass);
  $specialChars = preg_match('@[^\w]@', $newPass);

  if (strlen($newPass) < 8 || !$uppercase || !$lowercase || !$number || !$specialChars) {
    header("Location: admin_manage_users.php?error=weak_password");
    exit();
  }

  // ✅ Hash password
  $hashedPassword = password_hash($newPass, PASSWORD_BCRYPT);

  // ✅ Update user password
  $stmt = $conn->prepare("UPDATE users SET password = ? WHERE users_id = ?");
  $stmt->bind_param("si", $hashedPassword, $userId);

  if ($stmt->execute()) {
    header("Location: admin_manage_users.php?reset");
    exit();
  } else {
    header("Location: admin_manage_users.php?error=reset_failed");
    exit();
  }

  $stmt->close();
  $conn->close();
}
?>
