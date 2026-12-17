<?php
declare(strict_types=1);

function mj_normalize_wa_number(string $raw, string $fallback = '6282211697190'): string
{
    $digits = preg_replace('/\D+/', '', $raw) ?? '';
    if ($digits === '') {
        $digits = preg_replace('/\D+/', '', $fallback) ?? '6282211697190';
    }
    if (str_starts_with($digits, '0')) {
        return '62' . substr($digits, 1);
    }
    if (str_starts_with($digits, '62')) {
        return $digits;
    }
    return '62' . $digits;
}

function mj_get_official_wa(?PDO $pdo = null): string
{
    $raw = '6282211697190';
    if ($pdo instanceof PDO) {
        try {
            $statement = $pdo->query(
                "SELECT setting_value FROM site_settings
                 WHERE setting_key = 'official_whatsapp' LIMIT 1"
            );
            $value = $statement->fetchColumn();
            if (is_string($value) && trim($value) !== '') {
                $raw = trim($value);
            }
        } catch (Throwable $exception) {
            error_log('Mimi Joki WhatsApp setting lookup failed: ' . $exception->getMessage());
        }
    }

    return mj_normalize_wa_number($raw);
}

function mj_build_wa_consult_url(string $waNumber, array $context = []): string
{
    $lines = ['Halo Admin MIMI JOKI, saya ingin konsultasi layanan.'];
    $labels = [
        'customer_name' => 'Nama',
        'order_code' => 'Kode Pesanan',
        'package_title' => 'Paket',
        'topic_title' => 'Topik',
        'deadline' => 'Deadline',
        'notes' => 'Catatan',
    ];
    foreach ($labels as $key => $label) {
        $value = trim((string) ($context[$key] ?? ''));
        if ($value !== '') {
            $lines[] = $label . ': ' . preg_replace('/[\r\n]+/', ' ', $value);
        }
    }

    return 'https://wa.me/' . mj_normalize_wa_number($waNumber)
        . '?text=' . rawurlencode(implode("\n", $lines));
}
