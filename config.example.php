<?php
// Copy this file to config.php and fill in your actual values.
// config.php is gitignored — never commit real credentials.

// ── Mail (PHPMailer / SMTP) ──────────────────────────────────
define('MAIL_HOST',      'smtp.gmail.com');
define('MAIL_PORT',      587);
define('MAIL_USERNAME',  'your_email@gmail.com');
define('MAIL_PASSWORD',  'your_app_password_here');
define('MAIL_FROM',      'your_email@gmail.com');
define('MAIL_FROM_NAME', 'PhishBait Support');

// ── Quiz ─────────────────────────────────────────────────────
define('QUIZ_PASS_SCORE', 80);

// ── File upload ───────────────────────────────────────────────
define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024); // 2 MB

// ── Login rate limiting ───────────────────────────────────────
define('MAX_LOGIN_ATTEMPTS',     5);
define('LOGIN_LOCKOUT_SECONDS',  15 * 60); // 15 minutes
