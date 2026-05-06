<?php
session_start();
include 'db.php';

// ✅ Only allow logged-in students
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    http_response_code(403);
    echo "Unauthorized";
    exit();
}

if (isset($_POST['email_id'])) {
    $email_id = intval($_POST['email_id']);

    // ✅ Simply mark email as read
    $stmt = $conn->prepare("UPDATE emails_simulation SET is_read = 1 WHERE email_id = ?");
    $stmt->bind_param("i", $email_id);

    if ($stmt->execute()) {
        echo "success";
    } else {
        http_response_code(500);
        echo "error";
    }

    $stmt->close();
} else {
    http_response_code(400);
    echo "missing email_id";
}
?>
