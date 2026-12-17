<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/audit.php';
require_once __DIR__ . '/../includes/view.php';

require_role(['super_admin']);
$user = current_user();
$error = '';
$flash = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $customerId = filter_var(input_string($_POST, 'customer_id'), FILTER_VALIDATE_INT);
    if (!is_int($customerId) || $customerId <= 0) {
        $error = 'Akun pelanggan tidak valid.';
    } else {
        try {
            $update = $pdo->prepare(
                "UPDATE users SET is_active = 1 - is_active WHERE id = :id AND role = 'user'"
            );
            $update->execute(['id' => $customerId]);
            if ($update->rowCount() !== 1) {
                throw new RuntimeException('Akun pelanggan tidak ditemukan atau statusnya tidak berubah.');
            }
            log_activity($pdo, (int) $user['id'], 'toggle_customer_account', 'users', $customerId);
            header('Location: ' . app_url('superadmin/users.php?saved=1'), true, 303);
            exit;
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log('Mimi Joki customer account update failed: ' . $exception->getMessage());
            $error = 'Akun pelanggan belum dapat diperbarui.';
        }
    }
}
if (input_string($_GET, 'saved') === '1') {
    $flash = 'Status akun pelanggan berhasil diperbarui.';
}
$pageSize = 50;
$requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
$page = is_int($requestedPage) && $requestedPage > 0 ? $requestedPage : 1;
$customerCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$totalPages = max(1, (int) ceil($customerCount / $pageSize));
$page = min($page, $totalPages);
$customersQuery = $pdo->prepare(
    "SELECT u.id, u.full_name, u.email, u.whatsapp, u.is_active, u.created_at,
            COUNT(o.id) AS order_count
     FROM users u LEFT JOIN orders o ON o.user_id = u.id
     WHERE u.role = 'user'
     GROUP BY u.id, u.full_name, u.email, u.whatsapp, u.is_active, u.created_at
     ORDER BY u.created_at DESC, u.id DESC
     LIMIT :page_size OFFSET :page_offset"
);
$customersQuery->bindValue(':page_size', $pageSize, PDO::PARAM_INT);
$customersQuery->bindValue(':page_offset', ($page - 1) * $pageSize, PDO::PARAM_INT);
$customersQuery->execute();
$customers = $customersQuery->fetchAll();

render_page_start('Kelola pelanggan');
?>
<section class="content-card">
  <div class="content-heading">
    <div><div class="eyebrow">MANAJEMEN AKUN</div><h1>Kelola pelanggan</h1><p>Lihat status akun dan jumlah pesanan pelanggan. Akun nonaktif tidak dapat masuk atau membuat pesanan baru.</p></div>
    <a class="secondary-link" href="<?= h(app_url('superadmin/dashboard.php')) ?>">Panel Super Admin</a>
  </div>
  <?php if ($flash !== ''): ?><div class="alert-success" role="status"><?= h($flash) ?></div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="alert-error" role="alert"><?= h($error) ?></div><?php endif; ?>
  <p class="file-help">Total akun pelanggan: <?= $customerCount ?>.</p>
  <?php if ($customers === []): ?>
    <div class="empty-state">Belum ada akun pelanggan.</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="order-table">
        <thead><tr><th>Nama</th><th>Email</th><th>WhatsApp</th><th>Pesanan</th><th>Bergabung</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody><?php foreach ($customers as $customer): ?>
          <tr>
            <td><strong><?= h($customer['full_name']) ?></strong></td>
            <td><?= h($customer['email']) ?></td>
            <td><?= h($customer['whatsapp']) ?></td>
            <td><?= (int) $customer['order_count'] ?></td>
            <td><?= h(date('d M Y', strtotime($customer['created_at']))) ?></td>
            <td><span class="status-badge <?= (int) $customer['is_active'] === 1 ? 'status-success' : 'status-danger' ?>"><?= (int) $customer['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
            <td><form method="post" class="inline-action">
              <?= csrf_field() ?><input type="hidden" name="customer_id" value="<?= (int) $customer['id'] ?>">
              <button class="small-action <?= (int) $customer['is_active'] === 1 ? 'danger-action' : '' ?>" type="submit"><?= (int) $customer['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
            </form></td>
          </tr>
        <?php endforeach; ?></tbody>
      </table>
    </div>
  <?php endif; ?>
  <?php if ($totalPages > 1): ?>
    <nav class="pagination" aria-label="Halaman daftar pelanggan">
      <?php if ($page > 1): ?><a class="secondary-link" href="<?= h(app_url('superadmin/users.php?page=' . ($page - 1))) ?>">Sebelumnya</a><?php endif; ?>
      <span>Halaman <?= $page ?> dari <?= $totalPages ?></span>
      <?php if ($page < $totalPages): ?><a class="secondary-link" href="<?= h(app_url('superadmin/users.php?page=' . ($page + 1))) ?>">Berikutnya</a><?php endif; ?>
    </nav>
  <?php endif; ?>
</section>
<?php render_page_end(); ?>
