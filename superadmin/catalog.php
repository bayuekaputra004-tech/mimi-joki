<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/audit.php';
require_once __DIR__ . '/../includes/input.php';
require_once __DIR__ . '/../includes/view.php';

require_role(['super_admin']);
$user = current_user();
$flash = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = input_string($_POST, 'action');
    try {
        if ($action === 'add_category') {
            $name = trim(input_string($_POST, 'category_name'));
            $sortOrder = filter_var(input_string($_POST, 'sort_order'), FILTER_VALIDATE_INT);
            if ($name === '' || text_character_length($name) > 100
                || !is_int($sortOrder) || $sortOrder < 0 || $sortOrder > 10000) {
                throw new RuntimeException('Nama kategori dan urutan wajib diisi dengan nilai yang valid.');
            }

            $slugBase = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
            if ($slugBase === '') {
                $slugBase = 'kategori';
            }
            $slugBase = substr($slugBase, 0, 100);
            $slug = $slugBase;
            $suffix = 2;
            $slugCheck = $pdo->prepare('SELECT COUNT(*) FROM service_categories WHERE slug = :slug');
            while (true) {
                $slugCheck->execute(['slug' => $slug]);
                if ((int) $slugCheck->fetchColumn() === 0) {
                    break;
                }
                $slug = substr($slugBase, 0, 110) . '-' . $suffix++;
            }

            $insert = $pdo->prepare(
                'INSERT INTO service_categories (name, slug, sort_order, is_active)
                 VALUES (:name, :slug, :sort_order, 1)'
            );
            $insert->execute(['name' => $name, 'slug' => $slug, 'sort_order' => $sortOrder]);
            $categoryId = (int) $pdo->lastInsertId();
            log_activity($pdo, (int) $user['id'], 'add_category', 'service_categories', $categoryId, ['name' => $name]);
            $flash = 'Kategori berhasil ditambahkan.';
        } elseif ($action === 'edit_category') {
            $categoryId = filter_var(input_string($_POST, 'category_id'), FILTER_VALIDATE_INT);
            $name = trim(input_string($_POST, 'category_name'));
            $sortOrder = filter_var(input_string($_POST, 'sort_order'), FILTER_VALIDATE_INT);
            if (!is_int($categoryId) || $categoryId <= 0 || $name === ''
                || text_character_length($name) > 100
                || !is_int($sortOrder) || $sortOrder < 0 || $sortOrder > 10000) {
                throw new RuntimeException('Nama kategori dan urutan wajib diisi dengan nilai yang valid.');
            }
            $update = $pdo->prepare(
                'UPDATE service_categories SET name = :name, sort_order = :sort_order WHERE id = :id'
            );
            $update->execute(['name' => $name, 'sort_order' => $sortOrder, 'id' => $categoryId]);
            if ($update->rowCount() !== 1) {
                $exists = $pdo->prepare('SELECT id FROM service_categories WHERE id = :id');
                $exists->execute(['id' => $categoryId]);
                if (!$exists->fetchColumn()) {
                    throw new RuntimeException('Kategori tidak ditemukan.');
                }
            }
            log_activity($pdo, (int) $user['id'], 'edit_category', 'service_categories', $categoryId);
            $flash = 'Kategori berhasil diperbarui.';
        } elseif ($action === 'toggle_category') {
            $categoryId = filter_var(input_string($_POST, 'category_id'), FILTER_VALIDATE_INT);
            if (!is_int($categoryId) || $categoryId <= 0) {
                throw new RuntimeException('Kategori tidak valid.');
            }
            $toggle = $pdo->prepare('UPDATE service_categories SET is_active = 1 - is_active WHERE id = :id');
            $toggle->execute(['id' => $categoryId]);
            if ($toggle->rowCount() !== 1) {
                throw new RuntimeException('Kategori tidak ditemukan atau statusnya tidak berubah.');
            }
            log_activity($pdo, (int) $user['id'], 'toggle_category', 'service_categories', $categoryId);
            $flash = 'Status kategori berhasil diperbarui.';
        } elseif ($action === 'add_package') {
            $categoryId = filter_var(input_string($_POST, 'category_id'), FILTER_VALIDATE_INT);
            $title = trim(input_string($_POST, 'title'));
            $description = trim(input_string($_POST, 'description'));
            $priceType = input_string($_POST, 'price_type');
            $baseText = input_string($_POST, 'base_price');
            $maxText = input_string($_POST, 'max_price');
            $feeText = input_string($_POST, 'default_admin_fee_percent');
            $revisions = filter_var(input_string($_POST, 'max_revisions'), FILTER_VALIDATE_INT);
            $unitLabel = trim(input_string($_POST, 'unit_label'));
            $baseValid = preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $baseText) === 1;
            $maxValid = $maxText === '' || preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $maxText) === 1;
            $feeValid = preg_match('/^\d{1,3}(?:\.\d{1,2})?$/', $feeText) === 1;

            if (!is_int($categoryId) || $categoryId <= 0 || $title === ''
                || text_character_length($title) > 150
                || text_character_length($description) > 20000 || text_character_length($unitLabel) > 60
                || !in_array($priceType, ['fixed', 'starting_from', 'range'], true)
                || !$baseValid || (float) $baseText <= 0
                || !$maxValid || ($maxText !== '' && (float) $maxText <= 0)
                || !$feeValid || (float) $feeText > 100
                || !is_int($revisions) || $revisions < 0 || $revisions > 100) {
                throw new RuntimeException('Periksa kembali nama paket, harga, fee, dan kuota revisi.');
            }
            $maxPrice = $maxText === '' ? null : (float) $maxText;
            if ($priceType === 'range' && ($maxPrice === null || $maxPrice < (float) $baseText)) {
                throw new RuntimeException('Harga maksimum wajib diisi dan tidak boleh lebih rendah dari harga dasar untuk rentang harga.');
            }
            if ($priceType !== 'range') {
                $maxPrice = null;
            }

            $categoryCheck = $pdo->prepare(
                'SELECT id FROM service_categories WHERE id = :id AND is_active = 1'
            );
            $categoryCheck->execute(['id' => $categoryId]);
            if (!$categoryCheck->fetchColumn()) {
                throw new RuntimeException('Pilih kategori yang aktif.');
            }
            $insert = $pdo->prepare(
                'INSERT INTO service_packages
                    (category_id, title, price_type, base_price, max_price, max_revisions,
                     default_admin_fee_percent, unit_label, description, is_active)
                 VALUES
                    (:category_id, :title, :price_type, :base_price, :max_price, :max_revisions,
                     :fee_percent, :unit_label, :description, 1)'
            );
            $insert->execute([
                'category_id' => $categoryId,
                'title' => $title,
                'price_type' => $priceType,
                'base_price' => (float) $baseText,
                'max_price' => $maxPrice,
                'max_revisions' => $revisions,
                'fee_percent' => (float) $feeText,
                'unit_label' => $unitLabel === '' ? null : $unitLabel,
                'description' => $description === '' ? null : $description,
            ]);
            $packageId = (int) $pdo->lastInsertId();
            log_activity($pdo, (int) $user['id'], 'add_package', 'service_packages', $packageId, [
                'title' => $title,
                'category_id' => $categoryId,
                'base_price' => (float) $baseText,
            ]);
            $flash = 'Paket layanan berhasil ditambahkan.';
        } elseif ($action === 'edit_package') {
            $packageId = filter_var(input_string($_POST, 'package_id'), FILTER_VALIDATE_INT);
            $categoryId = filter_var(input_string($_POST, 'category_id'), FILTER_VALIDATE_INT);
            $title = trim(input_string($_POST, 'title'));
            $description = trim(input_string($_POST, 'description'));
            $priceType = input_string($_POST, 'price_type');
            $baseText = input_string($_POST, 'base_price');
            $maxText = input_string($_POST, 'max_price');
            $feeText = input_string($_POST, 'default_admin_fee_percent');
            $revisions = filter_var(input_string($_POST, 'max_revisions'), FILTER_VALIDATE_INT);
            $unitLabel = trim(input_string($_POST, 'unit_label'));
            $baseValid = preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $baseText) === 1;
            $maxValid = $maxText === '' || preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $maxText) === 1;
            $feeValid = preg_match('/^\d{1,3}(?:\.\d{1,2})?$/', $feeText) === 1;
            if (!is_int($packageId) || $packageId <= 0
                || !is_int($categoryId) || $categoryId <= 0 || $title === ''
                || text_character_length($title) > 150
                || text_character_length($description) > 20000 || text_character_length($unitLabel) > 60
                || !in_array($priceType, ['fixed', 'starting_from', 'range'], true)
                || !$baseValid || (float) $baseText <= 0
                || !$maxValid || ($maxText !== '' && (float) $maxText <= 0)
                || !$feeValid || (float) $feeText > 100
                || !is_int($revisions) || $revisions < 0 || $revisions > 100) {
                throw new RuntimeException('Periksa kembali nama paket, harga, fee, dan kuota revisi.');
            }
            $maxPrice = $maxText === '' ? null : (float) $maxText;
            if ($priceType === 'range' && ($maxPrice === null || $maxPrice < (float) $baseText)) {
                throw new RuntimeException('Harga maksimum wajib diisi dan tidak boleh lebih rendah dari harga dasar.');
            }
            if ($priceType !== 'range') {
                $maxPrice = null;
            }
            $categoryCheck = $pdo->prepare('SELECT id FROM service_categories WHERE id = :id AND is_active = 1');
            $categoryCheck->execute(['id' => $categoryId]);
            if (!$categoryCheck->fetchColumn()) {
                throw new RuntimeException('Pilih kategori yang aktif.');
            }
            $update = $pdo->prepare(
                'UPDATE service_packages
                 SET category_id = :category_id, title = :title, price_type = :price_type,
                     base_price = :base_price, max_price = :max_price, max_revisions = :max_revisions,
                     default_admin_fee_percent = :fee_percent, unit_label = :unit_label, description = :description
                 WHERE id = :id'
            );
            $update->execute([
                'category_id' => $categoryId,
                'title' => $title,
                'price_type' => $priceType,
                'base_price' => (float) $baseText,
                'max_price' => $maxPrice,
                'max_revisions' => $revisions,
                'fee_percent' => (float) $feeText,
                'unit_label' => $unitLabel === '' ? null : $unitLabel,
                'description' => $description === '' ? null : $description,
                'id' => $packageId,
            ]);
            if ($update->rowCount() === 0) {
                $exists = $pdo->prepare('SELECT id FROM service_packages WHERE id = :id');
                $exists->execute(['id' => $packageId]);
                if (!$exists->fetchColumn()) {
                    throw new RuntimeException('Paket layanan tidak ditemukan.');
                }
            }
            log_activity($pdo, (int) $user['id'], 'edit_package', 'service_packages', $packageId, [
                'title' => $title,
                'category_id' => $categoryId,
                'base_price' => (float) $baseText,
            ]);
            $flash = 'Paket layanan berhasil diperbarui.';
        } elseif ($action === 'toggle_package') {
            $packageId = filter_var(input_string($_POST, 'package_id'), FILTER_VALIDATE_INT);
            if (!is_int($packageId) || $packageId <= 0) {
                throw new RuntimeException('Paket layanan tidak valid.');
            }
            $toggle = $pdo->prepare('UPDATE service_packages SET is_active = 1 - is_active WHERE id = :id');
            $toggle->execute(['id' => $packageId]);
            if ($toggle->rowCount() !== 1) {
                throw new RuntimeException('Paket layanan tidak ditemukan atau statusnya tidak berubah.');
            }
            log_activity($pdo, (int) $user['id'], 'toggle_package', 'service_packages', $packageId);
            $flash = 'Status paket layanan berhasil diperbarui.';
        } else {
            throw new RuntimeException('Aksi katalog tidak dikenali.');
        }
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        error_log('Mimi Joki catalog action failed: ' . $exception->getMessage());
        $error = 'Perubahan katalog belum dapat disimpan. Periksa duplikasi atau coba kembali.';
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && input_string($_GET, 'saved') === '1') {
    $flash = 'Perubahan katalog berhasil disimpan.';
}
if ($flash !== '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Location: ' . app_url('superadmin/catalog.php?saved=1'), true, 303);
    exit;
}

