<?php
declare(strict_types=1);

function mj_mail_encryption_key(): string
{
    if (!extension_loaded('openssl') || !function_exists('openssl_encrypt') || !function_exists('openssl_decrypt')) {
        throw new RuntimeException('The PHP OpenSSL extension is required to encrypt SMTP credentials.');
    }

    $configuredKey = getenv('MIMI_APP_KEY');
    if (!is_string($configuredKey) || strlen($configuredKey) < 32) {
        throw new RuntimeException('MIMI_APP_KEY must be configured with at least 32 characters.');
    }

    return hash('sha256', $configuredKey, true);
}

function mj_encrypt_mail_secret(string $secret): string
{
    if (!function_exists('openssl_encrypt')) {
        throw new RuntimeException('The PHP OpenSSL extension is required to encrypt SMTP credentials.');
    }

    $nonce = random_bytes(12);
    $tag = '';
    $ciphertext = openssl_encrypt(
        $secret,
        'aes-256-gcm',
        mj_mail_encryption_key(),
        OPENSSL_RAW_DATA,
        $nonce,
        $tag
    );
    if ($ciphertext === false) {
        throw new RuntimeException('SMTP secret could not be encrypted.');
    }

    return 'enc:v1:' . base64_encode($nonce . $tag . $ciphertext);
}

function mj_decrypt_mail_secret(string $value): string
{
    if (!str_starts_with($value, 'enc:v1:')) {
        return '';
    }
    if (!function_exists('openssl_decrypt')) {
        throw new RuntimeException('The PHP OpenSSL extension is required to decrypt SMTP credentials.');
    }

    $payload = base64_decode(substr($value, 7), true);
    if (!is_string($payload) || strlen($payload) < 29) {
        throw new RuntimeException('Stored SMTP secret has an invalid encrypted format.');
    }
    $plaintext = openssl_decrypt(
        substr($payload, 28),
        'aes-256-gcm',
        mj_mail_encryption_key(),
        OPENSSL_RAW_DATA,
        substr($payload, 0, 12),
        substr($payload, 12, 16)
    );
    if (!is_string($plaintext)) {
        throw new RuntimeException('SMTP secret could not be decrypted; check MIMI_APP_KEY.');
    }

    return $plaintext;
}

function mj_load_phpmailer(): bool
{
    if (class_exists(\PHPMailer\PHPMailer\PHPMailer::class, false)) {
        return true;
    }
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (!is_file($autoload)) {
        return false;
    }
    require_once $autoload;
    return class_exists(\PHPMailer\PHPMailer\PHPMailer::class, false);
}

function mj_get_smtp_config(PDO $pdo): array
{
    $settings = [];
    $statement = $pdo->query(
        "SELECT setting_key, setting_value FROM site_settings
         WHERE setting_key IN (
            'official_email', 'smtp_host', 'smtp_port', 'smtp_username',
            'smtp_app_password', 'smtp_from_name'
         )"
    );
    foreach ($statement->fetchAll() as $row) {
        $settings[(string) $row['setting_key']] = (string) $row['setting_value'];
    }
    $storedSecret = $settings['smtp_app_password'] ?? '';
    $password = '';
    if ($storedSecret !== '') {
        try {
            $password = mj_decrypt_mail_secret($storedSecret);
        } catch (Throwable $exception) {
            error_log('Mimi Joki SMTP secret is unavailable: ' . $exception->getMessage());
        }
    }

    return [
        'official_email' => $settings['official_email'] ?? 'mimijoki200@gmail.com',
        'smtp_host' => $settings['smtp_host'] ?? 'smtp.gmail.com',
        'smtp_port' => $settings['smtp_port'] ?? '587',
        'smtp_username' => $settings['smtp_username'] ?? 'mimijoki200@gmail.com',
        'smtp_app_password' => $password,
        'smtp_secret_configured' => $password !== '',
        'smtp_from_name' => $settings['smtp_from_name'] ?? 'MIMI JOKI',
    ];
}

