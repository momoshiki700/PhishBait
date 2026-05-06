<!-- navbar_student.php -->
<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
?>
<nav class="navbar navbar-expand-lg navbar-dark glass-navbar shadow-sm animated-navbar">
  <div class="container-fluid">
    <!-- 🧭 Brand with Logo -->
    <a class="navbar-brand fw-bold brand-animate d-flex align-items-center" href="student_infographic.php">
      <img src="assets/logo.png" alt="PhishBait Logo" class="brand-logo me-2">
      <span>PhishBait</span>
    </a>

    <!-- 🔽 Toggler -->
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <!-- 🌐 Menu -->
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link <?php if($page=='infographic'){echo 'active';} ?>" href="student_infographic.php">
            <i class="bi bi-bar-chart-fill me-1"></i> Infographic
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php if($page=='dashboard'){echo 'active';} ?>" href="dashboard.php">
            <i class="bi bi-speedometer2 me-1"></i> Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php if($page=='inbox'){echo 'active';} ?>" href="inbox.php">
            <i class="bi bi-envelope-paper-fill me-1"></i> Simulation Inbox
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php if($page=='training'){echo 'active';} ?>" href="training.php">
            <i class="bi bi-journal-check me-1"></i> Training Modules
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php if($page=='scanner'){echo 'active';} ?>" href="scanner.php">
            <i class="bi bi-shield-lock-fill me-1"></i> Fraud Scanner
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php if($page=='reports'){echo 'active';} ?>" href="reports.php">
            <i class="bi bi-graph-up-arrow me-1"></i> Reports
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?php if($page=='certificates'){echo 'active';} ?>" href="certificates.php">
            <i class="bi bi-award-fill me-1"></i> Certification
          </a>
        </li>
      </ul>

      <!-- ⚙️ Right User Dropdown -->
      <ul class="navbar-nav ms-auto">
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle user-animate" href="#" id="userDropdown" role="button"
             data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($_SESSION['name'] ?? 'Student'); ?>
          </a>
          <ul class="dropdown-menu dropdown-menu-end fade-in-menu" aria-labelledby="userDropdown">
            <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person-lines-fill me-2"></i> Profile</a></li>
            <li><a class="dropdown-item" href="settings.php"><i class="bi bi-gear-fill me-2"></i> Settings</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>

<!-- 🔗 Bootstrap Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

<style>
  /* 🌊 Glassmorphism Background */
  .glass-navbar {
    background: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    position: relative;
    z-index: 1050;
  }

  .dropdown-menu {
    z-index: 2000 !important;
  }

  /* 🧭 Brand Logo */
  .brand-logo {
    width: 38px;
    height: 38px;
    object-fit: contain;
    border-radius: 8px;
    transition: transform 0.3s ease;
  }
  .navbar-brand:hover .brand-logo {
    transform: rotate(-5deg) scale(1.05);
  }

  /* 🔽 Smooth Entrance Animation */
  .animated-navbar {
    animation: slideDown 0.8s ease-in-out;
  }
  @keyframes slideDown {
    from { transform: translateY(-100%); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
  }

  /* ✨ Brand Animation */
  .brand-animate {
    transition: transform 0.3s;
  }
  .brand-animate:hover {
    transform: scale(1.05);
  }

  /* 🟢 Nav Link Underline (Teal) */
  .navbar-nav .nav-link {
    position: relative;
    transition: color 0.3s;
  }
  .navbar-nav .nav-link::after {
    content: "";
    position: absolute;
    left: 0;
    bottom: -4px;
    width: 0%;
    height: 2px;
    background: #00b4d8;
    transition: width 0.3s;
  }
  .navbar-nav .nav-link:hover::after {
    width: 100%;
  }

  /* 🌟 Active State */
  .navbar-nav .nav-link.active {
    color: #00e5ff !important;
    font-weight: bold;
  }
  .navbar-nav .nav-link.active::after {
    width: 100%;
    background: #00e5ff;
    box-shadow: 0 0 8px #00b4d8;
  }

  /* 👤 User Dropdown */
  .user-animate {
    transition: color 0.3s, transform 0.3s;
  }
  .user-animate:hover {
    color: #00e5ff;
    transform: scale(1.05);
  }

  /* 🌫️ Dropdown Animation */
  .fade-in-menu {
    animation: fadeIn 0.4s ease-in-out;
  }
  @keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
  }
</style>

<!-- ✅ Bootstrap JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- ✅ Dropdown Reinitialization -->
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.dropdown-toggle').forEach(el => {
    new bootstrap.Dropdown(el);
  });
});
</script>
