<?php
session_start();
include 'db.php';
require_once __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

/* =======================================================
   ✅ Admin-only access
======================================================= */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  header("Location: login.php");
  exit();
}

/* =======================================================
   🧾 Create Spreadsheet
======================================================= */
$spreadsheet = new Spreadsheet();

/* =======================================================
   🧠 SHEET 1 — FRAUD SCANNER LOGS
======================================================= */
$sheet1 = $spreadsheet->getActiveSheet();
$sheet1->setTitle("Scanner Logs");

// --- Title ---
$sheet1->mergeCells('A1:G1');
$sheet1->setCellValue('A1', 'PhishBait – Email Scanner Logs Report');
$sheet1->getStyle('A1')->getFont()->setBold(true)->setSize(16);
$sheet1->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet1->setCellValue('A3', 'Generated: ' . date('Y-m-d H:i:s'));
$sheet1->getStyle('A3')->getFont()->setItalic(true);

// --- Headers ---
$headers = ['ID', 'Student', 'Subject', 'Sender', 'Result', 'Confidence (%)', 'Scanned At'];
$sheet1->fromArray($headers, null, 'A5');

$sheet1->getStyle('A5:G5')->getFont()->setBold(true);
$sheet1->getStyle('A5:G5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet1->getStyle('A5:G5')->getFill()
  ->setFillType(Fill::FILL_SOLID)
  ->getStartColor()->setARGB('0077b6');
$sheet1->getStyle('A5:G5')->getFont()->getColor()->setARGB(Color::COLOR_WHITE);

/* =======================================================
   🧮 DATA FETCHING
======================================================= */
$sql = "
  SELECT l.scanner_id, u.name AS student, l.subject, l.sender, l.result, l.confidence, l.scanned_at
  FROM scanner_logs l
  JOIN users u ON l.users_id = u.users_id
  ORDER BY l.scanned_at DESC
";
$result = $conn->query($sql);

$row = 6;
if ($result && $result->num_rows > 0) {
  while ($r = $result->fetch_assoc()) {
    // ✅ Always force text type to avoid formula parsing errors
    $sheet1->setCellValueExplicit("A$row", $r['scanner_id'], DataType::TYPE_STRING);
    $sheet1->setCellValueExplicit("B$row", $r['student'], DataType::TYPE_STRING);
    $sheet1->setCellValueExplicit("C$row", $r['subject'], DataType::TYPE_STRING);
    $sheet1->setCellValueExplicit("D$row", $r['sender'], DataType::TYPE_STRING);
    $sheet1->setCellValueExplicit("E$row", ucfirst($r['result']), DataType::TYPE_STRING);
    $sheet1->setCellValueExplicit("F$row", $r['confidence'] . '%', DataType::TYPE_STRING);
    $sheet1->setCellValueExplicit("G$row", $r['scanned_at'], DataType::TYPE_STRING);
    $row++;
  }
} else {
  $sheet1->setCellValue("A6", "No scanner logs found.");
  $sheet1->mergeCells("A6:G6");
  $sheet1->getStyle("A6")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
}

/* =======================================================
   🎨 STYLING
======================================================= */
foreach (range('A', 'G') as $col) {
  $sheet1->getColumnDimension($col)->setAutoSize(true);
}
$sheet1->getStyle("A5:G" . ($row - 1))
  ->getBorders()->getAllBorders()
  ->setBorderStyle(Border::BORDER_THIN);

/* =======================================================
   🧩 SHEET 2 — SUMMARY BY RESULT TYPE
======================================================= */
$sheet2 = $spreadsheet->createSheet();
$sheet2->setTitle("Summary by Result");

$sheet2->setCellValue('A1', 'PhishBait – Result Type Summary');
$sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(14);

$sheet2->fromArray(['Result Type', 'Total Count'], null, 'A3');
$sheet2->getStyle('A3:B3')->getFont()->setBold(true);
$sheet2->getStyle('A3:B3')->getFill()->setFillType(Fill::FILL_SOLID)
  ->getStartColor()->setARGB('E3F2FD');

$q = $conn->query("SELECT result, COUNT(*) AS total FROM scanner_logs GROUP BY result ORDER BY total DESC");
$row2 = 4;
if ($q && $q->num_rows > 0) {
  while ($r = $q->fetch_assoc()) {
    $sheet2->setCellValueExplicit("A$row2", ucfirst($r['result']), DataType::TYPE_STRING);
    $sheet2->setCellValueExplicit("B$row2", $r['total'], DataType::TYPE_STRING);
    $row2++;
  }
} else {
  $sheet2->setCellValue('A4', 'No data available.');
}
$sheet2->getStyle("A3:B" . ($row2 - 1))
  ->getBorders()->getAllBorders()
  ->setBorderStyle(Border::BORDER_THIN);
foreach (range('A', 'B') as $col) $sheet2->getColumnDimension($col)->setAutoSize(true);

/* =======================================================
   🧩 SHEET 3 — TOP STUDENTS BY SCAN ACTIVITY
======================================================= */
$sheet3 = $spreadsheet->createSheet();
$sheet3->setTitle("Top Students");

$sheet3->setCellValue('A1', 'Top Students by Scan Count');
$sheet3->getStyle('A1')->getFont()->setBold(true)->setSize(14);

$sheet3->fromArray(['Student', 'Total Scans', 'Avg Confidence (%)'], null, 'A3');
$sheet3->getStyle('A3:C3')->getFont()->setBold(true);
$sheet3->getStyle('A3:C3')->getFill()->setFillType(Fill::FILL_SOLID)
  ->getStartColor()->setARGB('C8E6C9');

$q3 = $conn->query("
  SELECT u.name AS student, COUNT(*) AS total_scans, ROUND(AVG(confidence),1) AS avg_conf
  FROM scanner_logs l
  JOIN users u ON l.users_id = u.users_id
  GROUP BY u.name
  ORDER BY total_scans DESC
  LIMIT 10
");
$row3 = 4;
if ($q3 && $q3->num_rows > 0) {
  while ($r = $q3->fetch_assoc()) {
    $sheet3->setCellValueExplicit("A$row3", $r['student'], DataType::TYPE_STRING);
    $sheet3->setCellValueExplicit("B$row3", $r['total_scans'], DataType::TYPE_STRING);
    $sheet3->setCellValueExplicit("C$row3", $r['avg_conf'], DataType::TYPE_STRING);
    $row3++;
  }
} else {
  $sheet3->setCellValue("A4", "No scan data available");
}
$sheet3->getStyle("A3:C" . ($row3 - 1))
  ->getBorders()->getAllBorders()
  ->setBorderStyle(Border::BORDER_THIN);
foreach (range('A', 'C') as $col) $sheet3->getColumnDimension($col)->setAutoSize(true);

/* =======================================================
   💾 EXPORT FILE
======================================================= */
$filename = "PhishBait_Scanner_Report_" . date('Ymd_His') . ".xlsx";
while (ob_get_level()) ob_end_clean();
header_remove();

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$filename\"");
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();
?>
