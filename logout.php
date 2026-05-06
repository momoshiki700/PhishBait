<?php
session_start();

// Prevent caching of logged-in pages after logout
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Save logout confirmation before destroying session
$_SESSION['logout_msg'] = "✅ You have been logged out successfully.";

// Destroy session
session_unset();
session_destroy();

// Redirect to index page
header("Location: index.php");
exit();
?>
