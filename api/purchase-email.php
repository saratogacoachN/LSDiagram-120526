<?php

function purchaseEmailAppSlug() {
    if (defined('APP_SLUG') && trim((string) APP_SLUG) !== '') {
        return trim((string) APP_SLUG);
    }

    $value = getenv('DIAGRAMS_APP_SLUG');
    return ($value !== false && trim($value) !== '') ? trim($value) : 'diagrams';
}

function purchaseEmailConfiguredWpMailerEndpoint() {
    $value = getenv('DIAGRAMS_WP_MAILER_ENDPOINT');
    if ($value !== false && trim($value) !== '') {
        return trim($value);
    }

    if (defined('WP_EMAIL_BRIDGE') && trim((string) WP_EMAIL_BRIDGE) !== '') {
        return trim((string) WP_EMAIL_BRIDGE);
    }

    if (defined('DIAGRAMS_WP_MAILER_ENDPOINT') && trim((string) DIAGRAMS_WP_MAILER_ENDPOINT) !== '') {
        return trim((string) DIAGRAMS_WP_MAILER_ENDPOINT);
    }

    return '';
}

function purchaseEmailBackupRecipient() {
    $value = getenv('DIAGRAMS_BACKUP_EMAIL');
    if ($value !== false && trim($value) !== '') {
        return trim($value);
    }

    return defined('ADMIN_EMAIL') ? ADMIN_EMAIL : '';
}

function purchaseEmailWpMailerEndpoint() {
    $configured = purchaseEmailConfiguredWpMailerEndpoint();
    if ($configured !== '') {
        return $configured;
    }

    $host = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') {
        return '';
    }

    $httpsValue = strtolower(trim((string) ($_SERVER['HTTPS'] ?? '')));
    $scheme = ($httpsValue !== '' && $httpsValue !== 'off') ? 'https' : 'http';
    $requestUri = trim((string) ($_SERVER['REQUEST_URI'] ?? ''));
    $basePath = $requestUri !== '' ? dirname(parse_url($requestUri, PHP_URL_PATH) ?: '') : '';
    if ($basePath === DIRECTORY_SEPARATOR || $basePath === '.') {
        $basePath = '';
    }

    return $scheme . '://' . $host . rtrim($basePath, '/') . '/send-via-wp.php';
}

function purchaseEmailWpMailerEndpoints() {
    $endpoints = [];
    $configured = purchaseEmailConfiguredWpMailerEndpoint();
    if ($configured !== '') {
        $endpoints[] = $configured;
    }

    $derived = purchaseEmailWpMailerEndpoint();
    if ($derived !== '') {
        $endpoints[] = $derived;
    }

    return array_values(array_unique($endpoints));
}

function purchaseEmailWpLoadCandidates() {
    $candidates = [];

    $explicitPath = getenv('DIAGRAMS_WP_LOAD_PATH');
    if ($explicitPath !== false && trim($explicitPath) !== '') {
        $candidates[] = trim($explicitPath);
    }

    $documentRoot = trim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    if ($documentRoot !== '') {
        $candidates[] = rtrim($documentRoot, DIRECTORY_SEPARATOR) . '/blog/wp-load.php';
    }

    $candidates[] = dirname(dirname(__DIR__)) . '/blog/wp-load.php';
    $candidates[] = dirname(__DIR__) . '/blog/wp-load.php';

    return array_values(array_unique($candidates));
}

function purchaseEmailResolveWpLoadPath() {
    foreach (purchaseEmailWpLoadCandidates() as $candidate) {
        if (file_exists($candidate)) {
            return $candidate;
        }
    }

    return '';
}

function purchaseEmailWpLoadPath() {
    $resolved = purchaseEmailResolveWpLoadPath();
    if ($resolved !== '') {
        return $resolved;
    }

    $candidates = purchaseEmailWpLoadCandidates();
    return $candidates[0];
}

function purchaseEmailWpMailerSecret() {
    $value = getenv('DIAGRAMS_WP_MAILER_SHARED_SECRET');
    if ($value !== false && trim($value) !== '') {
        return trim($value);
    }

    if (defined('ADMIN_SECRET') && trim((string) ADMIN_SECRET) !== '') {
        return trim((string) ADMIN_SECRET);
    }

    if (defined('DIAGRAMS_WP_MAILER_SHARED_SECRET') && trim((string) DIAGRAMS_WP_MAILER_SHARED_SECRET) !== '') {
        return trim((string) DIAGRAMS_WP_MAILER_SHARED_SECRET);
    }

    if (defined('PAYPAL_SECRET') && trim((string) PAYPAL_SECRET) !== '') {
        return hash_hmac('sha256', purchaseEmailAppSlug() . '|wp-mailer', (string) PAYPAL_SECRET);
    }

    return '';
}

