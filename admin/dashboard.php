<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/upload.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/audit.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/view.php';

require_role(['admin', 'super_admin']);
$user = current_user();
$isSuperAdmin = $user['role'] === 'super_admin';
$flash = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = input_string($_POST, 'action');
    $orderId = filter_var(input_string($_POST, 'order_id'), FILTER_VALIDATE_INT);
    $orderId = is_int($orderId) && $orderId > 0 ? $orderId : 0;
    $order = null;
    if ($orderId > 0) {
        $checkSql = 'SELECT o.id, o.order_code, o.assigned_admin_id, o.work_status,
                            u.email AS customer_email, u.full_name AS customer_name
                     FROM orders o JOIN users u ON u.id = o.user_id
                     WHERE o.id = :order_id';
        $params = ['order_id' => $orderId];
        if (!$isSuperAdmin) {
            $checkSql .= ' AND o.assigned_admin_id = :admin_id';
            $params['admin_id'] = $user['id'];
        }
        $check = $pdo->prepare($checkSql . ' LIMIT 1');
        $check->execute($params);
        $order = $check->fetch();
    }

    if (!$order) {
        $error = 'Pesanan tidak ditemukan atau bukan tugas yang ditugaskan kepada Anda.';
    } else {
        $storedPath = null;
        try {
            if ($action === 'update_status') {
                $newStatus = input_string($_POST, 'work_status');
                $allowedStatuses = ['in_progress', 'review', 'revision', 'completed'];
                if (!in_array($newStatus, $allowedStatuses, true)) {
                    throw new RuntimeException('Status pengerjaan tidak valid.');
                }
                $update = $pdo->prepare('UPDATE orders SET work_status = :status WHERE id = :order_id');
                $update->execute(['status' => $newStatus, 'order_id' => $orderId]);
                log_activity($pdo, (int) $user['id'], 'update_order_status', 'orders', $orderId, ['work_status' => $newStatus]);
                if ($newStatus !== $order['work_status']) {
                    $statusLabels = [
                        'in_progress' => 'Sedang dikerjakan',
                        'review' => 'Menunggu review',
                        'revision' => 'Dalam revisi',
                        'completed' => 'Selesai',
                    ];
                    mj_notify_order_status($pdo, [
                        'customer_email' => $order['customer_email'],
                        'customer_name' => $order['customer_name'],
                        'order_code' => $order['order_code'],
                        'status_label' => $statusLabels[$newStatus],
                    ]);
                }
                $flash = 'Status ' . $order['order_code'] . ' berhasil diperbarui.';
            } elseif ($action === 'upload_output') {
                $fileRole = input_string($_POST, 'file_role');
                if (!in_array($fileRole, ['draft', 'final'], true)) {
                    throw new RuntimeException('Jenis file hasil tidak valid.');
                }
                if ($fileRole === 'final' && $order['work_status'] !== 'completed') {
                    throw new RuntimeException('Tandai pengerjaan selesai sebelum mengunggah file final.');
                }
                $uploaded = handle_secure_upload($_FILES['output_file'] ?? [], $fileRole === 'final' ? 'finals' : 'drafts');
                $storedPath = $uploaded['path'];
                $notes = trim(input_string($_POST, 'notes'));
                if (strlen($notes) > 20000) {
                    throw new RuntimeException('Catatan file terlalu panjang.');
                }

                $pdo->beginTransaction();
                $insert = $pdo->prepare(
                    'INSERT INTO order_files (order_id, uploaded_by, file_role, file_path, original_name, notes)
                     VALUES (:order_id, :user_id, :file_role, :file_path, :original_name, :notes)'
                );
                $insert->execute([
                    'order_id' => $orderId,
                    'user_id' => $user['id'],
                    'file_role' => $fileRole,
                    'file_path' => $uploaded['path'],
                    'original_name' => $uploaded['original_name'],
                    'notes' => $notes,
                ]);
                $newWorkStatus = $fileRole === 'draft' ? 'review' : 'completed';
                $update = $pdo->prepare('UPDATE orders SET work_status = :work_status WHERE id = :order_id');
                $update->execute(['work_status' => $newWorkStatus, 'order_id' => $orderId]);
                $pdo->commit();
                log_activity($pdo, (int) $user['id'], 'upload_order_output', 'orders', $orderId, ['file_role' => $fileRole]);
                $flash = 'File ' . $fileRole . ' untuk ' . $order['order_code'] . ' berhasil diunggah.';
            } else {
                throw new RuntimeException('Aksi tidak dikenali.');
            }
        } catch (RuntimeException | InvalidArgumentException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($storedPath !== null) {
                remove_stored_upload($storedPath);
            }
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($storedPath !== null) {
                remove_stored_upload($storedPath);
            }
            error_log('Mimi Joki staff action failed: ' . $exception->getMessage());
            $error = 'Perubahan belum dapat disimpan. Silakan coba kembali.';
        }
    }
}

