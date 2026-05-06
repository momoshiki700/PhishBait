<?php
session_start();
include 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'student') {
  exit("Unauthorized");
}

$student_id = $_SESSION['user_id'];
$email_id = intval($_POST['email_id'] ?? 0);

if ($email_id <= 0) exit("Invalid email ID");

// Check if already answered or previewed
$check = $conn->prepare("SELECT choice FROM simulation_attempts WHERE users_id=? AND email_id=?");
$check->bind_param("ii", $student_id, $email_id);
$check->execute();
$check->bind_result($choice);
$check->fetch();
$check->close();

// Only insert if not answered yet
if (!$choice) {
  $choice = 'ignore';
  $is_correct = 0;
  $marks = 1;

  $stmt = $conn->prepare("INSERT INTO simulation_attempts (users_id, email_id, choice, is_correct, marks, attempted_at) VALUES (?, ?, ?, ?, ?, NOW())");
  $stmt->bind_param("iisii", $student_id, $email_id, $choice, $is_correct, $marks);
  $stmt->execute();
  $stmt->close();
}

echo "ok";
