<?php
session_start();
include 'db.php';

// ✅ Ensure only admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
  header("Location: login.php");
  exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $lessonId      = intval($_POST['lesson_id']);
  $questionText  = trim($_POST['question_text']);
  $explanation   = trim($_POST['explanation'] ?? '');
  $points        = intval($_POST['points'] ?? 1);
  $questionType  = $_POST['question_type'] ?? 'multiple_choice';
  $options       = $_POST['options'] ?? [];
  $correctIndex  = isset($_POST['correctOption']) ? intval($_POST['correctOption']) : -1;
  $correctIndexes = $_POST['correctOptions'] ?? []; // For multiple_select
  $fillAnswer    = trim($_POST['fill_answer'] ?? '');

  // ✅ Validation
  if (empty($lessonId) || empty($questionText)) {
    header("Location: admin_quiz.php?lesson_id=$lessonId&error=empty_fields");
    exit();
  }

  // ✅ Insert question into quiz_questions
  $stmt = $conn->prepare("
    INSERT INTO quiz_questions (modules_id, question_text, explanation, points, question_type)
    VALUES (?, ?, ?, ?, ?)
  ");
  $stmt->bind_param("issis", $lessonId, $questionText, $explanation, $points, $questionType);
  $stmt->execute();
  $quizId = $stmt->insert_id;
  $stmt->close();

  // ✅ Handle each question type
  if ($questionType === 'multiple_choice' || $questionType === 'true_false') {
    // single correct
    $stmtOpt = $conn->prepare("
      INSERT INTO quiz_options (question_id, option_text, is_correct)
      VALUES (?, ?, ?)
    ");
    foreach ($options as $index => $optText) {
      $optText = trim($optText);
      if (!empty($optText)) {
        $isCorrect = ($index == $correctIndex) ? 1 : 0;
        $stmtOpt->bind_param("isi", $quizId, $optText, $isCorrect);
        $stmtOpt->execute();
      }
    }
    $stmtOpt->close();
  }

  elseif ($questionType === 'multiple_select') {
    // multiple correct
    $stmtOpt = $conn->prepare("
      INSERT INTO quiz_options (question_id, option_text, is_correct)
      VALUES (?, ?, ?)
    ");
    foreach ($options as $index => $optText) {
      $optText = trim($optText);
      if (!empty($optText)) {
        $isCorrect = in_array((string)$index, $correctIndexes) ? 1 : 0;
        $stmtOpt->bind_param("isi", $quizId, $optText, $isCorrect);
        $stmtOpt->execute();
      }
    }
    $stmtOpt->close();
  }

  elseif ($questionType === 'fill_in_blank') {
    // store one correct text answer
    if (!empty($fillAnswer)) {
      $stmtOpt = $conn->prepare("
        INSERT INTO quiz_options (question_id, option_text, is_correct)
        VALUES (?, ?, 1)
      ");
      $stmtOpt->bind_param("is", $quizId, $fillAnswer);
      $stmtOpt->execute();
      $stmtOpt->close();
    }
  }

  // ✅ Redirect
  header("Location: admin_quiz.php?lesson_id=$lessonId&success=1");
  exit();
}
?>