$sql = "SELECT o.id, o.order_code, o.topic_title, o.customer_notes, o.deadline_at,
               o.admin_fee_amount, o.payment_status, o.work_status, o.revision_used,
               p.title AS package_title, p.max_revisions, u.full_name AS customer_name,
               (SELECT id FROM order_files WHERE order_id = o.id AND file_role = 'brief' ORDER BY id DESC LIMIT 1) AS brief_file_id
        FROM orders o
        JOIN service_packages p ON p.id = o.package_id
        JOIN users u ON u.id = o.user_id";
$queryParams = [];
if (!$isSuperAdmin) {
    $sql .= ' WHERE o.assigned_admin_id = :admin_id';
    $queryParams['admin_id'] = $user['id'];
}
$sql .= ' ORDER BY o.deadline_at ASC';
$statement = $pdo->prepare($sql);
$statement->execute($queryParams);
$orders = $statement->fetchAll();

render_page_start('Ruang kerja tim');
?>
<section class="content-card">
  <div class="content-heading">
    <div><div class="eyebrow">RUANG KERJA TIM</div><h1>Daftar tugas saya</h1><p>Admin hanya melihat nama depan akun pelanggan dan pesanan yang ditugaskan kepadanya.</p></div>
    <?php if ($isSuperAdmin): ?><a class="secondary-link" href="<?= h(app_url('superadmin/dashboard.php')) ?>">Panel super admin</a><?php endif; ?>
  </div>
  <?php if ($flash !== ''): ?><div class="alert-success" role="status"><?= h($flash) ?></div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="alert-error" role="alert"><?= h($error) ?></div><?php endif; ?>
  <?php if ($orders === []): ?>
    <div class="empty-state">Belum ada pesanan yang ditugaskan.</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="order-table">
        <thead><tr><th>Pesanan</th><th>Paket &amp; topik</th><th>Deadline</th><th>Fee tim</th><th>Status kerja</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($orders as $order): ?>
            <tr>
              <td><strong><?= h($order['order_code']) ?></strong><br><span class="locked-text"><?= h($order['customer_name']) ?></span>
                <?php if ($order['brief_file_id']): ?><br><a class="download-link" href="<?= h(app_url('download.php?file_id=' . (int) $order['brief_file_id'])) ?>">Unduh brief</a><?php endif; ?>
              </td>
              <td><strong><?= h($order['package_title']) ?></strong><br><?= h($order['topic_title']) ?>
                <?php if ($order['customer_notes'] !== ''): ?><br><span class="locked-text"><?= h($order['customer_notes']) ?></span><?php endif; ?>
              </td>
              <td><?= h(date('d M Y', strtotime($order['deadline_at']))) ?></td>
              <td>Rp<?= h(number_format((float) $order['admin_fee_amount'], 0, ',', '.')) ?></td>
              <td>
                <form method="post" class="inline-action">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update_status">
                  <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                  <select name="work_status" aria-label="Status untuk <?= h($order['order_code']) ?>">
                    <?php foreach (['in_progress' => 'Dikerjakan', 'review' => 'Review draft', 'revision' => 'Revisi', 'completed' => 'Selesai'] as $status => $label): ?>
                      <option value="<?= h($status) ?>" <?= $order['work_status'] === $status ? 'selected' : '' ?>><?= h($label) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button class="small-action" type="submit">Simpan</button>
                </form>
              </td>
              <td>
                <a class="download-link" href="<?= h(app_url('order_chat.php?order_id=' . (int) $order['id'])) ?>">Diskusi</a>
                <br><a class="download-link" href="<?= h(app_url('revision_history.php?order_id=' . (int) $order['id'])) ?>">Riwayat revisi</a>
                <form method="post" enctype="multipart/form-data" class="upload-action">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="upload_output">
                  <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                  <select name="file_role" aria-label="Jenis berkas">
                    <option value="draft">Draft</option><option value="final" <?= $order['work_status'] !== 'completed' ? 'disabled' : '' ?>>Final</option>
                  </select>
                  <input type="file" name="output_file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.sav,.zip,.jpg,.jpeg,.png" required>
                  <button class="small-action" type="submit">Unggah</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php render_page_end(); ?>
