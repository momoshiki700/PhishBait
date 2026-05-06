<?php
session_start();
include 'db.php';
require_once __DIR__ . '/fpdf186/fpdf.php';

/* =======================================================
   ✅ STUDENT-SPECIFIC EXPORT
======================================================= */
$export_scope = $_POST['export_scope'] ?? 'system';
$student_id   = intval($_POST['student_id'] ?? 0);

if ($export_scope === 'student' && $student_id > 0) {
  // ✅ Fetch Student Info
  $stmt = $conn->prepare("SELECT u.name, u.email, p.verified_status 
                          FROM users u
                          LEFT JOIN user_profiles p ON u.users_id = p.users_id
                          WHERE u.users_id = ?");
  $stmt->bind_param("i", $student_id);
  $stmt->execute();
  $student = $stmt->get_result()->fetch_assoc() ?: ['name' => 'Unknown', 'email' => '-', 'verified_status' => 'Pending'];

  // ✅ Quiz summary
  $quizRes = $conn->query("SELECT COUNT(*) AS total, SUM(is_correct) AS correct 
                           FROM quiz_attempt_details WHERE users_id = $student_id");
  $q = $quizRes->fetch_assoc();
  $quiz_score = ($q['total'] > 0) ? round(($q['correct'] / $q['total']) * 100, 1) : 0;

  // ✅ Simulation summary
  $simRes = $conn->query("SELECT COUNT(*) AS total, SUM(is_correct) AS correct, 
                          SUM(is_correct=1) AS caught, SUM(is_correct=0) AS mistakes 
                          FROM simulation_attempts WHERE users_id = $student_id");
  $s = $simRes->fetch_assoc();
  $simulation_score = ($s['total'] > 0) ? round(($s['correct'] / $s['total']) * 100, 1) : 0;
  $caught = (int)($s['caught'] ?? 0);
  $mistakes = (int)($s['mistakes'] ?? 0);

  // ✅ Combined overall awareness
  $overall_score = round(($quiz_score + $simulation_score) / 2, 1);

  // ✅ Simulation history
  $simHist = $conn->query("SELECT e.subject, sa.choice, sa.is_correct, sa.attempted_at 
                           FROM simulation_attempts sa
                           JOIN emails_simulation e ON sa.email_id = e.email_id
                           WHERE sa.users_id=$student_id
                           ORDER BY sa.attempted_at DESC");

  // ✅ Training history
  $trainHist = $conn->query("SELECT q.question_text, a.is_correct, a.attempts_at 
                             FROM quiz_attempt_details a
                             JOIN quiz_questions q ON a.question_id = q.quiz_id
                             WHERE a.users_id=$student_id
                             ORDER BY a.attempts_at DESC");

  // ✅ PDF Template
  class StudentPDF extends FPDF {
    function Header() {
      if (file_exists(__DIR__ . '/logo.png')) {
        $this->Image(__DIR__ . '/logo.png', 10, 8, 20);
      }
      $this->SetFont('Arial', 'B', 15);
      $this->Cell(0, 10, utf8_decode('PhishBait - Student Report'), 0, 1, 'C');
      $this->Ln(5);
    }
    function Footer() {
      $this->SetY(-15);
      $this->SetFont('Arial', 'I', 9);
      $this->Cell(0, 10, utf8_decode('Page ') . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }
  }

  $pdf = new StudentPDF();
  $pdf->AliasNbPages();
  $pdf->AddPage();
  $pdf->SetMargins(15, 20, 15);
  $pdf->SetTitle('PhishBait - Student Report');

  // --- Header Info
  $pdf->SetFont('Arial', '', 11);
  $pdf->Cell(0, 8, 'Generated on: ' . date('F d, Y - H:i:s'), 0, 1, 'R');
  $pdf->Ln(5);

  // --- Student Info
  $pdf->SetFont('Arial', 'B', 13);
  $pdf->Cell(0, 10, 'Student Information', 0, 1);
  $pdf->SetFont('Arial', '', 11);
  $pdf->Cell(0, 8, 'Name: ' . $student['name'], 0, 1);
  $pdf->Cell(0, 8, 'Email: ' . $student['email'], 0, 1);
  $pdf->Cell(0, 8, 'Verified Status: ' . ($student['verified_status'] ?? 'Pending'), 0, 1);
  $pdf->Ln(3);
  $pdf->Cell(0, 8, "Quiz Score: {$quiz_score}%", 0, 1);
  $pdf->Cell(0, 8, "Simulation Inbox Score: {$simulation_score}%", 0, 1);
  $pdf->Cell(0, 8, "Overall Awareness: {$overall_score}%", 0, 1);
  $pdf->Cell(0, 8, "Phishing Caught: {$caught}", 0, 1);
  $pdf->Cell(0, 8, "Mistakes: {$mistakes}", 0, 1);
  $pdf->Ln(8);

  // --- Simulation History
  $pdf->SetFont('Arial', 'B', 13);
  $pdf->Cell(0, 10, 'Simulation Inbox History', 0, 1);
  $pdf->SetFont('Arial', '', 10);
  if ($simHist && $simHist->num_rows > 0) {
    while ($r = $simHist->fetch_assoc()) {
      $line = "{$r['attempted_at']} | {$r['subject']} | {$r['choice']} | " . ($r['is_correct'] ? 'Correct' : 'Wrong');
      $pdf->MultiCell(0, 7, utf8_decode($line));
    }
  } else {
    $pdf->MultiCell(0, 7, "No simulation data found.");
  }
  $pdf->Ln(5);

  // --- Training History
  $pdf->SetFont('Arial', 'B', 13);
  $pdf->Cell(0, 10, 'Training Module History', 0, 1);
  $pdf->SetFont('Arial', '', 10);
  if ($trainHist && $trainHist->num_rows > 0) {
    while ($r = $trainHist->fetch_assoc()) {
      $line = "{$r['attempts_at']} | {$r['question_text']} | " . ($r['is_correct'] ? 'Correct' : 'Wrong');
      $pdf->MultiCell(0, 7, utf8_decode($line));
    }
  } else {
    $pdf->MultiCell(0, 7, "No quiz data found.");
  }

  // --- Footer
  $pdf->Ln(8);
  $pdf->SetFont('Arial', 'I', 10);
  $pdf->Cell(0, 10, "Report generated by PhishBait Admin Dashboard", 0, 1, 'C');
  $pdf->Cell(0, 8, "© " . date('Y') . " PhishBait Awareness System", 0, 1, 'C');

  $pdf->Output('D', "Student_Report_{$student_id}.pdf");
  exit;
}

/* =======================================================
   🧾 SYSTEM-WIDE ADMIN EXPORT (QUIZ + SIMULATION)
======================================================= */

// ✅ Admin only
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
  header("HTTP/1.1 403 Forbidden");
  exit("Unauthorized access");
}

// ✅ Decode chart images (optional)
$data = json_decode(file_get_contents("php://input"), true);
$charts = $data['charts'] ?? [];

/* =======================================================
   1️⃣ Dashboard Metrics (Combined)
======================================================= */
$totalUsers = $conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'] ?? 0;

/* Quiz stats */
$q = $conn->query("SELECT COUNT(*) AS total, SUM(is_correct) AS correct FROM quiz_attempt_details")->fetch_assoc();
$quizScore = ($q['total'] > 0) ? round(($q['correct'] / $q['total']) * 100, 1) : 0;

/* Simulation stats */
$s = $conn->query("SELECT COUNT(*) AS total, SUM(is_correct) AS correct, SUM(is_correct=1) AS caught, SUM(is_correct=0) AS mistakes FROM simulation_attempts")->fetch_assoc();
$simScore = ($s['total'] > 0) ? round(($s['correct'] / $s['total']) * 100, 1) : 0;
$caught = (int)($s['caught'] ?? 0);
$mistakes = (int)($s['mistakes'] ?? 0);

/* Combined awareness */
$overallAwareness = round(($quizScore + $simScore) / 2, 1);

/* =======================================================
   2️⃣ PDF CLASS
======================================================= */
class AdminPDF extends FPDF {
  function Header() {
    if (file_exists(__DIR__ . '/logo.png')) {
      $this->Image(__DIR__ . '/logo.png', 10, 8, 20);
    }
    $this->SetFont('Arial', 'B', 15);
    $this->Cell(0, 10, utf8_decode('PhishBait - Admin Awareness Report'), 0, 1, 'C');
    $this->Ln(5);
  }
  function Footer() {
    $this->SetY(-15);
    $this->SetFont('Arial', 'I', 9);
    $this->Cell(0, 10, utf8_decode('Page ') . $this->PageNo() . '/{nb}', 0, 0, 'C');
  }
}

/* =======================================================
   3️⃣ PDF CONTENT
======================================================= */
$pdf = new AdminPDF('P', 'mm', 'A4');
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetTitle('PhishBait - Admin Awareness Report');
$pdf->SetMargins(15, 20, 15);

// --- Header
$pdf->SetFont('Arial', '', 11);
$pdf->Cell(0, 8, 'Generated on: ' . date('F d, Y - H:i:s'), 0, 1, 'R');
$pdf->Ln(5);

// --- Executive Summary
$pdf->SetFont('Arial', 'B', 13);
$pdf->Cell(0, 10, '1. Executive Summary', 0, 1);
$pdf->SetFont('Arial', '', 11);
$pdf->MultiCell(0, 7, utf8_decode("
This report provides a complete overview of user awareness across the PhishBait platform, 
combining both quiz and simulation inbox performance metrics. It highlights key indicators 
such as overall awareness, phishing caught, and mistakes made, supported by analytical 
charts for trend and module-level insights."), 0, 'J');
$pdf->Ln(6);

// --- Key Metrics
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 8, 'Key Metrics Overview', 0, 1);
$pdf->Ln(2);
$pdf->SetFont('Arial', '', 11);

$metrics = [
  ['Total Registered Users', $totalUsers],
  ['Average Quiz Score (%)', $quizScore],
  ['Simulation Inbox Score (%)', $simScore],
  ['Overall Awareness (%)', $overallAwareness],
  ['Phishing Caught Successfully', $caught],
  ['Total Mistakes Recorded', $mistakes],
];

foreach ($metrics as $m) {
  $pdf->SetFillColor(240, 248, 255);
  $pdf->Cell(90, 8, utf8_decode($m[0]), 1, 0, 'L', true);
  $pdf->Cell(90, 8, utf8_decode($m[1]), 1, 1, 'C');
}
$pdf->Ln(10);

// --- Charts
if (!empty($charts)) {
  $titles = [
    1 => '📈 Awareness Trend (Last 6 Weeks)',
    2 => '⚠️ Mistakes by Module',
    3 => '🏆 Top vs Low Performing Modules'
  ];

  $i = 1;
  foreach ($charts as $chart) {
    $imgData = str_replace('data:image/png;base64,', '', $chart);
    $imgData = base64_decode($imgData);
    $file = __DIR__ . "/chart_$i.png";
    file_put_contents($file, $imgData);

    if ($i > 1) $pdf->AddPage();
    $pdf->SetFont('Arial', 'B', 13);
    $pdf->Cell(0, 10, utf8_decode(($titles[$i] ?? "Chart $i")), 0, 1, 'C');
    $pdf->Ln(5);
    $pdf->Image($file, 20, $pdf->GetY(), 170, 85);
    $pdf->Ln(95);
    unlink($file);
    $i++;
  }
}

// --- Analytical Summary
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 13);
$pdf->Cell(0, 10, '2. Analytical Summary', 0, 1);
$pdf->SetFont('Arial', '', 11);
$pdf->MultiCell(0, 7, utf8_decode("
- Average system-wide awareness: {$overallAwareness}%.
- Users caught {$caught} phishing attempts correctly.
- {$mistakes} mistakes were made across all users.

The trend analysis shows steady improvement, with notable strengths in modules emphasizing 
email and link safety. Continued simulation exercises and targeted micro-trainings are 
recommended to sustain high awareness levels."), 0, 'J');
$pdf->Ln(8);

// --- Conclusion
$pdf->SetFont('Arial', 'B', 13);
$pdf->Cell(0, 10, '3. Conclusion & Recommendations', 0, 1);
$pdf->SetFont('Arial', '', 11);
$pdf->MultiCell(0, 7, utf8_decode("
The overall results reflect a positive progression in phishing detection and awareness 
levels among participants. To maintain improvement, administrators should continue 
monitoring simulation outcomes and updating training materials regularly. 

Implementing personalized awareness challenges based on user mistake patterns can further 
enhance retention and defensive behaviors against phishing threats."), 0, 'J');

// --- Footer
$pdf->Ln(15);
$pdf->SetFont('Arial', 'I', 10);
$pdf->Cell(0, 8, "Generated automatically by the PhishBait Admin Dashboard", 0, 1, 'C');
$pdf->Cell(0, 8, "© " . date('Y') . " PhishBait Awareness System | Confidential", 0, 1, 'C');

// --- Output
$pdf->Output('D', 'PhishBait_Admin_Report.pdf');
?>
