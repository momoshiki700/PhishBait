<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include 'db.php';

// ✅ Ensure only logged-in students
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

$user_id = intval($_SESSION['user_id']);

// ✅ Decode JSON input
$data = json_decode(file_get_contents("php://input"), true);
if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid data received']);
    exit();
}

// Extract data safely
$module_id  = intval($data['module_id'] ?? 0);
$score      = intval($data['score'] ?? 0);
$total      = intval($data['total'] ?? 0);
$time_taken = intval($data['time'] ?? 0);
$details    = $data['details'] ?? [];

// ✅ Fix: Correct percentage calculation
$percentage = ($total > 0) ? ($score / $total) * 100 : 0;
$status     = ($percentage >= 80) ? 'completed' : 'in_progress';

// ✅ Validate module
if ($module_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid module ID']);
    exit();
}

/* ============================================================
   1️⃣ Insert or Update quiz_attempt_summary (keep highest)
============================================================ */
$check = $conn->prepare("SELECT score, percentage FROM quiz_attempt_summary WHERE users_id=? AND modules_id=? LIMIT 1");
$check->bind_param("ii", $user_id, $module_id);
$check->execute();
$res = $check->get_result();

if ($res->num_rows > 0) {
    $existing = $res->fetch_assoc();

    // ✅ Only update if new score or percentage is higher
    if ($score > $existing['score'] || $percentage > $existing['percentage']) {
        $stmt = $conn->prepare("
            UPDATE quiz_attempt_summary 
            SET score=?, total_questions=?, percentage=?, time_taken=?, status=?, attempt_date=NOW()
            WHERE users_id=? AND modules_id=?
        ");
        $stmt->bind_param("iiidisii", $score, $total, $percentage, $time_taken, $status, $user_id, $module_id);
        $stmt->execute();
    }
} else {
    $stmt = $conn->prepare("
        INSERT INTO quiz_attempt_summary 
        (users_id, modules_id, score, total_questions, percentage, time_taken, status, attempt_date)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->bind_param("iiiidis", $user_id, $module_id, $score, $total, $percentage, $time_taken, $status);
    $stmt->execute();
}

/* ============================================================
   2️⃣ Save Question Details (overwrite per attempt)
============================================================ */
if (!empty($details) && is_array($details)) {
    foreach ($details as $d) {
        $question_id    = intval($d['question_id'] ?? 0);
        $option_id      = intval($d['option_id'] ?? 0);
        $is_correct     = intval($d['is_correct'] ?? 0);
        $selected_opts  = $d['selected_options'] ?? [];
        $written_answer = trim($d['written_answer'] ?? '');
        $timestamp      = date('Y-m-d H:i:s');

        if ($question_id <= 0) continue;

        $selected_str = is_array($selected_opts) ? implode(',', array_map('intval', $selected_opts)) : '';

        // ✅ Delete old record for this question
        $del = $conn->prepare("DELETE FROM quiz_attempt_details WHERE users_id=? AND modules_id=? AND question_id=?");
        $del->bind_param("iii", $user_id, $module_id, $question_id);
        $del->execute();

        // ✅ Insert fresh record
        $insert = $conn->prepare("
            INSERT INTO quiz_attempt_details 
            (users_id, modules_id, question_id, options_id, selected_options, written_answer, is_correct, attempts_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $insert->bind_param("iiisssis", 
            $user_id, $module_id, $question_id, $option_id, $selected_str, $written_answer, $is_correct, $timestamp
        );
        $insert->execute();
    }
}

/* ============================================================
   3️⃣ Auto-Generate Certificate if ≥80%
============================================================ */
if ($percentage >= 80) {
    $certCheck = $conn->prepare("SELECT certificates_id FROM certificates WHERE users_id=? AND modules_id=?");
    $certCheck->bind_param("ii", $user_id, $module_id);
    $certCheck->execute();
    $hasCert = $certCheck->get_result();

    if ($hasCert->num_rows == 0) {
        $code = strtoupper(substr(md5(uniqid('', true)), 0, 10));
        $date = date('Y-m-d');
        $cert = $conn->prepare("
            INSERT INTO certificates (users_id, modules_id, issue_date, certificate_code) 
            VALUES (?, ?, ?, ?)
        ");
        $cert->bind_param("iiss", $user_id, $module_id, $date, $code);
        $cert->execute();
    }
}

/* ============================================================
   4️⃣ Compute Leaderboard Rank
============================================================ */
$rank = 0;
$getRanks = $conn->prepare("
    SELECT users_id, score, time_taken
    FROM quiz_attempt_summary
    WHERE modules_id=? AND status='completed'
    ORDER BY score DESC, time_taken ASC
");
$getRanks->bind_param("i", $module_id);
$getRanks->execute();
$res = $getRanks->get_result();
$pos = 1;
while ($row = $res->fetch_assoc()) {
    if ($row['users_id'] == $user_id) {
        $rank = $pos;
        break;
    }
    $pos++;
}

/* ============================================================
   ✅ Final JSON Response
============================================================ */
echo json_encode([
    'status' => 'success',
    'message' => 'Results saved successfully!',
    'score' => $score,
    'percentage' => round($percentage, 2),
    'rank' => $rank,
    'time' => $time_taken
]);
exit();
?>
