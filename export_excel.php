<?php
session_start();
require_once __DIR__ . '/vendor/autoload.php';
include 'db.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;

// ✅ Ensure login
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit('Unauthorized');
}

$user_id = (int)$_SESSION['user_id'];

/* --------------------------------
   🧩 Fetch Student Info
---------------------------------*/
$stmt = $conn->prepare("SELECT name FROM users WHERE users_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc()['name'] ?? 'Student';
$stmt->close();

/* --------------------------------
   🧩 Quiz Score
---------------------------------*/
$stmtQuiz = $conn->prepare("
  SELECT COUNT(*) AS total_attempts, SUM(is_correct) AS correct_attempts
  FROM quiz_attempt_details
  WHERE users_id = ?
");
$stmtQuiz->bind_param("i", $user_id);
$stmtQuiz->execute();
$q = $stmtQuiz->get_result()->fetch_assoc();
$stmtQuiz->close();

$total_quiz = (int)($q['total_attempts'] ?? 0);
$correct_quiz = (int)($q['correct_attempts'] ?? 0);
$quiz_score = $total_quiz > 0 ? round(($correct_quiz / $total_quiz) * 100) : 0;

/* --------------------------------
   🧩 Simulation Inbox Accuracy
---------------------------------*/
$stmtSim = $conn->prepare("
  SELECT COUNT(*) AS total_actions,
         SUM(CASE WHEN is_correct=1 THEN 1 ELSE 0 END) AS correct_actions
  FROM simulation_attempts
  WHERE users_id = ?
");
$stmtSim->bind_param("i", $user_id);
$stmtSim->execute();
$s = $stmtSim->get_result()->fetch_assoc();
$stmtSim->close();

$total_actions = (int)($s['total_actions'] ?? 0);
$correct_actions = (int)($s['correct_actions'] ?? 0);
$simulation_score = $total_actions > 0 ? round(($correct_actions / $total_actions) * 100) : 0;

/* --------------------------------
   🧩 Overall Awareness
---------------------------------*/
$overall_awareness = (int) round(($quiz_score + $simulation_score) / 2);

/* --------------------------------
   🧩 Total Simulation Count
---------------------------------*/
$stmtCount = $conn->prepare("SELECT COUNT(*) AS c FROM simulation_attempts WHERE users_id = ?");
$stmtCount->bind_param("i", $user_id);
$stmtCount->execute();
$total_simulations = (int)($stmtCount->get_result()->fetch_assoc()['c'] ?? 0);
$stmtCount->close();

/* --------------------------------
   🧾 Create Spreadsheet
---------------------------------*/
$spreadsheet = new Spreadsheet();

/* --------------------------------
   🟩 Sheet 1 — Summary Overview
---------------------------------*/
$summarySheet = $spreadsheet->getActiveSheet();
$summarySheet->setTitle("Summary");

// Header
$summarySheet->mergeCells('A1:D1');
$summarySheet->setCellValue('A1', 'PhishBait - Awareness Report');
$summarySheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
$summarySheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Meta & Summary
$summarySheet->setCellValue('A3', "Student: $user");
$summarySheet->setCellValue('A4', "Generated: " . date('Y-m-d H:i:s'));
$summarySheet->setCellValue('A6', 'Overall Awareness');
$summarySheet->setCellValue('B6', "$overall_awareness%");
$summarySheet->setCellValue('A7', 'Quiz Score');
$summarySheet->setCellValue('B7', "$quiz_score%");
$summarySheet->setCellValue('A8', 'Simulation Inbox Score');
$summarySheet->setCellValue('B8', "$simulation_score%");
$summarySheet->setCellValue('A9', 'Total Simulation Inbox Activity');
$summarySheet->setCellValue('B9', $total_simulations);

// Style
$summarySheet->getStyle('A6:A9')->getFont()->setBold(true);
foreach (range('A','D') as $col) $summarySheet->getColumnDimension($col)->setAutoSize(true);

/* --------------------------------
   🟨 Sheet 2 — Quiz Attempts
---------------------------------*/
$quizSheet = $spreadsheet->createSheet();
$quizSheet->setTitle("Quiz Attempts");

// Header row
$headers = ['Date', 'Question', 'Option', 'Result', 'Module'];
$quizSheet->fromArray($headers, null, 'A1');

// Header style
$quizSheet->getStyle('A1:E1')->applyFromArray([
  'font' => ['bold' => true, 'color' => ['argb' => Color::COLOR_WHITE]],
  'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => '0077b6']],
  'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
]);

// Fetch quiz attempts
$stmtAttempts = $conn->prepare("
  SELECT d.attempts_at, q.question_text, o.option_text, d.is_correct, m.title AS module
  FROM quiz_attempt_details d
  JOIN quiz_questions q ON d.question_id=q.quiz_id
  JOIN quiz_options o ON d.options_id=o.options_id
  JOIN modules m ON q.modules_id=m.modules_id
  WHERE d.users_id = ?
  ORDER BY d.attempts_at DESC
  LIMIT 100
");
$stmtAttempts->bind_param("i", $user_id);
$stmtAttempts->execute();
$result = $stmtAttempts->get_result();

$row = 2;
while ($r = $result->fetch_assoc()) {
  $quizSheet->setCellValue("A$row", $r['attempts_at']);
  $quizSheet->setCellValue("B$row", $r['question_text']);
  $quizSheet->setCellValue("C$row", $r['option_text']);
  $quizSheet->setCellValue("D$row", $r['is_correct'] ? '✅ Correct' : '❌ Wrong');
  $quizSheet->setCellValue("E$row", $r['module']);
  $row++;
}
$stmtAttempts->close();

// Border, autosize, zebra
$quizSheet->getStyle("A1:E" . ($row-1))
  ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)
  ->setColor(new Color('000000'));
foreach (range('A','E') as $col) $quizSheet->getColumnDimension($col)->setAutoSize(true);
for ($i=2;$i<$row;$i++){ if($i%2==0){ $quizSheet->getStyle("A$i:E$i")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('E0F7FA'); }}

/* --------------------------------
   🟦 Sheet 3 — Simulation Inbox Logs
---------------------------------*/
$simSheet = $spreadsheet->createSheet();
$simSheet->setTitle("Simulation Inbox Logs");

$headers = ['Date', 'Email ID', 'Choice', 'Result', 'Marks'];
$simSheet->fromArray($headers, null, 'A1');
$simSheet->getStyle('A1:E1')->applyFromArray([
  'font' => ['bold' => true, 'color' => ['argb' => Color::COLOR_WHITE]],
  'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => '00b4d8']],
  'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
]);

// Fetch simulation logs
$stmtSimLog = $conn->prepare("
  SELECT attempted_at, email_id, choice, is_correct, marks
  FROM simulation_attempts
  WHERE users_id = ?
  ORDER BY attempted_at DESC
  LIMIT 100
");
$stmtSimLog->bind_param("i", $user_id);
$stmtSimLog->execute();
$resLogs = $stmtSimLog->get_result();

$row = 2;
while ($log = $resLogs->fetch_assoc()) {
  $simSheet->setCellValue("A$row", $log['attempted_at']);
  $simSheet->setCellValue("B$row", '#' . $log['email_id']);
  $simSheet->setCellValue("C$row", ucfirst($log['choice']));
  $simSheet->setCellValue("D$row", $log['is_correct'] ? '✅ Correct' : '❌ Wrong');
  $simSheet->setCellValue("E$row", $log['marks']);
  $row++;
}
$stmtSimLog->close();

// Border, autosize, zebra
$simSheet->getStyle("A1:E" . ($row-1))
  ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)
  ->setColor(new Color('000000'));
foreach (range('A','E') as $col) $simSheet->getColumnDimension($col)->setAutoSize(true);
for ($i=2;$i<$row;$i++){ if($i%2==0){ $simSheet->getStyle("A$i:E$i")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('E8F9FD'); }}

/* --------------------------------
   🧾 Output to Browser
---------------------------------*/
$filename = "PhishBait_Report_{$user_id}_" . date('Ymd') . ".xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$filename\"");
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();
?>
