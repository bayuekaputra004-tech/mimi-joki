<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/seo.php';

header('Content-Type: text/plain; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

echo "User-agent: *\n";
echo "Allow: /\n";
foreach (['/config/', '/includes/', '/storage/', '/vendor/', '/node_modules/', '/src/', '/superadmin/', '/admin/', '/staff/', '/user/'] as $path) {
    echo 'Disallow: ' . $path . "\n";
}
echo 'Disallow: /login.php' . "\n";
echo 'Disallow: /register.php' . "\n";
echo 'Disallow: /logout.php' . "\n";
echo 'Disallow: /download.php' . "\n";
echo 'Disallow: /public-config.php' . "\n";
try {
    echo 'Sitemap: ' . mimi_seo_base_url() . "/sitemap.xml\n";
} catch (Throwable $exception) {
    error_log('Mimi Joki robots.txt sitemap URL could not be generated: ' . $exception->getMessage());
}
