<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/upload.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/audit.php';
require_once __DIR__ . '/../includes/input.php';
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
                            o.quote_status, o.quote_min, o.quote_max, o.quote_amount,
                            o.quote_note, o.payment_status, o.paid_amount, o.admin_fee_percent,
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
            if ($action === 'set_quote') {
                $quoteText = input_string($_POST, 'quote_amount');
                $quoteNote = trim(input_string($_POST, 'quote_note'));
                $pdo->beginTransaction();
                $quoteOrderQuery = $pdo->prepare(
                    'SELECT quote_status, quote_min, quote_max, payment_status, paid_amount,
                            work_status, assigned_admin_id
                     FROM orders WHERE id = :order_id FOR UPDATE'
                );
                $quoteOrderQuery->execute(['order_id' => $orderId]);
                $quoteOrder = $quoteOrderQuery->fetch();
                if (!$quoteOrder || (!$isSuperAdmin && (int) $quoteOrder['assigned_admin_id'] !== (int) $user['id'])
                    || $quoteOrder['work_status'] === 'cancelled'
                    || !in_array($quoteOrder['quote_status'], ['pending', 'awaiting_customer'], true)
                    || $quoteOrder['payment_status'] !== 'unpaid'
                    || (float) $quoteOrder['paid_amount'] > 0) {
                    throw new RuntimeException('Penawaran hanya dapat diperbarui sebelum pelanggan menyetujuinya.');
                }
                if (preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $quoteText) !== 1) {
                    throw new RuntimeException('Masukkan nominal penawaran yang valid.');
                }
                $quoteAmount = (float) $quoteText;
                $minimum = (float) $quoteOrder['quote_min'];
                $maximum = $quoteOrder['quote_max'] === null ? null : (float) $quoteOrder['quote_max'];
                if ($quoteAmount < $minimum || ($maximum !== null && $quoteAmount > $maximum)) {
                    throw new RuntimeException('Nominal penawaran harus berada dalam rentang harga paket.');
                }
                if (text_character_length($quoteNote) > 500) {
                    throw new RuntimeException('Catatan penawaran maksimal 500 karakter.');
                }
                $saveQuote = $pdo->prepare(
                    "UPDATE orders
                     SET quote_status = 'awaiting_customer',
                         quote_amount = :quote_amount,
                         quote_note = :quote_note
                     WHERE id = :order_id"
                );
                $saveQuote->execute([
                    'quote_amount' => $quoteAmount,
                    'quote_note' => $quoteNote === '' ? null : $quoteNote,
                    'order_id' => $orderId,
                ]);
                $pdo->commit();
                log_activity($pdo, (int) $user['id'], 'set_order_quote', 'orders', $orderId, [
                    'quote_amount' => $quoteAmount,
                ]);
                mj_notify_order_status($pdo, [
                    'customer_email' => $order['customer_email'],
                    'customer_name' => $order['customer_name'],
                    'order_code' => $order['order_code'],
                    'status_label' => 'Penawaran harga tersedia untuk ditinjau',
                    'note' => $quoteNote,
                ]);
                $flash = 'Penawaran harga berhasil dikirim kepada pelanggan.';
            } elseif ($action === 'update_status') {
                if (!in_array($order['quote_status'], ['not_required', 'accepted'], true)) {
                    throw new RuntimeException('Tunggu hingga pelanggan menyetujui penawaran harga sebelum memulai pekerjaan.');
                }
                $newStatus = input_string($_POST, 'work_status');
                $allowedStatuses = ['in_progress', 'review', 'revision', 'completed'];
                if (!in_array($newStatus, $allowedStatuses, true)) {
                    throw new RuntimeException('Status pengerjaan tidak valid.');
                }
                if ($order['work_status'] === 'cancelled') {
                    throw new RuntimeException('Pesanan yang dibatalkan tidak dapat diperbarui.');
                }
                if ($newStatus === 'completed') {
                    $finalFileQuery = $pdo->prepare(
                        "SELECT EXISTS(
                            SELECT 1 FROM order_files
                            WHERE order_id = :order_id AND file_role = 'final'
                         )"
                    );
                    $finalFileQuery->execute(['order_id' => $orderId]);
                    if (!(bool) $finalFileQuery->fetchColumn()) {
                        throw new RuntimeException('Unggah berkas final sebelum menandai pesanan selesai.');
                    }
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
                if (!in_array($order['quote_status'], ['not_required', 'accepted'], true)) {
                    throw new RuntimeException('Tunggu hingga pelanggan menyetujui penawaran harga sebelum mengunggah hasil.');
                }
                $fileRole = input_string($_POST, 'file_role');
                if (!in_array($fileRole, ['draft', 'final'], true)) {
                    throw new RuntimeException('Jenis file hasil tidak valid.');
                }
                if ($order['work_status'] === 'cancelled') {
                    throw new RuntimeException('Pesanan yang dibatalkan tidak dapat menerima berkas hasil.');
                }
                if ($fileRole === 'draft' && $order['work_status'] === 'completed') {
                    throw new RuntimeException('Pesanan sudah selesai. Ajukan revisi sebelum mengirim draft baru.');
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
                if ($newWorkStatus !== $order['work_status']) {
                    mj_notify_order_status($pdo, [
                        'customer_email' => $order['customer_email'],
                        'customer_name' => $order['customer_name'],
                        'order_code' => $order['order_code'],
                        'status_label' => $fileRole === 'final'
                            ? 'Hasil final tersedia dan pesanan selesai'
                            : 'Draft tersedia untuk ditinjau',
                    ]);
                }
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
               o.admin_fee_amount, o.admin_fee_percent, o.payment_status, o.work_status,
               o.quote_status, o.quote_min, o.quote_max, o.quote_amount, o.quote_note,
               o.revision_used,
               p.title AS package_title, p.max_revisions, u.full_name AS customer_name,
               (SELECT id FROM order_files WHERE order_id = o.id AND file_role = 'brief' ORDER BY id DESC LIMIT 1) AS brief_file_id,
               (SELECT id FROM order_files WHERE order_id = o.id AND file_role = 'final' ORDER BY id DESC LIMIT 1) AS final_file_id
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
    <div><div class="eyebrow">RUANG KERJA TIM</div><h1>Daftar tugas saya</h1><p>Perbarui status dan unggah hasil pesanan yang ditugaskan kepada Anda. Diskusi menghubungkan Anda dengan pelanggan dan Super Admin; catatan internal hanya terlihat tim.</p></div>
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
          <?php foreach ($orders as $order):
              $quoteReady = in_array($order['quote_status'], ['not_required', 'accepted'], true);
              $canManageWork = $quoteReady && $order['work_status'] !== 'cancelled';
          ?>
            <tr>
              <td><strong><?= h($order['order_code']) ?></strong><br><span class="locked-text"><?= h($order['customer_name']) ?></span>
                <?php if ($order['brief_file_id']): ?><br><a class="download-link" href="<?= h(app_url('download.php?file_id=' . (int) $order['brief_file_id'])) ?>">Unduh brief</a><?php endif; ?>
              </td>
              <td><strong><?= h($order['package_title']) ?></strong><br><?= h($order['topic_title']) ?>
                <?php if ($order['customer_notes'] !== ''): ?><br><span class="locked-text"><?= h($order['customer_notes']) ?></span><?php endif; ?>
              </td>
              <td><?= h(date('d M Y', strtotime($order['deadline_at']))) ?></td>
              <td><?php if ($quoteReady): ?>Rp<?= h(number_format((float) $order['admin_fee_amount'], 0, ',', '.')) ?>
                  <?php else: ?><span class="locked-text">Dihitung setelah harga disetujui</span><?php endif; ?></td>
              <td>
                <?php if ($canManageWork): ?><form method="post" class="inline-action">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update_status">
                  <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                  <select name="work_status" aria-label="Status untuk <?= h($order['order_code']) ?>" required>
                    <?php if (!in_array($order['work_status'], ['in_progress', 'review', 'revision', 'completed'], true)): ?>
                      <option value="" selected disabled><?= $order['work_status'] === 'assigned' ? 'Ditugaskan — pilih status baru' : 'Pesanan baru — pilih status' ?></option>
                    <?php endif; ?>
                    <?php foreach (['in_progress' => 'Dikerjakan', 'review' => 'Review draft', 'revision' => 'Revisi', 'completed' => 'Selesai'] as $status => $label): ?>
                      <option value="<?= h($status) ?>" <?= $order['work_status'] === $status ? 'selected' : '' ?> <?= $status === 'completed' && !$order['final_file_id'] && $order['work_status'] !== 'completed' ? 'disabled' : '' ?>><?= h($label) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button class="small-action" type="submit">Simpan</button>
                </form><?php else: ?>
                  <span class="status-badge status-pending"><?= $order['quote_status'] === 'pending' ? 'Menunggu penawaran' : ($order['quote_status'] === 'awaiting_customer' ? 'Menunggu persetujuan harga' : 'Pesanan dibatalkan') ?></span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($order['work_status'] !== 'cancelled'
                    && in_array($order['quote_status'], ['pending', 'awaiting_customer'], true)): ?>
                  <form method="post" class="form-stack quote-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="set_quote">
                    <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                    <label class="form-field">Harga final (Rp)
                      <input type="number" name="quote_amount" min="<?= h(number_format((float) $order['quote_min'], 2, '.', '')) ?>" <?= $order['quote_max'] !== null ? 'max="' . h(number_format((float) $order['quote_max'], 2, '.', '')) . '"' : '' ?> step="0.01" value="<?= h(number_format((float) ($order['quote_amount'] ?? $order['quote_min']), 2, '.', '')) ?>" required>
                    </label>
                    <span class="file-help">Batas: Rp<?= h(number_format((float) $order['quote_min'], 0, ',', '.')) ?><?= $order['quote_max'] !== null ? ' – Rp' . h(number_format((float) $order['quote_max'], 0, ',', '.')) : ' ke atas' ?>.</span>
                    <label class="form-field">Catatan penawaran (opsional)
                      <textarea name="quote_note" maxlength="500" rows="2"><?= h($order['quote_note'] ?? '') ?></textarea>
                    </label>
                    <button class="small-action" type="submit"><?= $order['quote_status'] === 'pending' ? 'Kirim penawaran' : 'Perbarui penawaran' ?></button>
                  </form>
                <?php endif; ?>
                <a class="download-link" href="<?= h(app_url('order_chat.php?order_id=' . (int) $order['id'])) ?>">Diskusi pelanggan &amp; Super Admin</a>
                <br><a class="download-link" href="<?= h(app_url('revision_history.php?order_id=' . (int) $order['id'])) ?>">Riwayat revisi</a>
                <?php if ($canManageWork): ?>
                <form method="post" enctype="multipart/form-data" class="upload-action">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="upload_output">
                  <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                  <select name="file_role" aria-label="Jenis berkas">
                    <option value="draft">Draft</option><option value="final">Final</option>
                  </select>
                  <input type="file" name="output_file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.sav,.zip,.jpg,.jpeg,.png" required>
                  <button class="small-action" type="submit">Unggah</button>
                  <span class="file-help">File final akan menandai pesanan selesai secara otomatis.</span>
                </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php render_page_end(); ?>
