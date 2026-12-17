<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/site_content.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

try {
    $categories = $pdo->query(
        'SELECT id, name, slug, sort_order
         FROM service_categories
         WHERE is_active = 1
         ORDER BY sort_order ASC, id ASC'
    )->fetchAll();
    $packages = $pdo->query(
        'SELECT p.id, p.category_id, p.title, p.price_type, p.base_price, p.max_price,
                p.max_revisions, p.unit_label, p.description
         FROM service_packages p
         JOIN service_categories c ON c.id = p.category_id
         WHERE p.is_active = 1 AND c.is_active = 1
         ORDER BY c.sort_order ASC, p.base_price ASC, p.id ASC'
    )->fetchAll();
    $settings = [];
    $contentDefaults = site_content_defaults();
    $settingKeys = array_merge(array_keys($contentDefaults), [
        'brand_name', 'official_whatsapp', 'instagram_handle', 'tiktok_handle', 'bank_info',
        'tiktok_url', 'instagram_url', 'telegram_url', 'facebook_url', 'youtube_url',
        'livechat_greeting', 'site_logo', 'site_poster', 'site_primary_color', 'site_secondary_color',
    ]);
    $settingPlaceholders = implode(',', array_fill(0, count($settingKeys), '?'));
    $settingsQuery = $pdo->prepare(
        "SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ({$settingPlaceholders})"
    );
    $settingsQuery->execute($settingKeys);
    foreach ($settingsQuery->fetchAll() as $setting) {
        $settings[$setting['setting_key']] = $setting['setting_value'];
    }
    $socialHostAllowlist = [
        'tiktok_url' => ['tiktok.com'],
        'instagram_url' => ['instagram.com'],
        'telegram_url' => ['t.me', 'telegram.me'],
        'facebook_url' => ['facebook.com', 'fb.com'],
        'youtube_url' => ['youtube.com', 'youtu.be'],
    ];
    $safeSocialUrls = [];
    foreach ($socialHostAllowlist as $key => $allowedHosts) {
        $url = (string) ($settings[$key] ?? '');
        $parts = $url === '' ? false : parse_url($url);
        $parts = is_array($parts) ? $parts : [];
        $host = strtolower((string) ($parts['host'] ?? ''));
        $allowed = false;
        foreach ($allowedHosts as $allowedHost) {
            if ($host === $allowedHost || str_ends_with($host, '.' . $allowedHost)) {
                $allowed = true;
                break;
            }
        }
        $safeSocialUrls[$key] = $parts !== []
            && ($parts['scheme'] ?? '') === 'https'
            && $allowed
            && !isset($parts['user'])
            && !isset($parts['pass'])
            && filter_var($url, FILTER_VALIDATE_URL) !== false
                ? $url
                : '';
    }

    $testimonials = $pdo->query(
        "SELECT t.rating, t.comment, p.title AS package_title,
                SUBSTRING_INDEX(TRIM(u.full_name), ' ', 1) AS display_name
         FROM testimonials t
         JOIN users u ON u.id = t.user_id
         JOIN orders o ON o.id = t.order_id
         JOIN service_packages p ON p.id = o.package_id
         WHERE t.is_published = 1
         ORDER BY t.created_at DESC, t.id DESC
         LIMIT 6"
    )->fetchAll();

    echo json_encode([
        'categories' => array_map(static fn(array $category): array => [
            'id' => (int) $category['id'],
            'name' => $category['name'],
            'slug' => $category['slug'],
        ], $categories),
        'packages' => array_map(static fn(array $package): array => [
            'id' => (int) $package['id'],
            'category_id' => (int) $package['category_id'],
            'title' => $package['title'],
            'price_type' => $package['price_type'],
            'base_price' => (float) $package['base_price'],
            'max_price' => $package['max_price'] === null ? null : (float) $package['max_price'],
            'max_revisions' => (int) $package['max_revisions'],
            'unit_label' => $package['unit_label'],
            'description' => $package['description'],
        ], $packages),
        'settings' => [
            'brand_name' => $settings['brand_name'] ?? 'MIMI JOKI',
            'official_whatsapp' => preg_replace('/\D+/', '', $settings['official_whatsapp'] ?? '6282211697190'),
            'instagram_handle' => $settings['instagram_handle'] ?? '',
            'tiktok_handle' => $settings['tiktok_handle'] ?? '',
            'bank_info' => $settings['bank_info'] ?? '',
            'livechat_greeting' => $settings['livechat_greeting'] ?? 'Halo! Ada yang bisa kami bantu terkait tugas atau skripsi Anda?',
            'logo_url' => !empty($settings['site_logo']) ? '/public-media.php?asset=logo' : '/logo-mimi-joki.svg',
            'poster_url' => !empty($settings['site_poster']) ? '/public-media.php?asset=poster' : '/poster-mimi-joki.png',
            'primary_color' => preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($settings['site_primary_color'] ?? ''))
                ? strtolower($settings['site_primary_color'])
                : '#376d57',
            'secondary_color' => preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($settings['site_secondary_color'] ?? ''))
                ? strtolower($settings['site_secondary_color'])
                : '#285543',
            'content' => array_merge($contentDefaults, array_intersect_key($settings, $contentDefaults)),
            'social_links' => $safeSocialUrls,
        ],
        'testimonials' => array_map(static fn(array $testimonial): array => [
            'rating' => (int) $testimonial['rating'],
            'comment' => $testimonial['comment'],
            'package_title' => $testimonial['package_title'],
            'display_name' => $testimonial['display_name'],
        ],
        $testimonials),
    ], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $exception) {
    error_log('Mimi Joki public catalog could not be loaded: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Katalog belum dapat dimuat.']);
}
