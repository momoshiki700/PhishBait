<?php
session_start();
include 'db.php';

// ✅ Ensure only admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
  header("Location: login.php");
  exit();
}

// ✅ Handle update form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $quizId        = intval($_POST['quiz_id']);
  $lessonId      = intval($_POST['lesson_id']);
  $question      = trim($_POST['question_text']);
  $explanation   = trim($_POST['explanation'] ?? '');
  $points        = intval($_POST['points']);
  $questionType  = $_POST['question_type'] ?? 'multiple_choice';
  $options       = $_POST['options'] ?? [];
  $correctIdx    = isset($_POST['correctOption']) ? intval($_POST['correctOption']) : -1;
  $correctIndexes = $_POST['correctOptions'] ?? []; // For multiple_select
  $fillAnswer    = trim($_POST['fill_answer'] ?? '');

  // 🧠 Validate fields
  if (empty($quizId) || empty($lessonId) || empty($question)) {
    header("Location: admin_quiz.php?lesson_id=$lessonId&error=empty_fields");
    exit();
  }

  // 🧩 Step 1: Update question info
  $stmt = $conn->prepare("
    UPDATE quiz_questions 
    SET question_text = ?, explanation = ?, points = ?, modules_id = ?, question_type = ?
    WHERE quiz_id = ?
  ");
  $stmt->bind_param("ssiisi", $question, $explanation, $points, $lessonId, $questionType, $quizId);
  $stmt->execute();
  $stmt->close();

  // 🧹 Step 2: Delete old options
  $del = $conn->prepare("DELETE FROM quiz_options WHERE question_id = ?");
  $del->bind_param("i", $quizId);
  $del->execute();
  $del->close();

  // 🧱 Step 3: Reinsert options based on question type
  if ($questionType === 'multiple_choice' || $questionType === 'true_false') {
    // single correct
    $stmtOpt = $conn->prepare("
      INSERT INTO quiz_options (question_id, option_text, is_correct)
      VALUES (?, ?, ?)
    ");
    foreach ($options as $i => $optText) {
      $optText = trim($optText);
      if (!empty($optText)) {
        $isCorrect = ($i == $correctIdx) ? 1 : 0;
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
    foreach ($options as $i => $optText) {
      $optText = trim($optText);
      if (!empty($optText)) {
        $isCorrect = in_array((string)$i, $correctIndexes) ? 1 : 0;
        $stmtOpt->bind_param("isi", $quizId, $optText, $isCorrect);
        $stmtOpt->execute();
      }
    }
    $stmtOpt->close();
  }

  elseif ($questionType === 'fill_in_blank') {
    // single correct fill answer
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

  // ✅ Redirect with success message
  header("Location: admin_quiz.php?lesson_id=$lessonId&updated=1");
  exit();
}
?>
