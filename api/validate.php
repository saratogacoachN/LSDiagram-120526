<?php
ini_set('display_errors', 0);
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

// CURRENT APP VERSION — bump this when you release an app update.
define('CURRENT_APP_VERSION', '1.0.1');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$serialInput = isset($input['serial']) ? trim((string) $input['serial']) : '';
$serialRaw = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $serialInput));

// Accept both current OSAG serials and legacy grouped serials.
if (substr($serialRaw, 0, 4) === 'OSAG' && strlen($serialRaw) === 18) {
    $serial = 'OSAG-' . substr($serialRaw, 4);
} elseif (strlen($serialRaw) === 16) {
    $serial = substr($serialRaw, 0, 4) . '-' . substr($serialRaw, 4, 4) . '-' .
        substr($serialRaw, 8, 4) . '-' . substr($serialRaw, 12, 4);
} else {
    $serial = '';
}

if ($serial === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid serial number format. Please enter the complete serial.']);
    exit;
}

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // Lock this purchase row so concurrent activation requests cannot
    // consume the same paid download more than once.
    $pdo->beginTransaction();
    $stmt = $pdo->prepare(
        "SELECT * FROM purchases WHERE serial_number = :serial LIMIT 1 FOR UPDATE"
    );
    $stmt->execute([':serial' => $serial]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row || !in_array($row['status'] ?? '', ['paid', 'downloaded'], true)) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Serial number not found or already revoked.']);
        exit;
    }

    $status = $row['status'];
    $storedVersion = $row['app_version'] ?? null;
    $downloadCount = (int)($row['download_count'] ?? 0);

    // Same-version restoration repairs a lost browser/PWA activation
    // record. It does not consume another download or alter the purchase.
    $isRestore = (
        $status === 'downloaded' &&
        $storedVersion !== null &&
        $storedVersion === CURRENT_APP_VERSION
    );

    // First activation and genuine newer-version updates consume a download.
    $consumeDownload = false;
    if ($status === 'paid') {
        $consumeDownload = true;
    } elseif (
        $status === 'downloaded' &&
        !$isRestore &&
        ($storedVersion === null || version_compare(CURRENT_APP_VERSION, $storedVersion, '>'))
    ) {
        $consumeDownload = true;
    }

    if (!$isRestore && !$consumeDownload) {
        $pdo->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'This serial has already been used to install version ' .
                ($storedVersion ?? 'unknown') .
                '. You already have the latest version. If you need assistance, contact ' . ADMIN_EMAIL
        ]);
        exit;
    }

    if ($consumeDownload) {
        $update = $pdo->prepare("
            UPDATE purchases
            SET status = 'downloaded',
                app_version = :version,
                download_count = COALESCE(download_count, 0) + 1,
                downloaded_at = COALESCE(downloaded_at, NOW()),
                updated_at = NOW()
            WHERE serial_number = :serial
        ");
        $update->execute([
            ':version' => CURRENT_APP_VERSION,
            ':serial' => $serial
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'restored' => $isRestore,
        'message' => $isRestore
            ? 'Previously activated license restored.'
            : 'Serial verified and license activated.',
        'version' => CURRENT_APP_VERSION,
        'download_number' => $isRestore ? $downloadCount : $downloadCount + 1
    ]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error. Please try again later.']);
}
