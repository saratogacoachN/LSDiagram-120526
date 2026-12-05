<?php
ini_set('display_errors', 0);
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

// ============================================================
// CURRENT APP VERSION — bump this when you release updates
// ============================================================
define('CURRENT_APP_VERSION', '1.0.1');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$serialInput = isset($input['serial']) ? trim((string) $input['serial']) : '';
$serialRaw = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $serialInput));
if (substr($serialRaw, 0, 4) === 'OSAG' && strlen($serialRaw) === 18) {
    // New OSAG serials: prefix plus 14 hexadecimal characters, stored with one prefix hyphen.
    $serial = 'OSAG-' . substr($serialRaw, 4);
} elseif (strlen($serialRaw) === 16) {
    // Legacy 16-character serials are stored in four groups of four.
    $serial = substr($serialRaw, 0, 4) . '-' . substr($serialRaw, 4, 4) . '-' .
        substr($serialRaw, 8, 4) . '-' . substr($serialRaw, 12, 4);
} else {
    $serial = '';
}

if (empty($serial)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid serial number format. Please enter the complete serial.']);
    exit;
}

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $stmt = $pdo->prepare("SELECT * FROM purchases WHERE serial_number = :serial AND status IN ('paid', 'downloaded') LIMIT 1");
    $stmt->execute([':serial' => $serial]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        echo json_encode(['success' => false, 'message' => 'Serial number not found or already revoked.']);
        exit;
    }

    $storedVersion = $row['app_version'] ?? null;
    $status = $row['status'];
    $downloadCount = (int)($row['download_count'] ?? 0);

    // ALLOW access if:
    // 1. Status is 'paid' (never downloaded), OR
    // 2. Status is 'downloaded' BUT a newer version is available
    $allowAccess = false;
    $reason = '';

    if ($status === 'paid') {
        // First-time download
        $allowAccess = true;
        $reason = 'first_download';
    } elseif ($status === 'downloaded') {
        if ($storedVersion === null || version_compare(CURRENT_APP_VERSION, $storedVersion, '>')) {
            // New version available — allow re-download
            $allowAccess = true;
            $reason = 'update_available';
        } else {
            // Same version, already downloaded
            $allowAccess = false;
        }
    }

    if (!$allowAccess) {
        echo json_encode([
            'success' => false,
            'message' => 'This serial has already been used to install version ' . ($storedVersion ?? 'unknown') . '. You already have the latest version. If you need to reinstall, contact ' . ADMIN_EMAIL
        ]);
        exit;
    }

    // Mark as downloaded with current version
    $update = $pdo->prepare("
        UPDATE purchases 
        SET status = 'downloaded', 
            app_version = :version,
            download_count = download_count + 1,
            downloaded_at = COALESCE(downloaded_at, NOW()),
            updated_at = NOW()
        WHERE serial_number = :serial
    ");
    $update->execute([
        ':version' => CURRENT_APP_VERSION,
        ':serial' => $serial
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Serial verified.',
        'version' => CURRENT_APP_VERSION,
        'download_number' => $downloadCount + 1
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error. Please try again later.']);
}