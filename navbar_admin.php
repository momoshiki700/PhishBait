<!-- navbar_admin.php -->
<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
?>
<nav class="navbar navbar-expand-lg navbar-dark glass-navbar shadow-sm animated-navbar">
  <div class="container-fluid">
    <!-- 🧭 Brand with Logo -->
    <a class="navbar-brand fw-bold brand-animate d-flex align-items-center" href="admin_dashboard.php">
      <img src="assets/logo.png" alt="PhishBait Logo" class="brand-logo me-2">
      <span>PhishBait Admin</span>
    </a>

    <!-- 🔽 Toggler -->
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <!-- 🌐 Menu -->
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link <?php if($page=='dashboard'){echo 'active';} ?>" href="admin_dashboard.php"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a></li>
        <li class="nav-item"><a class="nav-link <?php if($page=='users'){echo 'active';} ?>" href="admin_manage_users.php"><i class="bi bi-people me-1"></i>Users</a></li>
        <li class="nav-item"><a class="nav-link <?php if($page=='admin_emails'){echo 'active';} ?>" href="admin_emails.php"><i class="bi bi-envelope-paper me-1"></i>Email Simulation</a></li>
        <li class="nav-item"><a class="nav-link <?php if($page=='modules'){echo 'active';} ?>" href="admin_modules.php"><i class="bi bi-journal-text me-1"></i>Training Modules</a></li>
        <li class="nav-item"><a class="nav-link <?php if($page=='quiz'){echo 'active';} ?>" href="admin_quiz.php"><i class="bi bi-question-circle me-1"></i>Quiz Question</a></li>
        <li class="nav-item"><a class="nav-link <?php if($page=='scanner_logs'){echo 'active';} ?>" href="admin_scanner_logs.php"><i class="bi bi-shield-check me-1"></i>Fraud Scanner Logs</a></li>
        <li class="nav-item"><a class="nav-link <?php if($page=='reports'){echo 'active';} ?>" href="admin_reports.php"><i class="bi bi-bar-chart-line me-1"></i>Reports</a></li>
      </ul>

      <!-- ⚙️ Right Admin Dropdown -->
      <ul class="navbar-nav ms-auto">
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle user-animate" href="#" id="adminDropdown" role="button"
             data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-person-gear me-1"></i><?= htmlspecialchars($_SESSION['name'] ?? 'Admin'); ?>
          </a>
          <ul class="dropdown-menu dropdown-menu-end fade-in-menu" aria-labelledby="adminDropdown">
            <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person-circle me-2"></i>Profile</a></li>
            <li><a class="dropdown-item" href="settings.php"><i class="bi bi-gear me-2"></i>Settings</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>

<!-- ✅ Bootstrap CSS & Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

<style>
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

  .animated-navbar {
    animation: slideDown 0.8s ease-in-out;
  }
  @keyframes slideDown {
    from { transform: translateY(-100%); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
  }

  .brand-animate:hover {
    transform: scale(1.05);
  }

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
    background: #ff9800;
    transition: width 0.3s;
  }
  .navbar-nav .nav-link:hover::after {
    width: 100%;
  }

  .navbar-nav .nav-link.active {
    color: #ffb74d !important;
    font-weight: bold;
  }
  .navbar-nav .nav-link.active::after {
    width: 100%;
    background: #ffb74d;
    box-shadow: 0 0 8px #ff9800;
  }

  .user-animate:hover {
    color: #ffb74d;
    transform: scale(1.05);
  }

  .fade-in-menu {
    animation: fadeIn 0.4s ease-in-out;
  }
  @keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
  }
</style>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.dropdown-toggle').forEach(el => new bootstrap.Dropdown(el));
});
</script>
