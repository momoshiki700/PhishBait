<?php
require('fpdf186/fpdf.php');
include 'db.php';

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetFont('Arial','B',16);
$pdf->Cell(0,10,'PhishBait - Fraud Scanner Logs',0,1,'C');
$pdf->Ln(5);

$pdf->SetFont('Arial','B',12);
$pdf->Cell(10,10,'#',1);
$pdf->Cell(40,10,'Student',1);
$pdf->Cell(60,10,'Subject',1);
$pdf->Cell(50,10,'Sender',1);
$pdf->Cell(25,10,'Result',1);
$pdf->Cell(25,10,'Confidence',1);
$pdf->Cell(45,10,'Scanned At',1);
$pdf->Ln();

$pdf->SetFont('Arial','',10);
$result = $conn->query("SELECT l.scanner_id, u.name, l.subject, l.sender, l.result, l.confidence, l.scanned_at 
                        FROM scanner_logs l JOIN users u ON l.users_id=u.users_id ORDER BY l.scanned_at DESC");
while($row = $result->fetch_assoc()){
  $pdf->Cell(10,8,$row['scanner_id'],1);
  $pdf->Cell(40,8,substr($row['name'],0,20),1);
  $pdf->Cell(60,8,substr($row['subject'],0,35),1);
  $pdf->Cell(50,8,substr($row['sender'],0,35),1);
  $pdf->Cell(25,8,ucfirst($row['result']),1);
  $pdf->Cell(25,8,$row['confidence'].'%',1);
  $pdf->Cell(45,8,$row['scanned_at'],1);
  $pdf->Ln();
}

$pdf->Output('D', 'Fraud_Scanner_Logs.pdf');
?>
