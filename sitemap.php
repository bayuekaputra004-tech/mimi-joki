<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/seo.php';

header('Content-Type: application/xml; charset=UTF-8');
header('Cache-Control: public, max-age=3600');
header('X-Content-Type-Options: nosniff');

try {
    $siteUrl = mimi_seo_base_url();
    $modified = gmdate('Y-m-d');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url>
    <loc><?= htmlspecialchars($siteUrl . '/', ENT_XML1 | ENT_QUOTES, 'UTF-8') ?></loc>
    <lastmod><?= htmlspecialchars($modified, ENT_XML1, 'UTF-8') ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority>1.0</priority>
  </url>
</urlset>
    <?php
} catch (Throwable $exception) {
    error_log('Mimi Joki sitemap could not be generated: ' . $exception->getMessage());
    http_response_code(500);
    echo '<?xml version="1.0" encoding="UTF-8"?><error>Sitemap belum dapat dibuat.</error>';
}
