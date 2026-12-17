<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/audit.php';
require_once __DIR__ . '/../includes/view.php';

require_role(['super_admin']);
$user = current_user();
$fields = [
    'official_whatsapp' => 'WhatsApp',
    'livechat_greeting' => 'Sapaan live chat',
    'tiktok_url' => 'TikTok',
    'instagram_url' => 'Instagram',
    'telegram_url' => 'Telegram',
    'facebook_url' => 'Facebook',
    'youtube_url' => 'YouTube',
];
$hostAllowlist = [
    'tiktok_url' => ['tiktok.com'],
    'instagram_url' => ['instagram.com'],
    'telegram_url' => ['t.me', 'telegram.me'],
    'facebook_url' => ['facebook.com', 'fb.com'],
    'youtube_url' => ['youtube.com', 'youtu.be'],
];
$error = '';
$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $values = [];
    $whatsapp = preg_replace('/\D+/', '', input_string($_POST, 'official_whatsapp')) ?? '';
    if (str_starts_with($whatsapp, '0')) {
        $whatsapp = '62' . substr($whatsapp, 1);
    }
    $values['official_whatsapp'] = $whatsapp;
    $values['livechat_greeting'] = trim(input_string($_POST, 'livechat_greeting'));

    if (strlen($whatsapp) < 10 || strlen($whatsapp) > 15) {
        $error = 'Nomor WhatsApp harus berisi 10–15 digit termasuk kode negara.';
    } elseif ($values['livechat_greeting'] === '' || strlen($values['livechat_greeting']) > 500) {
        $error = 'Pesan sapaan wajib diisi dan maksimal 500 karakter.';
    } else {
        foreach ($hostAllowlist as $key => $allowedHosts) {
            $url = trim(input_string($_POST, $key));
            if ($url === '') {
                $values[$key] = '';
                continue;
            }
            $parts = parse_url($url);
            $parts = is_array($parts) ? $parts : [];
            $host = strtolower((string) ($parts['host'] ?? ''));
            $hostAllowed = false;
            foreach ($allowedHosts as $allowedHost) {
                if ($host === $allowedHost || str_ends_with($host, '.' . $allowedHost)) {
                    $hostAllowed = true;
                    break;
                }
            }
            if (!filter_var($url, FILTER_VALIDATE_URL) || ($parts['scheme'] ?? '') !== 'https'
                || !$hostAllowed || isset($parts['user']) || isset($parts['pass'])) {
                $error = 'Tautan ' . $fields[$key] . ' harus URL HTTPS valid dari platform tersebut.';
                break;
            }
            $values[$key] = $url;
        }
    }

    if ($error === '') {
        try {
            $upsert = $pdo->prepare(
                'INSERT INTO site_settings (setting_key, setting_value)
                 VALUES (:setting_key, :setting_value)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
            );
            $pdo->beginTransaction();
            foreach ($values as $key => $value) {
                $upsert->execute(['setting_key' => $key, 'setting_value' => $value]);
            }
            $pdo->commit();
            log_activity($pdo, (int) $user['id'], 'update_social_settings', 'site_settings');
            $flash = 'Pengaturan WhatsApp, live chat, dan sosial media berhasil disimpan.';
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Mimi Joki social settings update failed: ' . $exception->getMessage());
            $error = 'Pengaturan belum dapat disimpan. Silakan coba kembali.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && input_string($_GET, 'saved') === '1') {
    $flash = 'Pengaturan berhasil disimpan.';
}
if ($flash !== '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Location: ' . app_url('superadmin/social_settings.php?saved=1'), true, 303);
    exit;
}

$current = [];
foreach ($pdo->query(
    "SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN
     ('official_whatsapp', 'livechat_greeting', 'tiktok_url', 'instagram_url',
      'telegram_url', 'facebook_url', 'youtube_url')"
)->fetchAll() as $setting) {
    $current[$setting['setting_key']] = (string) $setting['setting_value'];
}
foreach ($values ?? [] as $key => $value) {
    if ($error !== '') {
        $current[$key] = $value;
    }
}

render_page_start('Pengaturan live chat & sosial media');
?>
<section class="content-card order-form">
  <div class="content-heading">
    <div><div class="eyebrow">KONTAK PUBLIK</div><h1>Live chat &amp; sosial media</h1><p>Perbarui saluran kontak yang tampil di landing page.</p></div>
    <a class="secondary-link" href="<?= h(app_url('superadmin/dashboard.php')) ?>">Panel Super Admin</a>
  </div>
  <?php if ($flash !== ''): ?><div class="alert-success" role="status"><?= h($flash) ?></div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="alert-error" role="alert"><?= h($error) ?></div><?php endif; ?>
  <form method="post" class="form-stack">
    <?= csrf_field() ?>
    <label class="form-field">Nomor WhatsApp resmi
      <input name="official_whatsapp" type="tel" inputmode="tel" maxlength="24" value="<?= h($current['official_whatsapp'] ?? '6282211697190') ?>" required>
      <span class="file-help">Masukkan kode negara, misalnya 6282211697190.</span>
    </label>
    <label class="form-field">Sapaan live chat
      <textarea name="livechat_greeting" maxlength="500" rows="3" required><?= h($current['livechat_greeting'] ?? 'Halo! Ada yang bisa kami bantu terkait tugas atau skripsi Anda?') ?></textarea>
    </label>
    <div class="form-grid">
      <?php foreach (array_keys($hostAllowlist) as $key): ?>
        <label class="form-field"><?= h($fields[$key]) ?> URL
          <input name="<?= h($key) ?>" type="url" maxlength="500" value="<?= h($current[$key] ?? '') ?>" placeholder="https://">
        </label>
      <?php endforeach; ?>
    </div>
    <span class="file-help">Tautan harus menggunakan HTTPS dan domain resmi platform terkait. Kosongkan untuk menyembunyikan.</span>
    <button class="primary-button" type="submit">Simpan pengaturan</button>
  </form>
</section>
<?php render_page_end(); ?>