$categories = $pdo->query(
    'SELECT id, name, slug, sort_order, is_active
     FROM service_categories ORDER BY sort_order ASC, id ASC'
)->fetchAll();
$packages = $pdo->query(
    'SELECT p.*, c.name AS category_name
     FROM service_packages p
     JOIN service_categories c ON c.id = p.category_id
     ORDER BY c.sort_order ASC, p.id DESC'
)->fetchAll();

render_page_start('Kelola katalog');
?>
<section class="content-card">
  <div class="content-heading">
    <div><div class="eyebrow">KATALOG LAYANAN</div><h1>Kelola kategori &amp; paket</h1><p>Tambahkan layanan dan kendalikan paket yang tampil di halaman publik.</p></div>
    <a class="secondary-link" href="<?= h(app_url('superadmin/dashboard.php')) ?>">Panel Super Admin</a>
  </div>
  <?php if ($flash !== ''): ?><div class="alert-success" role="status"><?= h($flash) ?></div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="alert-error" role="alert"><?= h($error) ?></div><?php endif; ?>

  <div class="catalog-form-grid">
    <form method="post" class="form-stack">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_category">
      <h2>Tambah kategori</h2>
      <label class="form-field">Nama kategori
        <input name="category_name" maxlength="100" required>
      </label>
      <label class="form-field">Urutan tampil
        <input type="number" name="sort_order" min="0" max="10000" value="1" required>
      </label>
      <button class="primary-button" type="submit">Tambah kategori</button>
    </form>

    <form method="post" class="form-stack">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_package">
      <h2>Tambah paket layanan</h2>
      <label class="form-field">Kategori
        <select name="category_id" required>
          <option value="">Pilih kategori aktif</option>
          <?php foreach ($categories as $category): if ((int) $category['is_active'] === 1): ?>
            <option value="<?= (int) $category['id'] ?>"><?= h($category['name']) ?></option>
          <?php endif; endforeach; ?>
        </select>
      </label>
      <label class="form-field">Nama paket
        <input name="title" maxlength="150" required>
      </label>
      <div class="form-grid">
        <label class="form-field">Tipe harga
          <select name="price_type"><option value="fixed">Tetap</option><option value="starting_from">Mulai dari</option><option value="range">Rentang</option></select>
        </label>
        <label class="form-field">Harga dasar (Rp)
          <input type="number" name="base_price" min="1" step="0.01" required>
        </label>
        <label class="form-field">Harga maksimum (Rp)
          <input type="number" name="max_price" min="1" step="0.01">
        </label>
        <label class="form-field">Fee admin (%) 
          <input type="number" name="default_admin_fee_percent" min="0" max="100" step="0.01" value="60" required>
        </label>
        <label class="form-field">Kuota revisi
          <input type="number" name="max_revisions" min="0" max="100" value="2" required>
        </label>
        <label class="form-field">Label satuan
          <input name="unit_label" maxlength="60" placeholder="paket, file, tugas">
        </label>
      </div>
      <label class="form-field">Deskripsi
        <textarea name="description" maxlength="20000" rows="4"></textarea>
      </label>
      <button class="primary-button" type="submit">Tambah paket</button>
    </form>
  </div>

  <h2 class="history-heading">Kategori</h2>
  <div class="table-wrap">
    <table class="order-table">
      <thead><tr><th>Nama</th><th>Slug</th><th>Urutan</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody><?php foreach ($categories as $category): ?>
        <tr>
          <td><?= h($category['name']) ?></td><td><?= h($category['slug']) ?></td>
          <td><?= (int) $category['sort_order'] ?></td>
          <td><span class="status-badge <?= (int) $category['is_active'] === 1 ? 'status-success' : 'status-danger' ?>"><?= (int) $category['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
          <td>
            <details class="catalog-edit">
              <summary>Edit</summary>
              <form method="post" class="form-stack">
                <?= csrf_field() ?><input type="hidden" name="action" value="edit_category"><input type="hidden" name="category_id" value="<?= (int) $category['id'] ?>">
                <label class="form-field">Nama kategori<input name="category_name" maxlength="100" value="<?= h($category['name']) ?>" required></label>
                <label class="form-field">Urutan tampil<input type="number" name="sort_order" min="0" max="10000" value="<?= (int) $category['sort_order'] ?>" required></label>
                <button class="small-action" type="submit">Simpan kategori</button>
              </form>
            </details>
            <form method="post" class="inline-action"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_category"><input type="hidden" name="category_id" value="<?= (int) $category['id'] ?>"><button class="small-action" type="submit"><?= (int) $category['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
          </td>
        </tr>
      <?php endforeach; ?></tbody>
    </table>
  </div>

  <h2 class="history-heading">Paket layanan</h2>
  <p class="file-help">Kategori atau paket yang sudah dipakai pesanan tidak dihapus; nonaktifkan untuk menyembunyikannya. Perubahan nama kategori/paket terlihat pada riwayat pesanan, sementara harga kesepakatan pesanan tetap tersimpan.</p>
  <div class="table-wrap">
    <table class="order-table">
      <thead><tr><th>Paket</th><th>Kategori</th><th>Harga</th><th>Fee admin</th><th>Revisi</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody><?php foreach ($packages as $package): ?>
        <tr>
          <td><strong><?= h($package['title']) ?></strong><br><span class="locked-text"><?= h($package['description']) ?></span></td>
          <td><?= h($package['category_name']) ?></td>
          <td><?= h($package['price_type']) ?> · Rp<?= h(number_format((float) $package['base_price'], 0, ',', '.')) ?><?= $package['max_price'] !== null ? ' – Rp' . h(number_format((float) $package['max_price'], 0, ',', '.')) : '' ?></td>
          <td><?= h(number_format((float) $package['default_admin_fee_percent'], 2, ',', '.')) ?>%</td>
          <td><?= (int) $package['max_revisions'] ?>x</td>
          <td><span class="status-badge <?= (int) $package['is_active'] === 1 ? 'status-success' : 'status-danger' ?>"><?= (int) $package['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
          <td>
            <details class="catalog-edit">
              <summary>Edit paket</summary>
              <form method="post" class="form-stack">
                <?= csrf_field() ?><input type="hidden" name="action" value="edit_package"><input type="hidden" name="package_id" value="<?= (int) $package['id'] ?>">
                <label class="form-field">Kategori
                  <select name="category_id" required>
                    <?php foreach ($categories as $categoryOption): if ((int) $categoryOption['is_active'] === 1): ?>
                      <option value="<?= (int) $categoryOption['id'] ?>" <?= (int) $package['category_id'] === (int) $categoryOption['id'] ? 'selected' : '' ?>><?= h($categoryOption['name']) ?></option>
                    <?php endif; endforeach; ?>
                  </select>
                </label>
                <label class="form-field">Nama paket<input name="title" maxlength="150" value="<?= h($package['title']) ?>" required></label>
                <div class="form-grid">
                  <label class="form-field">Tipe harga<select name="price_type"><option value="fixed" <?= $package['price_type'] === 'fixed' ? 'selected' : '' ?>>Tetap</option><option value="starting_from" <?= $package['price_type'] === 'starting_from' ? 'selected' : '' ?>>Mulai dari</option><option value="range" <?= $package['price_type'] === 'range' ? 'selected' : '' ?>>Rentang</option></select></label>
                  <label class="form-field">Harga dasar (Rp)<input type="number" name="base_price" min="1" step="0.01" value="<?= h($package['base_price']) ?>" required></label>
                  <label class="form-field">Harga maksimum (Rp)<input type="number" name="max_price" min="1" step="0.01" value="<?= h($package['max_price']) ?>"></label>
                  <label class="form-field">Fee admin (%)<input type="number" name="default_admin_fee_percent" min="0" max="100" step="0.01" value="<?= h($package['default_admin_fee_percent']) ?>" required></label>
                  <label class="form-field">Kuota revisi<input type="number" name="max_revisions" min="0" max="100" value="<?= (int) $package['max_revisions'] ?>" required></label>
                  <label class="form-field">Label satuan<input name="unit_label" maxlength="60" value="<?= h($package['unit_label']) ?>"></label>
                </div>
                <label class="form-field">Deskripsi<textarea name="description" maxlength="20000" rows="3"><?= h($package['description']) ?></textarea></label>
                <button class="small-action" type="submit">Simpan paket</button>
              </form>
            </details>
            <form method="post" class="inline-action"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_package"><input type="hidden" name="package_id" value="<?= (int) $package['id'] ?>"><button class="small-action" type="submit"><?= (int) $package['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
          </td>
        </tr>
      <?php endforeach; ?></tbody>
    </table>
  </div>
</section>
<?php render_page_end(); ?>
