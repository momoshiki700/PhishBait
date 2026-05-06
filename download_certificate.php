<?php
session_start();
require('fpdf/fpdf.php'); // make sure fpdf is installed and path is correct
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id'])) {
    die("Invalid request");
}

$cert_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// Fetch certificate details
$sql = $conn->prepare("
    SELECT c.issue_date, c.certificate_code, m.module_name, u.name
    FROM certificates c
    JOIN modules m ON c.modules_id = m.modules_id
    JOIN users u ON c.users_id = u.users_id
    WHERE c.certificates_id = ? AND c.users_id = ?
");
$sql->bind_param("ii", $cert_id, $user_id);
$sql->execute();
$result = $sql->get_result();

if ($result->num_rows == 0) {
    die("Certificate not found.");
}

$data = $result->fetch_assoc();

class PDF extends FPDF {
    function Header() {
        // Background image (A4 landscape)
        $this->Image('assets/certificate_bg.jpg', 0, 0, 297, 210);

        // Project logo (top-center)
        $this->Image('assets/logo.png', 125, 15, 45); 
        $this->Ln(35); // push content down after logo
    }

    function Footer() {
        // Optional: leave blank, signatures handled in body
    }
}

$pdf = new PDF('L','mm','A4');
$pdf->AddPage();

// Title
$pdf->SetFont('Times','B',34);
$pdf->SetTextColor(0,51,102); // dark blue
$pdf->Cell(0,20,'Certificate of Completion',0,1,'C');

// Subtitle
$pdf->SetFont('Times','I',16);
$pdf->SetTextColor(0,0,0);
$pdf->Cell(0,10,'This certificate is proudly presented to',0,1,'C');

// Student Name
$pdf->Ln(5);
$pdf->SetFont('Times','B',28);
$pdf->SetTextColor(0,0,0);
$pdf->Cell(0,15, strtoupper($data['name']),0,1,'C');

// Module info
$pdf->Ln(8);
$pdf->SetFont('Times','',18);
$pdf->SetTextColor(0,0,0);
$pdf->Cell(0,10,'for successfully completing the module',0,1,'C');

$pdf->Ln(5);
$pdf->SetFont('Times','B',22);
$pdf->SetTextColor(0,51,102);
$pdf->Cell(0,15, '"'.$data['module_name'].'"',0,1,'C');

// Issue Date & Certificate Code
$pdf->Ln(15);
$pdf->SetFont('Arial','',14);
$pdf->SetTextColor(0,0,0);
$pdf->Cell(0,10,'Issued on: '.$data['issue_date'],0,1,'C');
$pdf->Cell(0,10,'Certificate Code: '.$data['certificate_code'],0,1,'C');

// Signature Lines
$pdf->Ln(25);
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,10,'__________________________                      __________________________',0,1,'C');
$pdf->Cell(0,10,'Instructor / Admin Signature                                Student Signature',0,0,'C');

// Output PDF
$pdf->Output("D", "Certificate_".$data['certificate_code'].".pdf");
exit();
?>