function mj_send_mail(
    PDO $pdo,
    string $toEmail,
    string $toName,
    string $subject,
    string $htmlBody,
    ?string $plainText = null
): bool {
    $toEmail = trim($toEmail);
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        error_log('Mimi Joki email skipped because its recipient address is invalid.');
        return false;
    }
    try {
        $config = mj_get_smtp_config($pdo);
        if (!$config['smtp_secret_configured']) {
            error_log('Mimi Joki email skipped because encrypted SMTP credentials are not configured.');
            return false;
        }
        if (!mj_load_phpmailer()) {
            error_log('Mimi Joki email skipped because PHPMailer is not installed; run composer install.');
            return false;
        }
        if ($config['smtp_host'] !== 'smtp.gmail.com'
            || !in_array($config['smtp_port'], ['465', '587'], true)
            || !filter_var($config['official_email'], FILTER_VALIDATE_EMAIL)
            || !filter_var($config['smtp_username'], FILTER_VALIDATE_EMAIL)
            || $config['smtp_username'] !== $config['official_email']) {
            error_log('Mimi Joki email skipped because Gmail SMTP configuration is invalid.');
            return false;
        }

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $config['smtp_username'];
        $mail->Password = $config['smtp_app_password'];
        $mail->Port = (int) $config['smtp_port'];
        $mail->SMTPSecure = $mail->Port === 465
            ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
            : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet = 'UTF-8';
        $mail->Timeout = 12;
        $mail->setFrom($config['official_email'], $config['smtp_from_name']);
        $mail->addReplyTo($config['official_email'], $config['smtp_from_name']);
        $mail->addAddress($toEmail, $toName !== '' ? $toName : $toEmail);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $htmlBody;
        $mail->AltBody = $plainText ?? trim(strip_tags(str_replace(
            ['<br>', '<br/>', '<br />', '</p>'],
            "\n",
            $htmlBody
        )));
        $mail->send();
        return true;
    } catch (Throwable $exception) {
        error_log('Mimi Joki email delivery failed: ' . $exception->getMessage());
        return false;
    }
}

function mj_notify_order_created(PDO $pdo, array $orderData): bool
{
    $customerName = (string) ($orderData['customer_name'] ?? 'Pelanggan');
    $orderCode = htmlspecialchars((string) ($orderData['order_code'] ?? '-'), ENT_QUOTES, 'UTF-8');
    $packageTitle = htmlspecialchars((string) ($orderData['package_title'] ?? '-'), ENT_QUOTES, 'UTF-8');
    $topic = htmlspecialchars((string) ($orderData['topic_title'] ?? '-'), ENT_QUOTES, 'UTF-8');
    $amount = 'Rp ' . number_format((float) ($orderData['total_amount'] ?? 0), 0, ',', '.');
    $quotePending = !empty($orderData['quote_pending']);
    $safeName = htmlspecialchars($customerName, ENT_QUOTES, 'UTF-8');
    $subject = 'Konfirmasi pesanan ' . $orderCode . ' — MIMI JOKI';
    $priceSummary = $quotePending
        ? 'Harga final: menunggu penawaran Admin'
        : "Total: <strong>{$amount}</strong>";
    $html = "<p>Halo <strong>{$safeName}</strong>, pesananmu sudah tercatat.</p>"
        . "<p>Kode: <strong>{$orderCode}</strong><br>Paket: {$packageTitle}<br>"
        . "Topik: {$topic}<br>{$priceSummary}</p>"
        . ($quotePending
            ? '<p>Admin akan mengirim penawaran harga final. Kamu dapat meninjau dan menyetujuinya dari dashboard sebelum membayar.</p>'
            : '<p>Silakan pantau pembayaran dan progres dari dashboard pelanggan.</p>');
    $sentToCustomer = mj_send_mail(
        $pdo,
        (string) ($orderData['customer_email'] ?? ''),
        $customerName,
        $subject,
        $html
    );

    try {
        $config = mj_get_smtp_config($pdo);
    } catch (Throwable $exception) {
        error_log('Mimi Joki administrator order notification could not load SMTP settings: ' . $exception->getMessage());
        return false;
    }
    $safeEmail = htmlspecialchars((string) ($orderData['customer_email'] ?? ''), ENT_QUOTES, 'UTF-8');
    $sentToAdmin = mj_send_mail(
        $pdo,
        $config['official_email'],
        $config['smtp_from_name'],
        '[Pesanan baru] ' . $orderCode,
        "<p>Pesanan baru dari {$safeName} ({$safeEmail}).</p><p>Kode {$orderCode} · {$packageTitle} · "
        . ($quotePending ? 'menunggu penawaran harga final' : $amount)
        . '</p>'
    );

    return $sentToCustomer && $sentToAdmin;
}

function mj_notify_order_status(PDO $pdo, array $statusData): bool
{
    $customerName = (string) ($statusData['customer_name'] ?? 'Pelanggan');
    $orderCode = htmlspecialchars((string) ($statusData['order_code'] ?? '-'), ENT_QUOTES, 'UTF-8');
    $status = htmlspecialchars((string) ($statusData['status_label'] ?? '-'), ENT_QUOTES, 'UTF-8');
    $note = trim((string) ($statusData['note'] ?? ''));
    $noteHtml = $note === '' ? '' : '<p>' . nl2br(htmlspecialchars($note, ENT_QUOTES, 'UTF-8')) . '</p>';

    return mj_send_mail(
        $pdo,
        (string) ($statusData['customer_email'] ?? ''),
        $customerName,
        'Pembaruan pesanan ' . $orderCode . ' — MIMI JOKI',
        '<p>Halo ' . htmlspecialchars($customerName, ENT_QUOTES, 'UTF-8') . ',</p>'
        . "<p>Status pesanan <strong>{$orderCode}</strong> diperbarui menjadi <strong>{$status}</strong>.</p>"
        . $noteHtml
    );
}
