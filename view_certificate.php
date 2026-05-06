<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
  header("Location: login.php");
  exit();
}

$cert_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// Fetch certificate info
$sql = $conn->prepare("
  SELECT c.issue_date, c.certificate_code, m.title AS module_title, u.name
  FROM certificates c
  JOIN modules m ON c.modules_id = m.modules_id
  JOIN users u ON c.users_id = u.users_id
  WHERE c.certificates_id = ? AND c.users_id = ?
");
$sql->bind_param('ii', $cert_id, $user_id);
$sql->execute();
$result = $sql->get_result();

if ($result->num_rows === 0) {
  echo "<script>alert('Certificate not found or unauthorized.');window.location='certificates.php';</script>";
  exit();
}

$cert = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Certificate - <?= htmlspecialchars($cert['module_title']); ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
  html, body {
    margin: 0;
    padding: 0;
    width: 100%;
    height: 100%;
    font-family: 'Times New Roman', serif;
    background: linear-gradient(135deg, #0077b6, #00b4d8);
    display: flex;
    align-items: center;
    justify-content: center;
  }

  /* --- Certificate container: exact A4 landscape --- */
  .certificate {
    width: 297mm;
    height: 210mm;
    background: url('assets/certificate_bg.jpg') no-repeat center center;
    background-size: cover;
    text-align: center;
    position: relative;
    color: #000;
    box-shadow: 0 10px 25px rgba(0,0,0,0.3);
  }

  /* --- Watermark --- */
  .watermark {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    opacity: 0.08;
    width: 500px;
    z-index: 0;
  }

  .certificate-content {
    position: relative;
    z-index: 10;
    padding: 30mm 25mm 20mm;
  }

  .certificate h1 {
    font-size: 34pt;
    font-weight: 700;
    color: #0a2472;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 5mm;
  }

  .certificate h2 {
    font-size: 16pt;
    color: #333;
    margin-bottom: 10mm;
  }

  .name {
    font-size: 28pt;
    font-weight: bold;
    text-transform: uppercase;
    margin-bottom: 6mm;
    color: #000;
  }

  .info-section {
    margin-top: 8mm;
  }

  .info {
    font-size: 12pt;
    color: #222;
    margin-bottom: 3mm;
  }

  .module {
    font-size: 14pt;
    color: #0a2472;
    font-weight: 600;
    margin: 4mm 0 6mm;
  }

  /* --- Signatures --- */
  .footer {
    position: absolute;
    bottom: 25mm;
    left: 0;
    width: 100%;
    display: flex;
    justify-content: space-evenly;
    align-items: flex-end;
  }

  .footer div {
    text-align: center;
    width: 40%;
  }

  .footer .line {
    border-top: 1px solid #000;
    width: 65mm;
    margin: 0 auto 2mm;
  }

  .admin-sign {
    width: 45mm;
    height: auto;
    margin-bottom: 2mm;
  }

  /* --- Print button --- */
  .btn-print {
    position: fixed;
    bottom: 25px;
    left: 50%;
    transform: translateX(-50%);
    background: linear-gradient(90deg, #0077b6, #00b4d8);
    color: #fff;
    border: none;
    padding: 12px 30px;
    font-size: 15px;
    font-weight: 600;
    border-radius: 50px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.25);
    transition: all 0.3s ease;
    z-index: 20;
  }
  .btn-print:hover {
    transform: translate(-50%, -3px);
    background: linear-gradient(90deg, #00b4d8, #0077b6);
  }

  /* --- Perfect print scaling --- */
  @media print {
    @page {
      size: A4 landscape;
      margin: 0;
    }
    html, body {
      width: 297mm;
      height: 210mm;
      margin: 0;
      background: none;
      display: block;
    }
    body {
      -webkit-print-color-adjust: exact !important;
      print-color-adjust: exact !important;
    }
    .certificate {
      width: 297mm;
      height: 210mm;
      background: url('assets/certificate_bg.jpg') no-repeat center center !important;
      background-size: cover !important;
      box-shadow: none;
      page-break-inside: avoid;
    }
    .btn-print { display: none; }
    .watermark { opacity: 0.12; }
  }
</style>
</head>
<body>

<div class="certificate">
  <img src="assets/logo.png" alt="Watermark" class="watermark">

  <div class="certificate-content">
    <h1>Certificate of Completion</h1>
    <h2>This is to certify that</h2>

    <div class="name"><?= htmlspecialchars($cert['name']); ?></div>

    <div class="info-section">
      <p class="info">has successfully completed the training module</p>
      <div class="module">“<?= htmlspecialchars($cert['module_title']); ?>”</div>
      <p class="info">Issued on <?= htmlspecialchars($cert['issue_date']); ?></p>
      <p class="info">Certificate Code: <strong><?= htmlspecialchars($cert['certificate_code']); ?></strong></p>
    </div>
  </div>

  <div class="footer">
    <div>
      <img src="assets/admin_sign.png" alt="Admin Signature" class="admin-sign">
      <div class="line"></div>
      <p><strong>Administrator / Supervisor</strong></p>
      <p style="font-size:11pt; color:#555;">PhishBait Cyber Awareness Program</p>
    </div>
    <div>
      <div style="height:10mm;"></div>
      <div class="line"></div>
      <p><strong><?= htmlspecialchars($cert['name']); ?></strong></p>
      <p style="font-size:11pt; color:#555;">Participant</p>
    </div>
  </div>
</div>

<button class="btn-print" onclick="window.print()">🖨️ Print / Save as PDF</button>

</body>
</html>
