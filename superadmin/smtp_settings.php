<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/audit.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/view.php';

require_role(['super_admin']);
$user = current_user();
$error = '';
$flash = '';
$testEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = input_string($_POST, 'action');
    $officialEmail = strtolower(trim(input_string($_POST, 'official_email')));
    $smtpUsername = strtolower(trim(input_string($_POST, 'smtp_username')));
    $fromName = trim(input_string($_POST, 'smtp_from_name'));
    $port = input_string($_POST, 'smtp_port');
    $newPassword = preg_replace('/\s+/', '', input_string($_POST, 'smtp_app_password')) ?? '';
    $testEmail = strtolower(trim(input_string($_POST, 'test_email')));

    if (!in_array($action, ['save', 'save_and_test'], true)) {
        $error = 'Aksi pengaturan email tidak valid.';
    } elseif (!filter_var($officialEmail, FILTER_VALIDATE_EMAIL)
        || !filter_var($smtpUsername, FILTER_VALIDATE_EMAIL)
        || $officialEmail !== $smtpUsername) {
        $error = 'Email pengirim dan nama pengguna SMTP harus alamat email valid yang sama.';
    } elseif (!in_array($port, ['465', '587'], true)) {
        $error = 'Pilih port SMTP aman 465 atau 587.';
    } elseif ($fromName === '' || strlen($fromName) > 120) {
        $error = 'Nama pengirim wajib diisi dan maksimal 120 karakter.';
    } elseif ($newPassword !== '' && (strlen($newPassword) < 12 || strlen($newPassword) > 64)) {
        $error = 'App Password Gmail harus berisi 12–64 karakter setelah spasi dihapus.';
    } elseif ($action === 'save_and_test' && !filter_var($testEmail, FILTER_VALIDATE_EMAIL)) {
        $error = 'Masukkan alamat email uji yang valid.';
    } else {
        try {
            $updates = [
                'official_email' => $officialEmail,
                'smtp_host' => 'smtp.gmail.com',
                'smtp_port' => $port,
                'smtp_username' => $smtpUsername,
                'smtp_from_name' => $fromName,
            ];
            if ($newPassword !== '') {
                $updates['smtp_app_password'] = mj_encrypt_mail_secret($newPassword);
            }
            $upsert = $pdo->prepare(
                'INSERT INTO site_settings (setting_key, setting_value)
                 VALUES (:setting_key, :setting_value)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
            );
            $pdo->beginTransaction();
            foreach ($updates as $key => $value) {
                $upsert->execute(['setting_key' => $key, 'setting_value' => $value]);
            }
            $pdo->commit();
            log_activity($pdo, (int) $user['id'], 'update_smtp_settings', 'site_settings', null, [
                'app_password_changed' => $newPassword !== '',
            ]);

            if ($action === 'save_and_test') {
                $sent = mj_send_mail(
                    $pdo,
                    $testEmail,
                    'Uji Coba',
                    'Uji coba email — MIMI JOKI',
                    '<p>Konfigurasi email MIMI JOKI berhasil mengirim pesan uji coba.</p>'
                );
                log_activity($pdo, (int) $user['id'], 'test_smtp_settings', 'site_settings', null, [
                    'sent' => $sent,
                ]);
                $flash = $sent
                    ? 'Pengaturan tersimpan dan email uji coba berhasil dikirim.'
                    : 'Pengaturan tersimpan, tetapi email uji gagal. Periksa App Password terenkripsi, instalasi PHPMailer, dan log server.';
            } else {
                $flash = 'Pengaturan SMTP berhasil disimpan.';
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Mimi Joki SMTP settings update failed: ' . $exception->getMessage());
            $error = 'Pengaturan belum dapat disimpan. Pastikan ekstensi OpenSSL PHP aktif dan MIMI_APP_KEY dikonfigurasi.';
        }
    }
}

$config = mj_get_smtp_config($pdo);
$storedSetting = $pdo->query(
    "SELECT setting_value FROM site_settings
     WHERE setting_key = 'smtp_app_password' LIMIT 1"
)->fetchColumn();
$isStoredEncrypted = is_string($storedSetting) && str_starts_with($storedSetting, 'enc:v1:');
$passwordReady = $config['smtp_secret_configured'];

render_page_start('Pengaturan SMTP');
?>
<section class="content-card order-form">
  <div class="content-heading">
    <div><div class="eyebrow">NOTIFIKASI EMAIL</div><h1>Pengaturan SMTP Gmail</h1><p>Gunakan Google App Password khusus aplikasi; jangan gunakan kata sandi akun Gmail utama.</p></div>
    <a class="secondary-link" href="<?= h(app_url('superadmin/dashboard.php')) ?>">Panel Super Admin</a>
  </div>
  <?php if ($flash !== ''): ?><div class="alert-success" role="status"><?= h($flash) ?></div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="alert-error" role="alert"><?= h($error) ?></div><?php endif; ?>
  <div class="alert-<?= $passwordReady && $isStoredEncrypted ? 'success' : 'error' ?>" role="status">
    <?= $passwordReady && $isStoredEncrypted
        ? 'App Password tersedia dan tersimpan dalam bentuk terenkripsi.'
        : 'App Password belum tersedia atau belum terenkripsi. Masukkan ulang untuk mengaktifkan email.' ?>
  </div>
  <form method="post" class="form-stack">
    <?= csrf_field() ?>
    <div class="form-grid">
      <label class="form-field">Alamat email resmi
        <input type="email" name="official_email" maxlength="150" value="<?= h($config['official_email']) ?>" required>
      </label>
      <label class="form-field">Nama pengguna SMTP
        <input type="email" name="smtp_username" maxlength="150" value="<?= h($config['smtp_username']) ?>" required>
      </label>
      <label class="form-field">Server SMTP
        <input value="smtp.gmail.com" readonly>
      </label>
      <label class="form-field">Port TLS
        <select name="smtp_port"><option value="587" <?= $config['smtp_port'] === '587' ? 'selected' : '' ?>>587 · STARTTLS</option><option value="465" <?= $config['smtp_port'] === '465' ? 'selected' : '' ?>>465 · SSL/TLS</option></select>
      </label>
    </div>
    <label class="form-field">Nama pengirim
      <input name="smtp_from_name" maxlength="120" value="<?= h($config['smtp_from_name']) ?>" required>
    </label>
    <label class="form-field">Google App Password
      <input type="password" name="smtp_app_password" maxlength="80" autocomplete="new-password" placeholder="<?= $passwordReady ? 'Kosongkan untuk mempertahankan password saat ini' : 'Masukkan App Password Gmail' ?>">
      <span class="file-help">Disimpan terenkripsi menggunakan OpenSSL dan MIMI_APP_KEY yang harus dirahasiakan di environment PHP.</span>
    </label>
    <label class="form-field">Kirim email uji ke
      <input type="email" name="test_email" maxlength="150" value="<?= h($testEmail !== '' ? $testEmail : $config['official_email']) ?>" required>
    </label>
    <div class="smtp-actions">
      <button class="primary-button" type="submit" name="action" value="save">Simpan pengaturan</button>
      <button class="primary-button" type="submit" name="action" value="save_and_test">Simpan &amp; kirim email uji</button>
    </div>
  </form>
</section>
<?php render_page_end(); ?>
