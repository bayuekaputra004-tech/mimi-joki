<?php
declare(strict_types=1);

$builtIndex = __DIR__ . '/build/index.html';
if (!is_file($builtIndex)) {
    http_response_code(503);
    exit('Website belum dibuild. Jalankan npm run build sebelum menggunakan Apache.');
}

$html = file_get_contents($builtIndex);
if ($html === false) {
    http_response_code(500);
    exit('Website tidak dapat dimuat.');
}

$basePath = rtrim((string) (getenv('MIMI_BASE_PATH') ?: ''), '/');
if ($basePath !== '' && !preg_match('#^(/[A-Za-z0-9._~-]+)+$#', $basePath)) {
    http_response_code(500);
    exit('Konfigurasi MIMI_BASE_PATH tidak valid.');
}
$html = str_replace(
    ['src="/assets/', 'href="/assets/', 'href="/logo-mimi-joki.svg"'],
    ['src="' . $basePath . '/build/assets/', 'href="' . $basePath . '/build/assets/', 'href="' . $basePath . '/logo-mimi-joki.svg"'],
    $html
);
$baseMeta = '<meta name="mimi-base-path" content="' . htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') . '">';
ob_start();
require __DIR__ . '/includes/seo_head.php';
$seoHead = ob_get_clean();
if (!is_string($seoHead)) {
    http_response_code(500);
    exit('Metadata halaman tidak dapat dimuat.');
}
$html = preg_replace('~<title>.*?</title>|<meta\\s+name="description"[^>]*>~is', '', $html) ?? $html;
echo str_replace('</head>', $baseMeta . $seoHead . '</head>', $html);
