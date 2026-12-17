<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/upload.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/audit.php';
require_once __DIR__ . '/../includes/input.php';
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
$existingQrisImage = $pdo->query(
    "SELECT setting_value FROM site_settings WHERE setting_key = 'qris_image' LIMIT 1"
)->fetchColumn();
$existingQrisImage = is_string($existingQrisImage) ? $existingQrisImage : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $values = [];
    $whatsapp = preg_replace('/\D+/', '', input_string($_POST, 'official_whatsapp')) ?? '';
    if (str_starts_with($whatsapp, '0')) {
        $whatsapp = '62' . substr($whatsapp, 1);
    }
    $values['official_whatsapp'] = $whatsapp;
    $values['livechat_greeting'] = trim(input_string($_POST, 'livechat_greeting'));
    $values['bank_info'] = trim(input_string($_POST, 'bank_info'));
    $values['qris_info'] = trim(input_string($_POST, 'qris_info'));

    if (strlen($whatsapp) < 10 || strlen($whatsapp) > 15) {
        $error = 'Nomor WhatsApp harus berisi 10–15 digit termasuk kode negara.';
    } elseif ($values['livechat_greeting'] === '' || text_character_length($values['livechat_greeting']) > 500) {
        $error = 'Pesan sapaan wajib diisi dan maksimal 500 karakter.';
    } elseif (text_character_length($values['bank_info']) > 1000) {
        $error = 'Informasi rekening maksimal 1000 karakter.';
    } elseif (text_character_length($values['qris_info']) > 500) {
        $error = 'Petunjuk QRIS maksimal 500 karakter.';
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
        $uploadedQris = null;
        $oldQrisImage = $existingQrisImage;
        try {
            $qrisFile = $_FILES['qris_image'] ?? [];
            $qrisUploadError = $qrisFile['error'] ?? UPLOAD_ERR_NO_FILE;
            if ($qrisUploadError !== UPLOAD_ERR_NO_FILE) {
                $uploadedQris = handle_secure_upload($qrisFile, 'site-media');
                $qrisExtension = strtolower(pathinfo($uploadedQris['original_name'], PATHINFO_EXTENSION));
                if (!in_array($qrisExtension, ['jpg', 'jpeg', 'png'], true)) {
                    remove_stored_upload($uploadedQris['path']);
                    $uploadedQris = null;
                    throw new RuntimeException('QRIS harus berupa gambar JPG atau PNG.');
                }
                $values['qris_image'] = $uploadedQris['path'];
            } elseif (input_string($_POST, 'remove_qris_image') === '1') {
                $values['qris_image'] = '';
            }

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
            if ($oldQrisImage !== '' && isset($values['qris_image']) && $values['qris_image'] !== $oldQrisImage) {
                remove_stored_upload($oldQrisImage);
            }
            log_activity($pdo, (int) $user['id'], 'update_social_settings', 'site_settings');
            $flash = 'Pengaturan kontak, pembayaran, dan QRIS berhasil disimpan.';
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (is_array($uploadedQris) && isset($uploadedQris['path'])) {
                remove_stored_upload($uploadedQris['path']);
            }
            error_log('Mimi Joki social settings update failed: ' . $exception->getMessage());
            $error = $exception instanceof RuntimeException && str_starts_with($exception->getMessage(), 'QRIS')
                ? $exception->getMessage()
                : 'Pengaturan belum dapat disimpan. Silakan coba kembali.';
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
     ('official_whatsapp', 'livechat_greeting', 'bank_info', 'qris_info', 'qris_image', 'tiktok_url', 'instagram_url',
      'telegram_url', 'facebook_url', 'youtube_url')"
)->fetchAll() as $setting) {
    $current[$setting['setting_key']] = (string) $setting['setting_value'];
}
foreach ($values ?? [] as $key => $value) {
    if ($error !== '') {
        $current[$key] = $value;
    }
}

render_page_start('Pengaturan kontak & pembayaran');
?>
<section class="content-card order-form">
  <div class="content-heading">
    <div><div class="eyebrow">KONTAK &amp; PEMBAYARAN</div><h1>Kontak, rekening &amp; QRIS</h1><p>Atur saluran kontak dan metode pembayaran resmi yang ditampilkan kepada pelanggan.</p></div>
    <a class="secondary-link" href="<?= h(app_url('superadmin/dashboard.php')) ?>">Panel Super Admin</a>
  </div>
  <?php if ($flash !== ''): ?><div class="alert-success" role="status"><?= h($flash) ?></div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="alert-error" role="alert"><?= h($error) ?></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" class="form-stack">
    <?= csrf_field() ?>
    <label class="form-field">Nomor WhatsApp resmi
      <input name="official_whatsapp" type="tel" inputmode="tel" maxlength="24" value="<?= h($current['official_whatsapp'] ?? '6282211697190') ?>" required>
      <span class="file-help">Masukkan kode negara, misalnya 6282211697190.</span>
    </label>
    <label class="form-field">Sapaan live chat
      <textarea name="livechat_greeting" maxlength="500" rows="3" required><?= h($current['livechat_greeting'] ?? 'Halo! Ada yang bisa kami bantu terkait tugas atau skripsi Anda?') ?></textarea>
    </label>
    <label class="form-field">Informasi rekening pembayaran
      <textarea name="bank_info" maxlength="1000" rows="4" placeholder="Contoh: Bank, nomor rekening, dan nama pemilik"><?= h($current['bank_info'] ?? '') ?></textarea>
      <span class="file-help">Opsional jika QRIS digunakan. Tampilkan hanya rekening resmi milik usaha.</span>
    </label>
    <div class="form-field">Gambar QRIS statis
      <input type="file" name="qris_image" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
      <span class="file-help">Unggah QRIS resmi merchant dalam format JPG atau PNG, maksimal 10 MB. Pelanggan akan melihat gambar ini di halaman pembayaran.</span>
      <?php if (!empty($current['qris_image'])): ?>
        <img class="qris-admin-preview" src="<?= h(app_url('public-media.php?asset=qris')) ?>" alt="QRIS yang saat ini ditampilkan">
        <label class="internal-toggle"><input type="checkbox" name="remove_qris_image" value="1"> Hapus gambar QRIS saat ini</label>
      <?php endif; ?>
    </div>
    <label class="form-field">Petunjuk pembayaran QRIS
      <textarea name="qris_info" maxlength="500" rows="3" placeholder="Scan QRIS, masukkan nominal persis seperti tagihan, lalu unggah bukti pembayaran."><?= h($current['qris_info'] ?? '') ?></textarea>
      <span class="file-help">Pembayaran QRIS statis tetap perlu mengunggah bukti dan diverifikasi Super Admin secara manual.</span>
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
