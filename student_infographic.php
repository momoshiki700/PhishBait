<?php 
$page = 'infographic';
session_start();
include 'db.php';

// ✅ Only allow students
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'student') {
  header("Location: login.php");
  exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PhishBait - Phishing Awareness Infographic</title>

  <!-- 🔗 Bootstrap & Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

  <!-- 📊 Chart.js & SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <style>
    /* ===== Global Layout ===== */
    body {
      background: linear-gradient(135deg, #0077b6, #00b4d8);
      min-height: 100vh;
      animation: fadeInBody 1s ease-in;
      color: #fff;
    }
    @keyframes fadeInBody { from {opacity: 0;} to {opacity: 1;} }

    .card {
      border-radius: 1rem;
      box-shadow: 0 6px 15px rgba(0,0,0,0.2);
      background: #fff;
      color: #212529 !important;
      animation: slideUp 0.8s ease-out;
      transition: transform 0.3s, box-shadow 0.3s;
    }
    .card:hover { 
      transform: translateY(-5px); 
      box-shadow: 0 12px 20px rgba(0,0,0,0.25); 
    }
    @keyframes slideUp { from {transform: translateY(40px); opacity: 0;} to {transform: translateY(0); opacity: 1;} }

    .card h4, .card h5 { color: #0d1b2a !important; font-weight: 600; }
    .card ul li, .card ol li, .card p { color: #212529 !important; }

    .chart-container { 
      background: #fff; 
      border-radius: 1rem; 
      padding: 20px; 
      color: #212529 !important;
    }

    /* ===== Buttons ===== */
    .action-buttons {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 10px;
    }

    .btn {
      transition: transform 0.2s, box-shadow 0.3s;
      font-weight: 600;
      border-radius: 0.5rem;
    }
    .btn:hover {
      transform: scale(1.05);
      box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    }

    .btn-primary {
      background-color: #0077b6;
      border: none;
    }
    .btn-primary:hover {
      background-color: #00b4d8;
    }

    .btn-outline-light {
      color: #fff;
      border-color: #fff;
    }
    .btn-outline-light:hover {
      background-color: #fff;
      color: #0077b6;
    }

    .btn-outline-info {
      color: #caf0f8;
      border-color: #caf0f8;
    }
    .btn-outline-info:hover {
      background-color: #caf0f8;
      color: #0077b6;
    }
  </style>
</head>

<body>
  <?php include 'navbar_student.php'; ?>

  <div class="container my-4">
    <!-- 🎯 Hero Section -->
    <div class="text-center mb-4">
      <h2><i class="bi bi-graph-up-arrow"></i> Phishing Awareness Infographic</h2>
      <p class="lead"><i class="bi bi-lightbulb-fill text-warning"></i> Learn how phishing works, spot the signs, and protect yourself from scams.</p>
    </div>

    <!-- 📦 Infographic Cards -->
    <div class="row g-4 mb-4">
      <div class="col-md-4">
        <div class="card p-3">
          <h4><i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>Common Signs</h4>
          <ul>
            <li><i class="bi bi-envelope-exclamation text-primary me-2"></i>Suspicious sender address</li>
            <li><i class="bi bi-clock-history text-danger me-2"></i>Urgent or threatening language</li>
            <li><i class="bi bi-link-45deg text-warning me-2"></i>Mismatched links</li>
            <li><i class="bi bi-paperclip text-secondary me-2"></i>Unexpected attachments</li>
          </ul>
        </div>
      </div>

      <div class="col-md-4">
        <div class="card p-3">
          <h4><i class="bi bi-diagram-3-fill text-info me-2"></i>How Phishing Works</h4>
          <ol>
            <li><i class="bi bi-send-fill text-primary me-2"></i>Attacker sends fake email</li>
            <li><i class="bi bi-mouse-fill text-danger me-2"></i>Victim clicks malicious link</li>
            <li><i class="bi bi-key-fill text-warning me-2"></i>Credentials stolen</li>
            <li><i class="bi bi-person-x-fill text-dark me-2"></i>Attacker misuses info</li>
          </ol>
        </div>
      </div>

      <div class="col-md-4">
        <div class="card p-3">
          <h4><i class="bi bi-shield-check text-success me-2"></i>Do’s & <i class="bi bi-x-circle-fill text-danger"></i> Don’ts</h4>
          <ul>
            <li>✅ Verify sender before clicking</li>
            <li>✅ Check URL carefully</li>
            <li>✅ Use the Fraud Scanner tool</li>
            <li>❌ Don’t download unknown files</li>
          </ul>
        </div>
      </div>
    </div>

    <!-- 📈 Charts -->
    <div class="row g-4 mb-4">
      <div class="col-md-6">
        <div class="chart-container">
          <h5 class="text-center"><i class="bi bi-pie-chart-fill text-primary me-1"></i>Types of Phishing</h5>
          <canvas id="pieChart"></canvas>
        </div>
      </div>
      <div class="col-md-6">
        <div class="chart-container">
          <h5 class="text-center"><i class="bi bi-bar-chart-fill text-warning me-1"></i>Top Phishing Signs</h5>
          <canvas id="barChart"></canvas>
        </div>
      </div>
    </div>

    <!-- ⚙️ Buttons -->
    <div class="text-center mt-4">
      <div class="action-buttons">
        <a href="scanner.php" class="btn btn-outline-light">
          <i class="bi bi-shield-check me-2"></i>Try Fraud Scanner
        </a>
        <a href="training.php" class="btn btn-outline-info">
          <i class="bi bi-book-half me-2"></i>Training Modules
        </a>
      </div>
    </div>
  </div>

  <!-- 📊 Chart Scripts -->
  <script>
    // Pie Chart
    new Chart(document.getElementById('pieChart'), {
      type: 'pie',
      data: {
        labels: ['Email', 'SMS (Smishing)', 'Social Media', 'Phone Calls'],
        datasets: [{
          data: [60, 20, 15, 5],
          backgroundColor: ['#0077b6','#00b4d8','#90e0ef','#caf0f8']
        }]
      }
    });

    // Bar Chart
    new Chart(document.getElementById('barChart'), {
      type: 'bar',
      data: {
        labels: ['Suspicious Sender', 'Urgent Language', 'Mismatched Links', 'Attachments'],
        datasets: [{
          label: 'Frequency',
          data: [80, 65, 70, 50],
          backgroundColor: '#ffb703'
        }]
      },
      options: { scales: { y: { beginAtZero: true, max: 100 } } }
    });

    // SweetAlert Notifications
    <?php if (isset($_SESSION['alert_success'])): ?>
      Swal.fire({
        icon: 'success',
        title: 'Success',
        text: '<?= $_SESSION['alert_success']; ?>',
        background: '#fff',
        confirmButtonColor: '#0077b6',
        timer: 2500,
        timerProgressBar: true
      });
      <?php unset($_SESSION['alert_success']); ?>
    <?php elseif (isset($_SESSION['alert_error'])): ?>
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: '<?= $_SESSION['alert_error']; ?>',
        background: '#fff',
        confirmButtonColor: '#0077b6'
      });
      <?php unset($_SESSION['alert_error']); ?>
    <?php endif; ?>
  </script>
</body>
</html>
