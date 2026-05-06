<?php
// =======================================================
// ✅ SAFE OUTPUT SETUP
// =======================================================
if (ob_get_level()) ob_end_clean();
ob_start();
ini_set('display_errors', 0);
error_reporting(0);

session_start();
include 'db.php';
require_once __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;

// =======================================================
// ✅ ADMIN ACCESS ONLY
// =======================================================
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  header("Location: login.php");
  exit();
}

// =======================================================
// 🧭 Scope detection
// =======================================================
$export_scope = $_POST['export_scope'] ?? 'system';
$student_id   = intval($_POST['student_id'] ?? 0);

// =======================================================
// 🧾 Create Spreadsheet
// =======================================================
$spreadsheet = new Spreadsheet();

/* =======================================================
   🧑 STUDENT EXPORT MODE
======================================================= */
if ($export_scope === 'student' && $student_id > 0) {
  // ✅ Student info
  $stmt = $conn->prepare("SELECT u.name, u.email, p.verified_status 
                          FROM users u
                          LEFT JOIN user_profiles p ON u.users_id = p.users_id
                          WHERE u.users_id = ?");
  $stmt->bind_param("i", $student_id);
  $stmt->execute();
  $student = $stmt->get_result()->fetch_assoc() ?: ['name'=>'Unknown','email'=>'-','verified_status'=>'Pending'];

  // ✅ Quiz stats
  $q = $conn->query("SELECT COUNT(*) AS total, SUM(is_correct) AS correct 
                     FROM quiz_attempt_details WHERE users_id=$student_id")->fetch_assoc();
  $quiz_score = ($q['total'] > 0) ? round(($q['correct'] / $q['total']) * 100, 1) : 0;

  // ✅ Simulation stats
  $s = $conn->query("SELECT COUNT(*) AS total, SUM(is_correct) AS correct, 
                            SUM(is_correct=1) AS caught, SUM(is_correct=0) AS mistakes
                     FROM simulation_attempts WHERE users_id=$student_id")->fetch_assoc();
  $simulation_score = ($s['total'] > 0) ? round(($s['correct'] / $s['total']) * 100, 1) : 0;
  $caught = (int)($s['caught'] ?? 0);
  $mistakes = (int)($s['mistakes'] ?? 0);
  $overall_score = round(($quiz_score + $simulation_score) / 2, 1);

  // ✅ SHEET 1 — Student Summary
  $sheet1 = $spreadsheet->getActiveSheet();
  $sheet1->setTitle("Student Overview");

  $sheet1->mergeCells('A1:D1');
  $sheet1->setCellValue('A1', "PhishBait – Student Awareness Report");
  $sheet1->getStyle('A1')->getFont()->setBold(true)->setSize(16);
  $sheet1->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

  $sheet1->setCellValue('A3', 'Generated: ' . date('Y-m-d H:i:s'));
  $sheet1->getStyle('A3')->getFont()->setItalic(true);

  $sheet1->fromArray([
    ['Field', 'Value'],
    ['Name', $student['name']],
    ['Email', $student['email']],
    ['Verified Status', $student['verified_status']],
    ['Quiz Score (%)', $quiz_score],
    ['Simulation Score (%)', $simulation_score],
    ['Overall Awareness (%)', $overall_score],
    ['Phishing Caught', $caught],
    ['Mistakes Made', $mistakes]
  ], null, 'A5');

  $sheet1->getStyle('A5:B13')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
  $sheet1->getStyle('A5:A13')->getFont()->setBold(true);
  foreach (range('A','D') as $col) $sheet1->getColumnDimension($col)->setAutoSize(true);

  // ✅ SHEET 2 — Simulation Inbox History
  $sheet2 = $spreadsheet->createSheet();
  $sheet2->setTitle("Simulation History");
  $sheet2->fromArray(['Date','Subject','Choice','Result'], null, 'A1');
  $sheet2->getStyle('A1:D1')->getFont()->setBold(true);
  $sheet2->getStyle('A1:D1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('BBDEFB');

  $sim = $conn->query("SELECT e.subject, sa.choice, sa.is_correct, sa.attempted_at 
                       FROM simulation_attempts sa
                       JOIN emails_simulation e ON sa.email_id = e.email_id
                       WHERE sa.users_id=$student_id ORDER BY sa.attempted_at DESC");
  $row=2;
  if ($sim && $sim->num_rows>0) {
    while($r=$sim->fetch_assoc()){
      $sheet2->setCellValue("A$row",$r['attempted_at']);
      $sheet2->setCellValue("B$row",$r['subject']);
      $sheet2->setCellValue("C$row",ucfirst($r['choice']));
      $sheet2->setCellValue("D$row",$r['is_correct']?'Correct':'Wrong');
      $row++;
    }
  } else {
    $sheet2->setCellValue("A2","No simulation data found");
  }
  foreach (range('A','D') as $col) $sheet2->getColumnDimension($col)->setAutoSize(true);
  $sheet2->getStyle("A1:D" . ($row-1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

  // ✅ SHEET 3 — Quiz Training History
  $sheet3 = $spreadsheet->createSheet();
  $sheet3->setTitle("Quiz History");
  $sheet3->fromArray(['Date','Question','Result'], null, 'A1');
  $sheet3->getStyle('A1:C1')->getFont()->setBold(true);
  $sheet3->getStyle('A1:C1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('C8E6C9');

  $quiz = $conn->query("SELECT q.question_text, a.is_correct, a.attempts_at 
                        FROM quiz_attempt_details a
                        JOIN quiz_questions q ON a.question_id = q.quiz_id
                        WHERE a.users_id=$student_id ORDER BY a.attempts_at DESC");
  $row=2;
  if ($quiz && $quiz->num_rows>0) {
    while($r=$quiz->fetch_assoc()){
      $sheet3->setCellValue("A$row",$r['attempts_at']);
      $sheet3->setCellValue("B$row",$r['question_text']);
      $sheet3->setCellValue("C$row",$r['is_correct']?'Correct':'Wrong');
      $row++;
    }
  } else {
    $sheet3->setCellValue("A2","No quiz data found");
  }
  foreach (range('A','C') as $col) $sheet3->getColumnDimension($col)->setAutoSize(true);
  $sheet3->getStyle("A1:C" . ($row-1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

  // ✅ Output Excel (Student Mode)
  $filename = "Student_Report_{$student_id}_" . date('Ymd') . ".xlsx";
  header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
  header("Content-Disposition: attachment; filename=\"$filename\"");
  header('Cache-Control: max-age=0');
  $writer = new Xlsx($spreadsheet);
  $writer->save('php://output');
  ob_end_flush();
  exit();
}

/* =======================================================
   🧮 SYSTEM-WIDE EXPORT (4 SHEETS)
======================================================= */
$sheet1 = $spreadsheet->getActiveSheet();
$sheet1->setTitle("Summary Overview");

// 🟦 SHEET 1 — SUMMARY OVERVIEW
$totalUsers = $conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'] ?? 0;
$qRow = $conn->query("SELECT COUNT(*) AS total, SUM(is_correct) AS correct FROM quiz_attempt_details")->fetch_assoc();
$quizScore = ($qRow['total'] > 0) ? round(($qRow['correct'] / $qRow['total']) * 100, 1) : 0;
$sRow = $conn->query("SELECT COUNT(*) AS total, SUM(is_correct) AS correct FROM simulation_attempts")->fetch_assoc();
$simScore = ($sRow['total'] > 0) ? round(($sRow['correct'] / $sRow['total']) * 100, 1) : 0;
$overallAwareness = round(($quizScore + $simScore) / 2, 1);
$pStats = $conn->query("SELECT SUM(is_correct=1) AS caught, SUM(is_correct=0) AS mistakes FROM simulation_attempts")->fetch_assoc();

$sheet1->mergeCells('A1:D1');
$sheet1->setCellValue('A1', 'PhishBait – System-Wide Awareness Report');
$sheet1->getStyle('A1')->getFont()->setBold(true)->setSize(16);
$sheet1->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet1->setCellValue('A3', 'Generated: ' . date('Y-m-d H:i:s'));
$sheet1->getStyle('A3')->getFont()->setItalic(true);
$sheet1->fromArray([
  ['Metric', 'Value'],
  ['Total Users', $totalUsers],
  ['Average Quiz Score (%)', $quizScore],
  ['Simulation Inbox Score (%)', $simScore],
  ['Overall Awareness (%)', $overallAwareness],
  ['Phishing Caught', (int)($pStats['caught'] ?? 0)],
  ['Total Mistakes', (int)($pStats['mistakes'] ?? 0)]
], NULL, 'A5');
$sheet1->getStyle('A5:B11')->getFont()->setBold(true);
$sheet1->getStyle('A5:B11')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
foreach (range('A','D') as $col) $sheet1->getColumnDimension($col)->setAutoSize(true);

// 🟩 SHEET 2 — AWARENESS TREND
$sheet2 = $spreadsheet->createSheet();
$sheet2->setTitle("Awareness Trend");
$sheet2->fromArray(['Week', 'Average Awareness (%)'], null, 'A3');
$sheet2->getStyle('A3:B3')->getFont()->setBold(true);
$sheet2->getStyle('A3:B3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('BBDEFB');

$q = $conn->query("
  SELECT DATE_FORMAT(a.date_label, '%Y-%u') AS week_label,
         ROUND(AVG(a.avg_score),1) AS avg_score
  FROM (
    SELECT YEARWEEK(attempts_at,1) AS week_no, DATE(attempts_at) AS date_label, AVG(is_correct)*100 AS avg_score
    FROM quiz_attempt_details GROUP BY YEARWEEK(attempts_at,1)
    UNION ALL
    SELECT YEARWEEK(attempted_at,1), DATE(attempted_at), AVG(is_correct)*100
    FROM simulation_attempts GROUP BY YEARWEEK(attempted_at,1)
  ) a
  GROUP BY YEARWEEK(a.date_label,1)
  ORDER BY YEARWEEK(a.date_label,1)
");
$row = 4;
if ($q && $q->num_rows > 0) {
  while ($r = $q->fetch_assoc()) {
    $sheet2->setCellValue("A$row", 'Week ' . substr($r['week_label'], -2));
    $sheet2->setCellValue("B$row", $r['avg_score']);
    $row++;
  }
} else {
  $sheet2->setCellValue('A4','No data available');
}
$sheet2->getStyle("A3:B" . ($row-1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
foreach (range('A','C') as $col) $sheet2->getColumnDimension($col)->setAutoSize(true);

// 🟥 SHEET 3 — MISTAKES BY MODULE
$sheet3 = $spreadsheet->createSheet();
$sheet3->setTitle("Mistakes by Module");
$sheet3->fromArray(['Module Title','Total Mistakes'],NULL,'A3');
$sheet3->getStyle('A3:B3')->getFont()->setBold(true);
$sheet3->getStyle('A3:B3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFC1C1');

$r3 = $conn->query("
  SELECT m.title, SUM(CASE WHEN d.is_correct = 0 THEN 1 ELSE 0 END) AS mistakes
  FROM quiz_attempt_details d
  JOIN quiz_questions q ON d.question_id=q.quiz_id
  JOIN modules m ON q.modules_id=m.modules_id
  GROUP BY m.title ORDER BY mistakes DESC
");
$row = 4;
if ($r3 && $r3->num_rows > 0) {
  while ($r = $r3->fetch_assoc()) {
    $sheet3->setCellValue("A$row",$r['title']);
    $sheet3->setCellValue("B$row",$r['mistakes']);
    $row++;
  }
} else {
  $sheet3->setCellValue('A4','No data available');
}
$sheet3->getStyle("A3:B" . ($row-1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
foreach (range('A','B') as $col) $sheet3->getColumnDimension($col)->setAutoSize(true);

// 🟨 SHEET 4 — TOP VS LOW MODULES
$sheet4 = $spreadsheet->createSheet();
$sheet4->setTitle("Top vs Low Modules");
$sheet4->fromArray(['Module','Top Awareness (%)','Low Awareness (%)'],NULL,'A3');
$sheet4->getStyle('A3:C3')->getFont()->setBold(true);
$sheet4->getStyle('A3:C3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('C8E6C9');

$r4 = $conn->query("
  SELECT m.title,
         ROUND(AVG(CASE WHEN d.is_correct = 1 THEN 1 ELSE 0 END)*100,1) AS avg_score
  FROM quiz_attempt_details d
  JOIN quiz_questions q ON d.question_id=q.quiz_id
  JOIN modules m ON q.modules_id=m.modules_id
  GROUP BY m.title ORDER BY avg_score DESC LIMIT 6
");
$row = 4;
if ($r4 && $r4->num_rows > 0) {
  while ($r = $r4->fetch_assoc()) {
    $sheet4->setCellValue("A$row",$r['title']);
    $sheet4->setCellValue("B$row",$r['avg_score']);
    $sheet4->setCellValue("C$row",100 - $r['avg_score']);
    $row++;
  }
} else {
  $sheet4->setCellValue('A4','No data available');
}
$sheet4->getStyle("A3:C" . ($row-1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
foreach (range('A','C') as $col) $sheet4->getColumnDimension($col)->setAutoSize(true);

// ✅ Output Excel (System-Wide)
$filename = "PhishBait_Admin_Report_" . date('Ymd') . ".xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$filename\"");
header('Cache-Control: max-age=0');
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
ob_end_flush();
exit();
?>
