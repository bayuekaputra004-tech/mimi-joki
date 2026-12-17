<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/upload.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/audit.php';
require_once __DIR__ . '/../includes/input.php';
require_once __DIR__ . '/../includes/site_content.php';
require_once __DIR__ . '/../includes/view.php';

require_role(['super_admin']);
$user = current_user();
$fields = site_content_fields();
$defaults = site_content_defaults();
$error = '';
$flash = '';
$values = $defaults;
$currentSettings = [];
$managedKeys = array_merge(array_keys($defaults), [
    'brand_name', 'site_primary_color', 'site_secondary_color', 'site_logo', 'site_poster',
]);
$placeholders = implode(',', array_fill(0, count($managedKeys), '?'));
$settingsQuery = $pdo->prepare(
    "SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ({$placeholders})"
);
$settingsQuery->execute($managedKeys);
foreach ($settingsQuery->fetchAll() as $setting) {
    $currentSettings[$setting['setting_key']] = (string) $setting['setting_value'];
}
foreach ($defaults as $key => $default) {
    $values[$key] = $currentSettings[$key] ?? $default;
}
$brandName = $currentSettings['brand_name'] ?? 'MIMI JOKI';
$primaryColor = $currentSettings['site_primary_color'] ?? '#376d57';
$secondaryColor = $currentSettings['site_secondary_color'] ?? '#285543';
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $primaryColor)) {
    $primaryColor = '#376d57';
}
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $secondaryColor)) {
    $secondaryColor = '#285543';
}
$uploadedPaths = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    foreach ($fields as $group) {
        foreach ($group as $key => [$label, $default, $maximum]) {
            $values[$key] = trim(input_string($_POST, $key));
            if (text_character_length($values[$key]) > $maximum) {
                $error = $label . ' terlalu panjang.';
                break 2;
            }
        }
    }
    $brandName = trim(input_string($_POST, 'brand_name'));
    $primaryColor = input_string($_POST, 'site_primary_color');
    $secondaryColor = input_string($_POST, 'site_secondary_color');
    if ($error === '' && ($brandName === '' || text_character_length($brandName) > 120)) {
        $error = 'Nama merek wajib diisi dan maksimal 120 karakter.';
    }
    if ($error === '' && ($values['seo_title'] === '' || $values['seo_description'] === '')) {
        $error = 'Judul dan deskripsi SEO wajib diisi.';
    }
    if ($error === '' && (!preg_match('/^#[0-9a-fA-F]{6}$/', $primaryColor)
        || !preg_match('/^#[0-9a-fA-F]{6}$/', $secondaryColor))) {
        $error = 'Pilih warna utama dan warna tombol yang valid.';
    }
    if ($error === '') {
        foreach ([$primaryColor, $secondaryColor] as $color) {
            $channels = array_map(
                static fn(string $channel): float => hexdec($channel) / 255,
                str_split(substr($color, 1), 2)
            );
            $luminanceChannels = array_map(
                static fn(float $channel): float => $channel <= 0.04045
                    ? $channel / 12.92
                    : (($channel + 0.055) / 1.055) ** 2.4,
                $channels
            );
            $luminance = 0.2126 * $luminanceChannels[0]
                + 0.7152 * $luminanceChannels[1]
                + 0.0722 * $luminanceChannels[2];
            if (1.05 / ($luminance + 0.05) < 4.5) {
                $error = 'Pilih warna yang cukup gelap agar teks tombol tetap mudah dibaca.';
                break;
            }
        }
    }

    if ($error === '') {
        try {
            foreach (['site_logo' => 'logo_file', 'site_poster' => 'poster_file'] as $settingKey => $fieldName) {
                if (isset($_FILES[$fieldName]) && ($_FILES[$fieldName]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $uploaded = handle_secure_upload($_FILES[$fieldName], 'site-media');
                    if (!in_array(pathinfo($uploaded['original_name'], PATHINFO_EXTENSION), ['jpg', 'jpeg', 'png'], true)) {
                        remove_stored_upload($uploaded['path']);
                        throw new RuntimeException('Logo dan poster harus berupa JPG atau PNG.');
                    }
                    $uploadedPaths[$settingKey] = $uploaded['path'];
                }
            }
            $save = $pdo->prepare(
                'INSERT INTO site_settings (setting_key, setting_value)
                 VALUES (:setting_key, :setting_value)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
            );
            $pdo->beginTransaction();
            $allValues = $values + [
                'brand_name' => $brandName,
                'site_primary_color' => strtolower($primaryColor),
                'site_secondary_color' => strtolower($secondaryColor),
            ] + $uploadedPaths;
            foreach ($allValues as $key => $value) {
                $save->execute(['setting_key' => $key, 'setting_value' => $value]);
            }
            $pdo->commit();
            foreach ($uploadedPaths as $key => $path) {
                if (!empty($currentSettings[$key])) {
                    remove_stored_upload($currentSettings[$key]);
                }
            }
            log_activity($pdo, (int) $user['id'], 'update_website_content', 'site_settings', null, [
                'text_fields' => count($values),
                'uploaded_media' => array_keys($uploadedPaths),
            ]);
            header('Location: ' . app_url('superadmin/website_editor.php?saved=1'), true, 303);
            exit;
        } catch (RuntimeException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            foreach ($uploadedPaths as $path) {
                remove_stored_upload($path);
            }
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            foreach ($uploadedPaths as $path) {
                remove_stored_upload($path);
            }
            error_log('Mimi Joki website content update failed: ' . $exception->getMessage());
            $error = 'Konten website belum dapat disimpan. Silakan coba kembali.';
        }
    }
}

