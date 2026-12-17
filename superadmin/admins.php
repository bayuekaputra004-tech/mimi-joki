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
$error = '';
$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = input_string($_POST, 'action');
    try {
        if ($action === 'create_admin') {
            $name = trim(input_string($_POST, 'full_name'));
            $email = strtolower(trim(input_string($_POST, 'email')));
            $whatsapp = preg_replace('/\D+/', '', input_string($_POST, 'whatsapp')) ?? '';
            $password = input_string($_POST, 'password');
            if ($name === '' || text_character_length($name) > 120
                || filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 150
                || strlen($whatsapp) < 8 || strlen($whatsapp) > 15
                || text_character_length($password) < 12 || strlen($password) > 72) {
                throw new RuntimeException('Isi data dengan benar. Kata sandi Admin harus 12–72 karakter.');
            }
            $insert = $pdo->prepare(
                "INSERT INTO users (full_name, email, whatsapp, password_hash, role, is_active)
                 VALUES (:name, :email, :whatsapp, :hash, 'admin', 1)"
            );
            $insert->execute([
                'name' => $name,
                'email' => $email,
                'whatsapp' => $whatsapp,
                'hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            $adminId = (int) $pdo->lastInsertId();
            log_activity($pdo, (int) $user['id'], 'create_admin_account', 'users', $adminId, ['email' => $email]);
            header('Location: ' . app_url('superadmin/admins.php?saved=1'), true, 303);
            exit;
        }
        if ($action === 'toggle_admin') {
            $adminId = filter_var(input_string($_POST, 'admin_id'), FILTER_VALIDATE_INT);
            if (!is_int($adminId) || $adminId <= 0) {
                throw new RuntimeException('Akun Admin tidak valid.');
            }
            $update = $pdo->prepare(
                "UPDATE users SET is_active = 1 - is_active WHERE id = :id AND role = 'admin'"
            );
            $update->execute(['id' => $adminId]);
            if ($update->rowCount() !== 1) {
                throw new RuntimeException('Akun Admin tidak ditemukan atau statusnya tidak berubah.');
            }
            log_activity($pdo, (int) $user['id'], 'toggle_admin_account', 'users', $adminId);
            header('Location: ' . app_url('superadmin/admins.php?saved=1'), true, 303);
            exit;
        }
        throw new RuntimeException('Aksi pengelolaan Admin tidak dikenali.');
    } catch (PDOException $exception) {
        if (($exception->errorInfo[1] ?? null) === 1062) {
            $error = 'Email tersebut sudah digunakan akun lain.';
        } else {
            error_log('Mimi Joki admin account update failed: ' . $exception->getMessage());
            $error = 'Akun Admin belum dapat disimpan. Silakan coba kembali.';
        }
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        error_log('Mimi Joki admin account update failed: ' . $exception->getMessage());
        $error = 'Akun Admin belum dapat disimpan. Silakan coba kembali.';
    }
}

if (input_string($_GET, 'saved') === '1') {
    $flash = 'Perubahan akun Admin berhasil disimpan.';
}
$pageSize = 50;
$requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
$page = is_int($requestedPage) && $requestedPage > 0 ? $requestedPage : 1;
$adminCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
$totalPages = max(1, (int) ceil($adminCount / $pageSize));
$page = min($page, $totalPages);
$adminsQuery = $pdo->prepare(
    "SELECT id, full_name, email, whatsapp, is_active, created_at
     FROM users WHERE role = 'admin' ORDER BY created_at DESC, id DESC
     LIMIT :page_size OFFSET :page_offset"
);
$adminsQuery->bindValue(':page_size', $pageSize, PDO::PARAM_INT);
$adminsQuery->bindValue(':page_offset', ($page - 1) * $pageSize, PDO::PARAM_INT);
$adminsQuery->execute();
$admins = $adminsQuery->fetchAll();

render_page_start('Kelola Admin');
?>
<section class="content-card">
  <div class="content-heading">
    <div><div class="eyebrow">MANAJEMEN TIM</div><h1>Kelola Admin</h1><p>Tambahkan akun tim sebanyak yang diperlukan. Setiap Admin memiliki akses ke pesanan yang ditugaskan kepadanya.</p></div>
    <a class="secondary-link" href="<?= h(app_url('superadmin/dashboard.php')) ?>">Panel Super Admin</a>
  </div>
  <?php if ($flash !== ''): ?><div class="alert-success" role="status"><?= h($flash) ?></div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="alert-error" role="alert"><?= h($error) ?></div><?php endif; ?>
  <form method="post" class="form-stack">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create_admin">
    <h2 class="history-heading">Tambah Admin baru</h2>
    <div class="form-grid">
      <label class="form-field">Nama lengkap
        <input name="full_name" maxlength="120" autocomplete="name" required>
      </label>
      <label class="form-field">Email login
        <input type="email" name="email" maxlength="150" autocomplete="email" required>
      </label>
      <label class="form-field">Nomor WhatsApp
        <input type="tel" name="whatsapp" maxlength="30" autocomplete="tel" required>
      </label>
      <label class="form-field">Kata sandi awal (12–72 karakter)
        <input type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required>
      </label>
    </div>
    <span class="file-help">Gunakan kata sandi unik dan bagikan kepada Admin secara pribadi.</span>
    <button class="primary-button" type="submit">Buat akun Admin</button>
  </form>

  <h2 class="history-heading">Daftar Admin (<?= $adminCount ?>)</h2>
  <?php if ($admins === []): ?>
    <div class="empty-state">Belum ada Admin. Tambahkan akun pertama menggunakan formulir di atas.</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="order-table">
        <thead><tr><th>Nama</th><th>Email</th><th>WhatsApp</th><th>Bergabung</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody><?php foreach ($admins as $admin): ?>
          <tr>
            <td><strong><?= h($admin['full_name']) ?></strong></td>
            <td><?= h($admin['email']) ?></td>
            <td><?= h($admin['whatsapp']) ?></td>
            <td><?= h(date('d M Y', strtotime($admin['created_at']))) ?></td>
            <td><span class="status-badge <?= (int) $admin['is_active'] === 1 ? 'status-success' : 'status-danger' ?>"><?= (int) $admin['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
            <td><form method="post" class="inline-action">
              <?= csrf_field() ?><input type="hidden" name="action" value="toggle_admin"><input type="hidden" name="admin_id" value="<?= (int) $admin['id'] ?>">
              <button class="small-action <?= (int) $admin['is_active'] === 1 ? 'danger-action' : '' ?>" type="submit"><?= (int) $admin['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
            </form></td>
          </tr>
        <?php endforeach; ?></tbody>
      </table>
    </div>
  <?php endif; ?>
  <?php if ($totalPages > 1): ?>
    <nav class="pagination" aria-label="Halaman daftar Admin">
      <?php if ($page > 1): ?><a class="secondary-link" href="<?= h(app_url('superadmin/admins.php?page=' . ($page - 1))) ?>">Sebelumnya</a><?php endif; ?>
      <span>Halaman <?= $page ?> dari <?= $totalPages ?></span>
      <?php if ($page < $totalPages): ?><a class="secondary-link" href="<?= h(app_url('superadmin/admins.php?page=' . ($page + 1))) ?>">Berikutnya</a><?php endif; ?>
    </nav>
  <?php endif; ?>
</section>
<?php render_page_end(); ?>
