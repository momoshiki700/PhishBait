<?php
session_start();
include 'db.php';

// ✅ Ensure only admin can delete
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
  header("Location: login.php");
  exit();
}

// ✅ Get parameters
$quizId   = isset($_GET['quiz_id']) ? intval($_GET['quiz_id']) : 0;
$lessonId = isset($_GET['lesson_id']) ? intval($_GET['lesson_id']) : 0;

// ✅ Validate input
if ($quizId <= 0 || $lessonId <= 0) {
  header("Location: admin_quiz.php?lesson_id=$lessonId");
  exit();
}

// 🧹 Step 1: Delete all options related to this question
$stmt1 = $conn->prepare("DELETE FROM quiz_options WHERE question_id = ?");
$stmt1->bind_param("i", $quizId);
$stmt1->execute();
$stmt1->close();

// 🗑️ Step 2: Delete the question itself
$stmt2 = $conn->prepare("DELETE FROM quiz_questions WHERE quiz_id = ?");
$stmt2->bind_param("i", $quizId);
$stmt2->execute();
$stmt2->close();

// ✅ Redirect with SweetAlert toast trigger
header("Location: admin_quiz.php?lesson_id=$lessonId&deleted=1");
exit();
?>