if (input_string($_GET, 'saved') === '1') {
    $flash = 'Konten dan tampilan website berhasil diperbarui.';
}

render_page_start('Edit website');
?>
<section class="content-card">
  <div class="content-heading">
    <div><div class="eyebrow">KONTEN &amp; TAMPILAN</div><h1>Edit website</h1><p>Perubahan ditampilkan di halaman publik setelah disimpan. Kolom teks aman tanpa kode HTML atau CSS.</p></div>
    <a class="secondary-link" href="<?= h(app_url('superadmin/dashboard.php')) ?>">Panel Super Admin</a>
  </div>
  <?php if ($flash !== ''): ?><div class="alert-success" role="status"><?= h($flash) ?></div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="alert-error" role="alert"><?= h($error) ?></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" class="form-stack">
    <?= csrf_field() ?>
    <h2 class="history-heading">Identitas dan tampilan</h2>
    <div class="form-grid">
      <label class="form-field">Nama merek
        <input name="brand_name" maxlength="120" value="<?= h($brandName) ?>" required>
      </label>
      <label class="form-field">Warna utama
        <input name="site_primary_color" type="color" value="<?= h($primaryColor) ?>" required>
      </label>
      <label class="form-field">Warna tombol / aksen
        <input name="site_secondary_color" type="color" value="<?= h($secondaryColor) ?>" required>
      </label>
      <label class="form-field">Logo baru (JPG/PNG)
        <img class="site-media-preview site-logo-preview" src="<?= h(app_url(!empty($currentSettings['site_logo']) ? 'public-media.php?asset=logo' : 'logo-mimi-joki.svg')) ?>" alt="Logo website saat ini">
        <input name="logo_file" type="file" accept=".jpg,.jpeg,.png">
        <span class="file-help">Kosongkan agar logo saat ini tetap digunakan. Maksimal 10 MB.</span>
      </label>
      <label class="form-field">Poster baru (JPG/PNG)
        <img class="site-media-preview site-poster-preview" src="<?= h(app_url(!empty($currentSettings['site_poster']) ? 'public-media.php?asset=poster' : 'poster-mimi-joki.png')) ?>" alt="Poster website saat ini">
        <input name="poster_file" type="file" accept=".jpg,.jpeg,.png">
        <span class="file-help">Kosongkan agar poster saat ini tetap digunakan. Maksimal 10 MB.</span>
      </label>
    </div>
    <?php foreach ($fields as $groupName => $group): ?>
      <h2 class="history-heading"><?= h($groupName) ?></h2>
      <div class="catalog-form-grid">
        <?php foreach ($group as $key => [$label, $default, $maximum]): ?>
          <label class="form-field"><?= h($label) ?>
            <?php if ($maximum > 120): ?>
              <textarea name="<?= h($key) ?>" maxlength="<?= $maximum ?>" rows="3"><?= h($values[$key]) ?></textarea>
            <?php else: ?>
              <input name="<?= h($key) ?>" maxlength="<?= $maximum ?>" value="<?= h($values[$key]) ?>">
            <?php endif; ?>
          </label>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
    <button class="primary-button" type="submit">Simpan perubahan website</button>
  </form>
</section>
<?php render_page_end(); ?>
