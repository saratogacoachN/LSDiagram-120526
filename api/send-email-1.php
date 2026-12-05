<?php
// ============================================================
// SEND-EMAIL — Standalone email sender (called internally if needed)
// Not used directly by the browser; capture.php handles email inline.
// Kept as a utility for admin re-sends.
// ============================================================
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$serial = isset($input['serial']) ? trim($input['serial']) : '';
$email  = isset($input['email'])  ? trim($input['email'])  : '';

if (empty($serial) || empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Missing serial or email']);
    exit;
}

$subject = 'Your ' . APP_NAME . ' Serial Number (re-sent)';
$body  = "Your serial number is:\n\n    " . $serial . "\n\n";
$installUrl = defined('APP_INSTALL_URL') ? APP_INSTALL_URL : 'https://selfhelpprojects.com/offlinePWA/working-ecoMap-2.html';
$body .= "Go to: " . $installUrl . "\n";
$body .= "Enter the serial number to install the app.\n\n";
$body .= "Questions? Contact " . ADMIN_EMAIL . "\n";

$headers = "From: " . ADMIN_EMAIL . "\r\n";
$headers .= "Reply-To: " . ADMIN_EMAIL . "\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

$sent = @mail($email, $subject, $body, $headers);

echo json_encode(['success' => $sent, 'message' => $sent ? 'Email sent.' : 'Failed to send email.']);