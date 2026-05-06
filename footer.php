<!-- 🌊 footer.php -->
<footer class="footer text-center text-light py-4">
  <div class="container">
    <div class="row align-items-center">
      <div class="col-md-6 mb-3 mb-md-0">
        <h5 class="fw-bold">PhishBait</h5>
        <p class="mb-0 small">
          Stay Aware, Stay Safe — A Phishing Email Awareness & Fraud Detection System
        </p>
      </div>
      <div class="col-md-6">
        <div class="social-icons">
          <a href="#" class="me-3"><i class="bi bi-facebook"></i></a>
          <a href="#" class="me-3"><i class="bi bi-twitter"></i></a>
          <a href="#" class="me-3"><i class="bi bi-instagram"></i></a>
          <a href="#"><i class="bi bi-envelope-fill"></i></a>
        </div>
      </div>
    </div>
    <hr class="footer-line my-3">
    <p class="small mb-0">© <?= date('Y'); ?> PhishBait. All Rights Reserved.</p>
  </div>
</footer>

<style>
  .footer {
    background: linear-gradient(270deg, #0077b6, #00b4d8, #48cae4, #90e0ef);
    background-size: 400% 400%;
    animation: footerGradient 15s ease infinite;
    color: #fff;
    font-family: 'Poppins', sans-serif;
    box-shadow: 0 -3px 15px rgba(0, 0, 0, 0.25);
  }

  @keyframes footerGradient {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
  }

  .footer h5 {
    letter-spacing: 1px;
    font-size: 1.3rem;
  }

  .footer p {
    font-size: 0.9rem;
    color: #e3f2fd;
  }

  .social-icons a {
    color: #ffffff;
    font-size: 1.3rem;
    transition: color 0.3s ease, transform 0.3s ease;
  }

  .social-icons a:hover {
    color: #caf0f8;
    transform: scale(1.2);
  }

  .footer-line {
    border-top: 1px solid rgba(255, 255, 255, 0.3);
    width: 85%;
    margin: 0 auto;
  }

  /* ✅ Responsive Footer */
  @media (max-width: 768px) {
    .footer h5 {
      font-size: 1.1rem;
    }
    .social-icons a {
      font-size: 1.2rem;
    }
  }
</style>
