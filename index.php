<?php 
// index.php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PhishBait - Stay Aware, Stay Safe</title>

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <!-- SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <style>
    /* ========== GLOBAL STYLES ========== */
    body {
      font-family: 'Segoe UI', sans-serif;
      background-color: #f4f8fb;
      margin: 0;
      padding: 0;
      color: #212529;
      transition: background 1s ease, color 1s ease;
    }

    /* ========== HERO SECTION ========== */
    .hero {
      background: linear-gradient(270deg, #0077b6, #00b4d8, #48cae4, #90e0ef);
      background-size: 800% 800%;
      animation: heroGradient 15s ease infinite;
      color: #fff;
      text-align: center;
      padding: 100px 20px;
      transition: background 1s ease;
    }

    @keyframes heroGradient {
      0% { background-position: 0% 50%; }
      50% { background-position: 100% 50%; }
      100% { background-position: 0% 50%; }
    }

    .hero img {
      max-width: 120px;
      margin-bottom: 20px;
      animation: fadeIn 1.5s ease-in-out;
      transition: filter 0.8s ease;
    }

    .hero h1 {
      font-weight: 700;
      animation: slideUp 1s ease-out;
    }

    .hero p.lead {
      font-size: 1.25rem;
      margin-bottom: 1.5rem;
      animation: fadeIn 1.5s ease-in-out;
    }

    @keyframes slideUp {
      from { transform: translateY(40px); opacity: 0; }
      to { transform: translateY(0); opacity: 1; }
    }

    @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
    }

    /* ========== BUTTONS ========== */
    .btn-orange {
      background-color: #ff6f00;
      color: #fff;
      border: none;
      transition: background-color 0.3s, transform 0.2s, box-shadow 0.3s;
    }

    .btn-orange:hover {
      background-color: #e65100;
      transform: scale(1.05);
      color: #fff;
      box-shadow: 0 4px 10px rgba(255, 111, 0, 0.4);
    }

    /* ✅ Unified Action Buttons */
    .action-buttons {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 15px;
      margin-top: 25px;
    }
    .action-buttons .btn {
      flex: 1 1 auto;
      min-width: 180px;
      transition: transform 0.2s, box-shadow 0.3s;
    }
    .action-buttons .btn:hover {
      transform: scale(1.05);
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    }

    /* ========== FEATURES SECTION ========== */
    .features {
      padding: 60px 20px;
    }

    .feature-card {
      border: none;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      background: #fff;
      color: #212529;
    }

    .feature-card:hover {
      transform: translateY(-6px);
      box-shadow: 0 6px 18px rgba(0, 0, 0, 0.15);
    }

    .feature-card i {
      font-size: 2.5rem;
      margin-bottom: 15px;
    }

    /* ========== LEARN MORE SECTION ========== */
    .learn-more {
      background: #f8f9fa;
      padding: 80px 20px;
      transition: background 1s ease, color 1s ease;
    }

    /* ========== FOOTER ========== */
    footer {
      background: #023047;
      color: #fff;
      padding: 20px;
      text-align: center;
      margin-top: 40px;
      transition: background 1s ease;
    }

    /* ========== DARK MODE ========== */
    body.dark-mode {
      background: #0a0a0f;
      color: #f0f3f5;
    }

    body.dark-mode .hero {
      background: linear-gradient(270deg, #001233, #003566, #0077b6, #00b4d8);
      background-size: 800% 800%;
      animation: heroGradient 20s ease infinite;
    }

    body.dark-mode .hero img {
      filter: drop-shadow(0 0 10px #00b4d8);
    }

    body.dark-mode .feature-card {
      background: #121826;
      color: #e0e5ea;
      box-shadow: 0 0 20px rgba(0, 180, 216, 0.15);
    }

    body.dark-mode .learn-more {
      background: #0f1624;
      color: #dce2e8;
    }

    body.dark-mode footer {
      background: #001233;
    }

    body.dark-mode .btn-orange {
      box-shadow: 0 0 12px rgba(255, 111, 0, 0.5);
    }

    body.dark-mode .btn-orange:hover {
      box-shadow: 0 0 18px rgba(255, 111, 0, 0.8);
    }

    /* ========== RESPONSIVE ========== */
    @media (max-width: 576px) {
      .hero { padding: 60px 16px; }
      .hero .display-4 { font-size: 1.8rem; }
      .hero p.lead { font-size: 1.1rem; }
    }
  </style>
</head>
<body>

  <!-- ========== HERO SECTION ========== -->
  <section class="hero">
    <img src="assets/logo.png" alt="PhishBait Logo">
    <h1 class="display-4 fw-bold">PhishBait</h1>
    <p class="lead">Practice spotting phishing emails in a safe environment.</p>

    <!-- ✅ Unified Action Button Group -->
    <div class="action-buttons">
      <a href="register.php" class="btn btn-orange btn-lg"><i class="bi bi-person-plus-fill"></i> Register Here</a>
      <a href="login.php" class="btn btn-light btn-lg"><i class="bi bi-box-arrow-in-right"></i> Login</a>
      <a href="verify_certificate.php" class="btn btn-outline-light btn-lg">
        <i class="bi bi-patch-check-fill"></i> Verify Certificate
      </a>
    </div>
  </section>

  <!-- ✅ SweetAlert2 Logout Message -->
  <?php if (isset($_SESSION['logout_msg'])): ?>
  <script>
    Swal.fire({
      toast: true,
      icon: 'success',
      title: <?= json_encode($_SESSION['logout_msg']); ?>,
      position: 'top-end',
      showConfirmButton: false,
      timer: 2500,
      timerProgressBar: true,
      background: '#ffffff',
      color: '#000000'
    });
  </script>
  <?php unset($_SESSION['logout_msg']); endif; ?>

  <!-- ========== FEATURES SECTION ========== -->
  <section class="features container text-center">
    <div class="row g-4">
      <div class="col-md-4">
        <div class="card feature-card p-4">
          <i class="bi bi-envelope-fill text-primary"></i>
          <h5 class="fw-bold mt-2">Simulation Inbox</h5>
          <p>Experience realistic phishing scenarios without risk to your real email.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card feature-card p-4">
          <i class="bi bi-mortarboard-fill text-success"></i>
          <h5 class="fw-bold mt-2">Personalized Training</h5>
          <p>Get tailored lessons and quizzes to strengthen your awareness.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card feature-card p-4">
          <i class="bi bi-shield-lock-fill text-warning"></i>
          <h5 class="fw-bold mt-2">Fraud Detection</h5>
          <p>Scan real emails with our ML tool to check for phishing signs.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- ========== LEARN MORE SECTION ========== -->
  <section class="learn-more text-center">
    <div class="container">
      <h2 class="fw-bold mb-4">Why PhishBait?</h2>
      <p class="lead mb-4">
        Phishing is one of the most common cyber threats, costing individuals and businesses billions every year. 
        Many users fail to recognize fake emails because attackers mimic real branding and use manipulative tricks.
      </p>
      <p>
        PhishBait helps you practice identifying phishing emails in a safe, simulated inbox, 
        while also offering personalized training and an optional fraud detection tool powered by machine learning. 
        By learning from mistakes in a risk-free environment, you build long-term awareness and resilience.
      </p>

      <!-- ✅ Reuse unified action buttons -->
      <div class="action-buttons mt-4">
        <a href="register.php" class="btn btn-orange btn-lg"><i class="bi bi-rocket-takeoff"></i> Get Started Today</a>
      </div>
    </div>
  </section>

  <?php include 'footer.php'; ?>

  <!-- ========== SCRIPTS ========== -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

  <!-- 🌙 AUTO NIGHT MODE SCRIPT -->
  <script>
    const hour = new Date().getHours();
    if (hour >= 20 || hour < 6) {
      document.body.classList.add('dark-mode');
    }
  </script>
</body>
</html>
