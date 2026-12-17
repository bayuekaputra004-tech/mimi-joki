<?php
declare(strict_types=1);

require_once __DIR__ . '/seo.php';

$seoTitle = 'MIMI JOKI — Teman Perjalanan Akademikmu';
$seoDescription = 'Konsultasikan layanan olah data, presentasi, formatting dokumen, dan pendampingan tugas akademik bersama MIMI JOKI.';
$seoUrl = mimi_seo_base_url() . '/';
$seoImage = mimi_seo_base_url() . '/logo-mimi-joki.png';
$seoIsLocal = preg_match('~^https?://(?:localhost|127\\.0\\.0\\.1|\\[::1\\])(?::\\d+)?(?:/|$)~i', $seoUrl) === 1;
$seoRobots = $seoIsLocal ? 'noindex, nofollow' : 'index, follow, max-image-preview:large';
$seoSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'ProfessionalService',
    'name' => 'MIMI JOKI',
    'url' => $seoUrl,
    'image' => $seoImage,
    'description' => $seoDescription,
    'email' => 'mimijoki200@gmail.com',
    'areaServed' => [
        '@type' => 'Country',
        'name' => 'Indonesia',
    ],
    'serviceType' => [
        'Konsultasi akademik',
        'Olah data statistik',
        'Presentasi',
        'Formatting dokumen',
    ],
];
?>
<title><?= mimi_seo_escape($seoTitle) ?></title>
<meta name="description" content="<?= mimi_seo_escape($seoDescription) ?>">
<meta name="robots" content="<?= mimi_seo_escape($seoRobots) ?>">
<link rel="canonical" href="<?= mimi_seo_escape($seoUrl) ?>">
<meta property="og:type" content="website">
<meta property="og:locale" content="id_ID">
<meta property="og:site_name" content="MIMI JOKI">
<meta property="og:title" content="<?= mimi_seo_escape($seoTitle) ?>">
<meta property="og:description" content="<?= mimi_seo_escape($seoDescription) ?>">
<meta property="og:url" content="<?= mimi_seo_escape($seoUrl) ?>">
<meta property="og:image" content="<?= mimi_seo_escape($seoImage) ?>">
<meta property="og:image:type" content="image/png">
<meta property="og:image:width" content="768">
<meta property="og:image:height" content="768">
<meta name="twitter:card" content="summary">
<meta name="twitter:title" content="<?= mimi_seo_escape($seoTitle) ?>">
<meta name="twitter:description" content="<?= mimi_seo_escape($seoDescription) ?>">
<meta name="twitter:image" content="<?= mimi_seo_escape($seoImage) ?>">
<script type="application/ld+json"><?= json_encode($seoSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>
