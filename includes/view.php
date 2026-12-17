<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';

function render_page_start(string $title): void
{
    $user = current_user();
    $siteName = 'MIMI JOKI';
    $logoUrl = app_url('logo-mimi-joki.svg');
    $primaryColor = '#376d57';
    $secondaryColor = '#285543';
    global $pdo;
    if ($pdo instanceof PDO) {
        $settings = [];
        $themeQuery = $pdo->query(
            "SELECT setting_key, setting_value FROM site_settings
             WHERE setting_key IN ('brand_name', 'site_logo', 'site_primary_color', 'site_secondary_color')"
        );
        foreach ($themeQuery->fetchAll() as $setting) {
            $settings[$setting['setting_key']] = (string) $setting['setting_value'];
        }
        $siteName = trim($settings['brand_name'] ?? $siteName) ?: $siteName;
        if (!empty($settings['site_logo'])) {
            $logoUrl = app_url('public-media.php?asset=logo');
        }
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $settings['site_primary_color'] ?? '')) {
            $primaryColor = strtolower($settings['site_primary_color']);
        }
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $settings['site_secondary_color'] ?? '')) {
            $secondaryColor = strtolower($settings['site_secondary_color']);
        }
    }
    $GLOBALS['mimi_site_name'] = $siteName;
    $compactSiteName = strtolower((string) preg_replace('/\s+/', '', $siteName));
    ?>
    <!doctype html>
    <html lang="id">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <meta name="theme-color" content="#fbfaf6">
      <meta name="robots" content="noindex, nofollow">
      <title><?= h($title) ?> — <?= h($siteName) ?></title>
      <link rel="icon" href="<?= h($logoUrl) ?>">
      <link rel="stylesheet" href="<?= h(app_url('app.css')) ?>">
      <style>:root{--green:<?= h($primaryColor) ?>;--green-dark:<?= h($secondaryColor) ?>}</style>
    </head>
    <body class="backend-page">
      <header class="backend-header">
        <a class="brand" href="<?= h(app_url('')) ?>" aria-label="MIMI JOKI beranda">
          <img class="brand-logo" src="<?= h($logoUrl) ?>" alt=""><span class="brand-name"><?= str_starts_with($compactSiteName, 'mimijoki') ? 'mimi<span>joki</span>' : h($siteName) ?></span>
        </a>
        <nav>
          <a href="<?= h(app_url('')) ?>">Beranda</a>
          <?php if ($user !== null): ?>
            <?php if ($user['role'] === 'user'): ?>
              <a href="<?= h(app_url('user/dashboard.php')) ?>">Pesanan saya</a>
            <?php elseif ($user['role'] === 'super_admin'): ?>
              <a href="<?= h(app_url('superadmin/dashboard.php')) ?>">Panel</a>
              <a href="<?= h(app_url('superadmin/website_editor.php')) ?>">Edit website</a>
              <a href="<?= h(app_url('superadmin/catalog.php')) ?>">Katalog</a>
              <a href="<?= h(app_url('superadmin/admins.php')) ?>">Admin</a>
              <a href="<?= h(app_url('superadmin/users.php')) ?>">Pelanggan</a>
              <a href="<?= h(app_url('admin/dashboard.php')) ?>">Pesanan</a>
              <a href="<?= h(app_url('superadmin/testimonials.php')) ?>">Testimoni</a>
              <a href="<?= h(app_url('superadmin/social_settings.php')) ?>">Kontak</a>
              <a href="<?= h(app_url('superadmin/smtp_settings.php')) ?>">Email</a>
              <a href="<?= h(app_url('superadmin/audit_logs.php')) ?>">Audit log</a>
            <?php elseif ($user['role'] === 'admin'): ?>
              <a href="<?= h(app_url('admin/dashboard.php')) ?>">Ruang kerja</a>
            <?php endif; ?>
            <form method="post" action="<?= h(app_url('logout.php')) ?>">
              <?= csrf_field() ?>
              <button class="backend-link" type="submit">Keluar</button>
            </form>
          <?php else: ?>
            <a href="<?= h(app_url('login.php')) ?>">Masuk</a>
          <?php endif; ?>
        </nav>
      </header>
      <main class="backend-main">
    <?php
}

function render_page_end(): void
{
    $siteName = is_string($GLOBALS['mimi_site_name'] ?? null)
        ? $GLOBALS['mimi_site_name']
        : 'MIMI JOKI';
    ?>
      </main>
      <footer class="backend-footer">© <?= date('Y') ?> <?= h($siteName) ?> · Privasi dan komunikasimu kami jaga.</footer>
    </body>
    </html>
    <?php
}