function purchaseEmailAllowPhpMailFallback() {
    $value = getenv('DIAGRAMS_ALLOW_PHP_MAIL_FALLBACK');
    if ($value !== false && trim($value) !== '') {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    if (defined('DIAGRAMS_ALLOW_PHP_MAIL_FALLBACK')) {
        return (bool) DIAGRAMS_ALLOW_PHP_MAIL_FALLBACK;
    }

    return count(purchaseEmailWpMailerEndpoints()) === 0;
}

function purchaseEmailLogPath() {
    return __DIR__ . '/email-log.txt';
}

function purchaseEmailLog($event, array $context = []) {
    $line = date('Y-m-d H:i:s') . ' | Event: ' . $event;

    $orderedKeys = [
        'transport',
        'recipient_type',
        'to',
        'buyer_email',
        'serial_number',
        'paypal_order_id',
        'purchase_id',
        'app_slug',
        'http_code',
        'sent',
        'details',
    ];

    foreach ($orderedKeys as $key) {
        if (!array_key_exists($key, $context)) {
            continue;
        }

        $value = $context[$key];
        if ($value === null || $value === '') {
            continue;
        }

        if (is_bool($value)) {
            $value = $value ? 'YES' : 'NO';
        } elseif (is_array($value)) {
            $value = json_encode($value);
        }

        $line .= ' | ' . $key . ': ' . str_replace(["\r", "\n"], [' ', ' '], (string) $value);
    }

    @file_put_contents(purchaseEmailLogPath(), $line . "\n", FILE_APPEND);
}

function purchaseEmailAppName() {
    return defined('APP_NAME') ? APP_NAME : 'Diagrams App';
}

function purchaseEmailSiteName() {
    return defined('SITE_NAME') ? SITE_NAME : purchaseEmailAppName();
}

function purchaseEmailProductName() {
    $value = getenv('DIAGRAMS_PRODUCT_NAME');
    if ($value !== false && trim($value) !== '') {
        return trim($value);
    }

    return purchaseEmailAppName();
}

function purchaseEmailOrderDescription() {
    $value = getenv('DIAGRAMS_ORDER_DESCRIPTION');
    if ($value !== false && trim($value) !== '') {
        return trim($value);
    }

    return purchaseEmailProductName() . ' - Lifetime License';
}

function purchaseEmailOrderCustomId() {
    $value = getenv('DIAGRAMS_ORDER_CUSTOM_ID');
    if ($value !== false && trim($value) !== '') {
        return trim($value);
    }

    return purchaseEmailAppSlug() . '-serial-license';
}

function purchaseEmailOrderReferenceId() {
    $value = getenv('DIAGRAMS_ORDER_REFERENCE_ID');
    if ($value !== false && trim($value) !== '') {
        return trim($value);
    }

    return purchaseEmailAppSlug() . '-license';
}

function purchaseEmailAdminAddress() {
    if (defined('ADMIN_EMAIL')) {
        return ADMIN_EMAIL;
    }

    $backup = purchaseEmailBackupRecipient();
    return $backup !== '' ? $backup : 'admin@selfhelpprojects.com';
}

function buildPurchaseEmailMessage(array $purchase, $recipientType = 'buyer') {
    $serial = trim((string) ($purchase['serial_number'] ?? $purchase['serial'] ?? ''));
    $buyerEmail = trim((string) ($purchase['buyer_email'] ?? $purchase['paypal_payer_email'] ?? ''));
    $orderId = trim((string) ($purchase['paypal_order_id'] ?? ''));
    $purchaseId = trim((string) ($purchase['id'] ?? $purchase['purchase_id'] ?? ''));
    // Use the current customer-facing product name while preserving legacy
    // PayPal order identifiers and server-side purchase metadata.
    $appName = 'Our Stories Across Generations';
    $productName = 'Our Stories Across Generations';
    $adminEmail = purchaseEmailAdminAddress();

    $subject = 'Your ' . $appName . ' Serial Number';
    $body  = 'Thank you for purchasing ' . $productName . "!\r\n\r\n";
    $body .= "Your serial number is:\r\n\r\n";
    $body .= '    ' . $serial . "\r\n\r\n";
    $body .= "IMPORTANT: Use Microsoft Edge or Google Chrome to install the app.\r\n";
    $body .= "Safari, Firefox, and other browsers do not support the installation process.\r\n\r\n";
    $body .= "INSTALL AND ACTIVATE YOUR APP:\r\n";
    $body .= "1. On the computer where you want to install the app, open Microsoft Edge or Google Chrome.\r\n";
    $body .= "2. Visit this installation page:\r\n";
    $installUrl = defined('APP_INSTALL_URL') ? APP_INSTALL_URL : 'https://selfhelpprojects.com/offlinePWA/working-ecoMap-2.html';
    $body .= $installUrl . "\r\n";
    $body .= "3. Click Install and follow the browser's installation instructions.\r\n";
    $body .= "4. Open the installed app. In either the Life Story or Diagrams screen, click Activate License.\r\n";
    $body .= "5. Enter your serial number, review and accept the End User Agreement, and complete activation.\r\n";
    $body .= "6. Confirm that both screens show Licensed / License Active.\r\n\r\n";
    $body .= "If the app is already installed, skip steps 1-3 and activate directly from the installed app.\r\n\r\n";
    $body .= "OFFLINE USE AND PRIVACY:\r\n";
    $body .= "The app is designed to work offline after installation. Information entered while the app is connected to the internet is not private. For confidential family information, disconnect from the internet before entering it.\r\n\r\n";

    if ($orderId !== '') {
        $body .= 'PayPal order reference: ' . $orderId . "\r\n";
    }

    if ($purchaseId !== '') {
        $body .= 'Purchase record ID: ' . $purchaseId . "\r\n";
    }

    $body .= 'Questions? Contact ' . $adminEmail . "\r\n";

    if ($recipientType === 'admin') {
        $subject = '[Backup copy] ' . $subject;
        $adminBody  = 'Backup copy for the ' . $productName . " purchase email flow.\r\n";
        if ($buyerEmail !== '') {
            $adminBody .= 'Buyer email: ' . $buyerEmail . "\r\n";
        }
        $adminBody .= 'App scope: ' . purchaseEmailAppSlug() . "\r\n\r\n";
        $body = $adminBody . $body;
    }

    $headers = [
        'From: ' . purchaseEmailSiteName() . ' <' . $adminEmail . '>',
        'Reply-To: ' . $adminEmail,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'X-Mailer: PHP/' . phpversion(),
        'X-PWA-App: ' . purchaseEmailAppSlug(),
        'X-Recipient-Type: ' . $recipientType,
    ];

    if ($purchaseId !== '') {
        $headers[] = 'X-Purchase-Id: ' . $purchaseId;
    }

    if ($orderId !== '') {
        $headers[] = 'X-PayPal-Order-Id: ' . $orderId;
    }

    return [
        'subject' => $subject,
        'body' => $body,
        'headers' => $headers,
    ];
}

function purchaseEmailOrderMatchesExpectedApp(array $purchaseUnit) {
    $expectedCustomId = purchaseEmailOrderCustomId();
    $expectedReferenceId = purchaseEmailOrderReferenceId();
    $expectedDescription = purchaseEmailOrderDescription();
    $customId = trim((string) ($purchaseUnit['custom_id'] ?? ''));
    $referenceId = trim((string) ($purchaseUnit['reference_id'] ?? ''));
    $description = trim((string) ($purchaseUnit['description'] ?? ''));

    $checked = 0;
    if ($customId !== '') {
        $checked++;
        if (!hash_equals($expectedCustomId, $customId)) {
            return false;
        }
    }

    if ($referenceId !== '') {
        $checked++;
        if (!hash_equals($expectedReferenceId, $referenceId)) {
            return false;
        }
    }

    if ($description !== '') {
        $checked++;
        if (!hash_equals($expectedDescription, $description)) {
            return false;
        }
    }

    return $checked > 0;
}

function normalizeMailHeaders(array $headers) {
    return implode("\r\n", $headers) . "\r\n";
}

function dispatchPurchaseEmail($to, array $message, array $purchase, $recipientType = 'buyer') {
    $result = [
        'sent' => false,
        'transport' => 'mail',
        'details' => '',
        'http_code' => null,
    ];

    $logContext = [
        'recipient_type' => $recipientType,
        'to' => $to,
        'buyer_email' => trim((string) ($purchase['buyer_email'] ?? $purchase['paypal_payer_email'] ?? '')),
        'serial_number' => trim((string) ($purchase['serial_number'] ?? $purchase['serial'] ?? '')),
        'paypal_order_id' => trim((string) ($purchase['paypal_order_id'] ?? '')),
        'purchase_id' => trim((string) ($purchase['id'] ?? $purchase['purchase_id'] ?? '')),
        'app_slug' => purchaseEmailAppSlug(),
    ];

    if (empty($to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $result['details'] = 'Invalid recipient email';
        purchaseEmailLog('email_skipped', $logContext + ['transport' => $result['transport'], 'details' => $result['details']]);
        return $result;
    }

    $wpEndpoints = purchaseEmailWpMailerEndpoints();
    if (!empty($wpEndpoints) && function_exists('curl_init')) {
        $sharedSecret = purchaseEmailWpMailerSecret();
        $payload = [
            'secret' => $sharedSecret,
            'shared_secret' => $sharedSecret,
            'app_slug' => purchaseEmailAppSlug(),
            'recipient_type' => $recipientType,
            'to' => $to,
            'subject' => $message['subject'],
            'body' => $message['body'],
            'headers' => $message['headers'],
            'purchase' => [
                'id' => $purchase['id'] ?? $purchase['purchase_id'] ?? null,
                'serial_number' => $purchase['serial_number'] ?? $purchase['serial'] ?? null,
                'paypal_order_id' => $purchase['paypal_order_id'] ?? null,
                'buyer_email' => $purchase['buyer_email'] ?? $purchase['paypal_payer_email'] ?? null,
                'product_name' => $purchase['product_name'] ?? purchaseEmailProductName(),
                'purchase_unit_custom_id' => $purchase['purchase_unit_custom_id'] ?? null,
                'purchase_unit_reference_id' => $purchase['purchase_unit_reference_id'] ?? null,
                'purchase_unit_description' => $purchase['purchase_unit_description'] ?? purchaseEmailOrderDescription(),
            ],
        ];

        foreach ($wpEndpoints as $wpEndpoint) {
            $result['transport'] = 'wordpress-mailer';

            $ch = curl_init($wpEndpoint);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Accept: application/json',
                ],
                CURLOPT_TIMEOUT => 30,
            ]);

            $response = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            $result['http_code'] = $httpCode;
            if ($curlError !== '') {
                $result['sent'] = false;
                $result['details'] = 'Bridge ' . $wpEndpoint . ' cURL error: ' . $curlError;
            } else {
                $json = json_decode((string) $response, true);
                $result['sent'] = ($httpCode >= 200 && $httpCode < 300 && (!is_array($json) || !isset($json['success']) || $json['success']));
                $result['details'] = is_array($json)
                    ? (($json['message'] ?? '') !== '' ? (string) $json['message'] : 'WordPress mailer response OK')
                    : ('Bridge ' . $wpEndpoint . ' returned HTTP ' . $httpCode);
            }

            purchaseEmailLog('email_attempt', $logContext + [
                'transport' => $result['transport'],
                'http_code' => $result['http_code'],
                'sent' => $result['sent'],
                'details' => $result['details'],
            ]);

            if ($result['sent']) {
                return $result;
            }
        }
    } elseif (!empty($wpEndpoints)) {
        $result['transport'] = 'wordpress-mailer';
        $result['details'] = 'WordPress mailer endpoint configured, but cURL is unavailable';
        purchaseEmailLog('email_attempt', $logContext + [
            'transport' => $result['transport'],
            'sent' => $result['sent'],
            'details' => $result['details'],
        ]);
    }

    if (!purchaseEmailAllowPhpMailFallback()) {
        $result['transport'] = !empty($wpEndpoints) ? 'wordpress-mailer' : 'mail';
        if ($result['details'] === '') {
            $result['details'] = !empty($wpEndpoints)
                ? 'WordPress mailer failed and PHP mail fallback is disabled'
                : 'PHP mail fallback is disabled';
        } else {
            $result['details'] .= '; PHP mail fallback is disabled';
        }
        purchaseEmailLog('email_fallback_skipped', $logContext + [
            'transport' => $result['transport'],
            'http_code' => $result['http_code'],
            'sent' => false,
            'details' => $result['details'],
        ]);
        return $result;
    }

    $headersText = normalizeMailHeaders($message['headers']);
    $result['transport'] = 'mail';
    $result['sent'] = @mail($to, $message['subject'], $message['body'], $headersText);
    $result['details'] = $result['sent'] ? 'PHP mail accepted' : 'PHP mail failed';

    purchaseEmailLog('email_attempt', $logContext + [
        'transport' => $result['transport'],
        'sent' => $result['sent'],
        'details' => $result['details'],
    ]);

    return $result;
}

function sendPurchaseSerialEmails(array $purchase) {
    $results = [];

    $buyerEmail = trim((string) ($purchase['buyer_email'] ?? $purchase['paypal_payer_email'] ?? ''));
    $buyerMessage = buildPurchaseEmailMessage($purchase, 'buyer');
    $results['buyer'] = dispatchPurchaseEmail($buyerEmail, $buyerMessage, $purchase, 'buyer');

    $backupEmail = trim((string) purchaseEmailBackupRecipient());
    if ($backupEmail !== '' && strcasecmp($backupEmail, $buyerEmail) !== 0) {
        $adminMessage = buildPurchaseEmailMessage($purchase, 'admin');
        $results['admin'] = dispatchPurchaseEmail($backupEmail, $adminMessage, $purchase, 'admin');
    } else {
        $results['admin'] = [
            'sent' => false,
            'transport' => 'skipped',
            'details' => 'Backup copy skipped',
            'http_code' => null,
        ];
    }

    return $results;
}
