<?php
session_start();
include 'db.php';

$certificate = null;
$sweetType = $sweetMsg = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $code = trim($_POST['code']);
  
  if (!empty($code)) {
    $stmt = $conn->prepare("
      SELECT c.certificate_code, c.issue_date, u.name, m.title AS module_title
      FROM certificates c
      JOIN users u ON c.users_id = u.users_id
      JOIN modules m ON c.modules_id = m.modules_id
      WHERE c.certificate_code = ?
      LIMIT 1
    ");
    $stmt->bind_param("s", $code);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
      $certificate = $result->fetch_assoc();
      $sweetType = "success";
      $sweetMsg  = "✅ Certificate verified successfully!";
    } else {
      $sweetType = "error";
      $sweetMsg  = "❌ Certificate not found. Please check the code and try again.";
    }
  } else {
    $sweetType = "warning";
    $sweetMsg  = "⚠️ Please enter a certificate code.";
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Verify Certificate | PhishBait</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
  body {
    background: linear-gradient(135deg, #0077b6, #00b4d8, #48cae4, #0096c7);
    background-size: 400% 400%;
    animation: gradientMove 12s ease infinite;
    min-height: 100vh;
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-family: 'Segoe UI', sans-serif;
  }
  @keyframes gradientMove {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
  }
  .verify-box {
    background: #fff;
    color: #000;
    border-radius: 1rem;
    padding: 40px;
    width: 100%;
    max-width: 600px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.3);
    animation: fadeIn 0.8s ease-in;
  }
  @keyframes fadeIn {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
  }
  .btn-primary {
    background-color: #0077b6;
    border: none;
    transition: transform 0.2s, box-shadow 0.3s;
  }
  .btn-primary:hover {
    background-color: #0096c7;
    transform: scale(1.05);
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
  }
  .verified {
    background: #e0ffe0;
    border-left: 5px solid #28a745;
    padding: 20px;
    border-radius: 10px;
  }
  .copy-btn {
    background: none;
    border: none;
    color: #0077b6;
    font-weight: bold;
    cursor: pointer;
    transition: transform 0.2s;
  }
  .copy-btn:hover {
    transform: scale(1.1);
    color: #005f8a;
  }
</style>
</head>
<body>

<div class="verify-box text-center">
  <h2 class="fw-bold mb-3"><i class="bi bi-patch-check-fill text-primary"></i> Verify Certificate</h2>
  <p class="text-muted mb-4">Enter the unique certificate code to confirm its authenticity.</p>

  <form method="POST" class="mb-4">
    <div class="input-group">
      <input type="text" name="code" class="form-control form-control-lg" placeholder="Enter Certificate Code"
             value="<?= isset($_POST['code']) ? htmlspecialchars($_POST['code']) : '' ?>" required>
      <button class="btn btn-primary btn-lg" type="submit"><i class="bi bi-search"></i> Verify</button>
    </div>
  </form>

  <?php if ($certificate): ?>
    <div class="verified mt-3 text-start">
      <h5 class="text-success fw-bold mb-2"><i class="bi bi-check-circle-fill"></i> Verified Certificate</h5>
      <p><strong>Holder:</strong> <?= htmlspecialchars($certificate['name']); ?></p>
      <p><strong>Module:</strong> <?= htmlspecialchars($certificate['module_title']); ?></p>
      <p><strong>Issue Date:</strong> <?= htmlspecialchars($certificate['issue_date']); ?></p>
      <p>
        <strong>Certificate Code:</strong> 
        <span id="certCode"><?= htmlspecialchars($certificate['certificate_code']); ?></span>
        <button type="button" class="copy-btn" id="copyBtn" title="Copy Code">
          <i class="bi bi-clipboard"></i>
        </button>
      </p>
    </div>
  <?php endif; ?>

  <a href="index.php" class="btn btn-outline-secondary mt-4"><i class="bi bi-arrow-left"></i> Back to Home</a>
</div>

<!-- ✅ SweetAlert2 Feedback -->
<?php if (!empty($sweetMsg)): ?>
<script>
  document.addEventListener('DOMContentLoaded', () => {
    Swal.fire({
      icon: '<?= $sweetType ?>',
      title: '<?= addslashes($sweetMsg) ?>',
      confirmButtonColor: '#0077b6',
      background: '#fff',
      color: '#000',
      timer: 2500,
      timerProgressBar: true
    });
  });
</script>
<?php endif; ?>

<!-- ✅ Copy Code Button with SweetAlert -->
<script>
  const copyBtn = document.getElementById('copyBtn');
  if (copyBtn) {
    copyBtn.addEventListener('click', () => {
      const codeText = document.getElementById('certCode').innerText.trim();
      navigator.clipboard.writeText(codeText).then(() => {
        Swal.fire({
          icon: 'success',
          title: 'Copied!',
          text: 'Certificate code copied to clipboard.',
          timer: 1500,
          showConfirmButton: false,
          background: '#fff',
          color: '#000'
        });
      });
    });
  }
</script>

</body>
</html>
