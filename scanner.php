<?php 
$page = 'scanner'; 
session_start();
include 'db.php';

// Only allow students
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'student') {
  header("Location: login.php"); 
  exit();
}

$student_id = $_SESSION['user_id'] ?? null;
$scan_result = null;
$scan_details = "";
$reason = "";
$history = [];

// Ensure uploads dir exists
$uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0755, true);
}

// --- Auto-clean old uploaded files (older than 7 days) ---
$daysOld = 7;
$now = time();
foreach (glob($uploadDir . DIRECTORY_SEPARATOR . "*") as $file) {
    if (is_file($file) && $now - filemtime($file) > ($daysOld * 86400)) {
        @unlink($file);
    }
}

if (isset($_POST['scan'])) {
    $email_text = trim($_POST['emailText'] ?? '');
    $filename = "";
    $subject = "";
    $sender = "";
    $confidence = "0%";
    $details = [];

    $apiUrl = "http://127.0.0.1:5000/predict";

    // ---------- Handle file upload ----------
    if (!empty($_FILES['emailFile']['name'])) {
        $maxBytes = 2 * 1024 * 1024;
        $allowedExt = ['txt', 'eml'];
        $origName = $_FILES['emailFile']['name'];
        $fileExt = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        if (!in_array($fileExt, $allowedExt)) {
            $details[] = "⚠️ Invalid file type. Only .txt and .eml allowed.";
        } elseif ($_FILES['emailFile']['size'] > $maxBytes) {
            $details[] = "⚠️ File too large. Max 2 MB allowed.";
        } else {
            $base = pathinfo($origName, PATHINFO_FILENAME);
            $base = preg_replace('/[^A-Za-z0-9_\-]/', '_', $base);
            $filename = time() . "_" . $base . "." . $fileExt;
            $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;

            if (move_uploaded_file($_FILES['emailFile']['tmp_name'], $targetPath)) {
                $details[] = "File saved: " . $filename;
                $fileContent = @file_get_contents($targetPath);
                if ($fileContent !== false) {
                    if ($fileExt === 'eml') {
                        if (preg_match('/^Subject:\s*(.+)$/im', $fileContent, $m)) $subject = trim($m[1]);
                        if (preg_match('/^From:\s*(.+)$/im', $fileContent, $m2)) $sender = trim($m2[1]);
                    }
                    $email_text .= ($email_text ? "\n\n" : "") . $fileContent;
                } else $details[] = "⚠️ Could not read uploaded file content.";
            } else $details[] = "⚠️ File upload failed.";
        }
    }

    if (!empty($email_text)) {
        if (empty($subject) && preg_match('/^Subject:\s*(.+)$/im', $email_text, $m)) $subject = trim($m[1]);
        if (empty($sender) && preg_match('/^From:\s*(.+)$/im', $email_text, $m2)) $sender = trim($m2[1]);

        $postData = json_encode(["email_text" => $email_text]);

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $apiUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postData
        ]);

        $response = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || !empty($curlErr)) {
            $scan_result = "Error";
            $details[] = "⚠️ Could not connect to ML API: " . $curlErr;
        } elseif ($httpCode < 200 || $httpCode >= 300) {
            $scan_result = "Error";
            $details[] = "⚠️ ML API returned HTTP status $httpCode";
            $details[] = "Response: " . substr($response, 0, 500);
        } else {
            $resultData = json_decode($response, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $scan_result = "Error";
                $details[] = "⚠️ ML API returned invalid JSON.";
            } else {
                if (isset($resultData["result"])) {
                    $scan_result = $resultData["result"];
                    $confVal = floatval($resultData["confidence"] ?? 0.0);
                    $confidence = round($confVal * 100, 2);
                    $reason = trim($resultData["reason"] ?? "No reasoning provided.");
                    $details[] = "ML Model Result: $scan_result (Confidence: $confidence)";
                    $details[] = "Reason: " . $reason;
                } else {
                    $scan_result = "Error";
                    $details[] = "⚠️ ML API error: " . ($resultData["error"] ?? "Unknown issue");
                }
            }
        }
    } else {
        $details[] = "⚠️ No email text provided.";
    }

    $scan_details = implode("; ", $details);
    if (empty($student_id)) die("⚠️ Error: User not logged in properly.");

    // ---------- Insert result ----------
    $stmt = $conn->prepare("INSERT INTO scanner_logs 
        (users_id, subject, body, attachment, sender, result, confidence, reason, scanned_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    if ($stmt) {
        $stmt->bind_param("isssssss", $student_id, $subject, $email_text, $filename, $sender, $scan_result, $confidence, $reason);
        $stmt->execute();
        $stmt->close();
    }

    // ---------- History ----------
    $stmt2 = $conn->prepare("SELECT scanner_id, subject, sender, result, confidence, reason, attachment, scanned_at 
                             FROM scanner_logs WHERE users_id = ? ORDER BY scanned_at DESC LIMIT 5");
    if ($stmt2) {
        $stmt2->bind_param("i", $student_id);
        $stmt2->execute();
        $result = $stmt2->get_result();
        while ($row = $result->fetch_assoc()) $history[] = $row;
        $stmt2->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PhishBait - Fraud Scanner</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
body { background: linear-gradient(135deg, #0077b6, #00b4d8); min-height: 100vh; animation: fadeInBody 1s ease-in; }
@keyframes fadeInBody { from {opacity: 0;} to {opacity: 1;} }
.card { border-radius: 1rem; box-shadow: 0 6px 15px rgba(0,0,0,0.2); animation: slideUp 0.8s ease-out; background: #fff; transition: transform 0.3s, box-shadow 0.3s; }
.card:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.25); }
@keyframes slideUp { from {transform: translateY(40px); opacity:0;} to {transform: translateY(0); opacity:1;} }
.btn { font-weight: 600; border-radius: 0.5rem; transition: transform 0.2s, box-shadow 0.3s; }
.btn:hover { transform: scale(1.05); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }
.btn-primary { background-color: #0077b6; border: none; }
.btn-primary:hover { background-color: #00b4d8; }
.btn-outline-primary { color: #0077b6; border: 2px solid #00b4d8; }
.btn-outline-primary:hover { background-color: #00b4d8; color: #fff; }
.result-box { margin-top: 20px; padding: 15px; border-radius: 8px; animation: fadeInResult 0.6s ease-in-out; }
@keyframes fadeInResult { from { opacity: 0; transform: translateY(20px);} to {opacity: 1; transform: translateY(0);} }
</style>
</head>
<body>
<?php include 'navbar_student.php'; ?>
<div class="container my-4">
  <h2 class="text-white"><i class="bi bi-shield-lock-fill me-2"></i>Fraud Detection Scanner</h2>
  <p class="text-light"><i class="bi bi-lightbulb-fill me-1"></i> Paste or upload an email to check if it is <b>Phishing</b> or <b>Safe</b>.</p>

  <div class="card p-4">
    <form method="post" enctype="multipart/form-data" id="scanForm">
      <div class="mb-3">
        <label class="form-label"><i class="bi bi-clipboard-data me-1"></i>Paste Email Content</label>
        <textarea class="form-control" name="emailText" rows="6" placeholder="Paste email text here..."><?php echo htmlspecialchars($_POST['emailText'] ?? ''); ?></textarea>
      </div>
      <div class="mb-3">
        <label class="form-label"><i class="bi bi-file-earmark-arrow-up me-1"></i>Or Upload Email File (.txt or .eml)</label>
        <input class="form-control" type="file" name="emailFile" accept=".txt,.eml">
      </div>
      <button type="submit" name="scan" class="btn btn-primary"><i class="bi bi-search me-1"></i>Scan Email</button>
    </form>

    <?php if ($scan_result): ?>
      <div class="result-box alert <?= $scan_result == 'Phishing' ? 'alert-danger' : 'alert-success'; ?>">
        <h5>
          <?= $scan_result == 'Phishing' 
            ? "<i class='bi bi-exclamation-triangle-fill me-1'></i> Phishing Email Detected!" 
            : "<i class='bi bi-shield-check me-1'></i> Safe Email"; ?>
        </h5>
        <p><i class="bi bi-bar-chart-fill me-1"></i><b>Confidence:</b> <?= htmlspecialchars($confidence); ?>%</p>
        <p><i class="bi bi-info-circle me-1"></i><b>Reason:</b> <?= htmlspecialchars($reason); ?></p>
        <p><i class="bi bi-list-check me-1"></i><?= htmlspecialchars($scan_details); ?></p>
        <button class="btn btn-outline-primary btn-sm mt-2" onclick="openFeedbackModal()">
          <i class="bi bi-flag-fill me-1"></i>Report Incorrect Result
        </button>
      </div>
    <?php endif; ?>
  </div>

  <div class="card p-3 mt-4">
    <h5><i class="bi bi-clock-history me-2"></i>Your Last 5 Scans</h5>
    <div style="max-height: 300px; overflow-y: auto;">
      <?php if (!empty($history)): ?>
        <table class="table table-striped table-bordered text-nowrap">
          <thead class="table-dark">
            <tr>
              <th><i class="bi bi-calendar-date me-1"></i>Date</th>
              <th><i class="bi bi-envelope-open me-1"></i>Subject</th>
              <th><i class="bi bi-person-circle me-1"></i>Sender</th>
              <th><i class="bi bi-shield-exclamation me-1"></i>Result</th>
              <th><i class="bi bi-graph-up me-1"></i>Confidence</th>
              <th><i class="bi bi-chat-square-text me-1"></i>Reason</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($history as $h): ?>
            <tr>
              <td><?= htmlspecialchars($h['scanned_at']); ?></td>
              <td><?= htmlspecialchars($h['subject'] ?: '(No subject)'); ?></td>
              <td><?= htmlspecialchars($h['sender'] ?: '(Unknown)'); ?></td>
              <td>
                <?= $h['result']=='Phishing'
                  ? "<span class='badge bg-danger'><i class='bi bi-exclamation-octagon me-1'></i>Phishing</span>"
                  : "<span class='badge bg-success'><i class='bi bi-shield-check me-1'></i>Safe</span>"; ?>
              </td>
              <td><?= htmlspecialchars($h['confidence']); ?>%</td>
              <td style="min-width:200px;"><?= htmlspecialchars($h['reason']); ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <p class="text-muted"><i class="bi bi-inbox me-1"></i>No scans yet.</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Feedback Modal -->
<div class="modal fade" id="feedbackModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title"><i class="bi bi-flag-fill me-1 text-danger"></i>Report Incorrect Result</h5></div>
      <div class="modal-body">
        <textarea id="feedbackComment" class="form-control" rows="3" placeholder="Explain briefly why this result was incorrect..."></textarea>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="bi bi-x-circle me-1"></i>Cancel</button>
        <button type="button" class="btn btn-primary" onclick="sendFeedback()"><i class="bi bi-send-fill me-1"></i>Submit Feedback</button>
      </div>
    </div>
  </div>
</div>

<script>
function openFeedbackModal() {
  const modal = new bootstrap.Modal(document.getElementById('feedbackModal'));
  modal.show();
}

function sendFeedback() {
  const comment = document.getElementById("feedbackComment").value.trim();
  if (!comment) return alert("Please enter a short comment before submitting.");

  fetch("http://127.0.0.1:5000/feedback", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({
      scanner_id: "<?= $history[0]['scanner_id'] ?? 0 ?>",
      user_id: "<?= $student_id ?>",
      corrected_label: "<?= $scan_result == 'Phishing' ? 'safe' : 'phishing' ?>",
      comment: comment
    })
  })
  .then(res => res.json())
  .then(data => {
    if (data.status === "ok") {
      alert("✅ Feedback submitted successfully!");
    } else {
      alert("⚠️ Error: " + data.message);
    }
  })
  .catch(err => alert("Connection error: " + err.message));
}
</script>
</body>
</html>
