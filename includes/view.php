<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';

function render_page_start(string $title): void
{
    $user = current_user();
    ?>
    <!doctype html>
    <html lang="id">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <meta name="theme-color" content="#fbfaf6">
      <meta name="robots" content="noindex, nofollow">
      <title><?= h($title) ?> — MIMI JOKI</title>
      <link rel="icon" type="image/png" href="<?= h(app_url('logo-mimi-joki.png')) ?>">
      <link rel="stylesheet" href="<?= h(app_url('app.css')) ?>">
    </head>
    <body class="backend-page">
      <header class="backend-header">
        <a class="brand" href="<?= h(app_url('')) ?>" aria-label="MIMI JOKI beranda">
          <img class="brand-logo" src="<?= h(app_url('logo-mimi-joki.png')) ?>" alt=""><span class="brand-name">mimi<span>joki</span></span>
        </a>
        <nav>
          <a href="<?= h(app_url('')) ?>">Beranda</a>
          <?php if ($user !== null): ?>
            <?php if ($user['role'] === 'user'): ?>
              <a href="<?= h(app_url('user/dashboard.php')) ?>">Pesanan saya</a>
            <?php elseif ($user['role'] === 'super_admin'): ?>
              <a href="<?= h(app_url('superadmin/dashboard.php')) ?>">Panel</a>
              <a href="<?= h(app_url('superadmin/catalog.php')) ?>">Katalog</a>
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
    ?>
      </main>
      <footer class="backend-footer">© <?= date('Y') ?> MIMI JOKI · Privasi dan komunikasimu kami jaga.</footer>
    </body>
    </html>
    <?php
}
