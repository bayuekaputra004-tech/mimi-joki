<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/audit.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/view.php';

require_role(['super_admin']);
$flash = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = input_string($_POST, 'action');
    $orderId = filter_var(input_string($_POST, 'order_id'), FILTER_VALIDATE_INT);
    $orderId = is_int($orderId) && $orderId > 0 ? $orderId : 0;

    try {
        if ($orderId <= 0) {
            throw new RuntimeException('Pesanan tidak valid.');
        }
        if ($action === 'assign_admin') {
            $adminId = filter_var(input_string($_POST, 'admin_id'), FILTER_VALIDATE_INT);
            $adminId = is_int($adminId) && $adminId > 0 ? $adminId : null;
            if ($adminId !== null) {
                $checkAdmin = $pdo->prepare("SELECT id FROM users WHERE id = :id AND role = 'admin' AND is_active = 1");
                $checkAdmin->execute(['id' => $adminId]);
                if (!$checkAdmin->fetchColumn()) {
                    throw new RuntimeException('Akun tim tidak ditemukan atau tidak aktif.');
                }
            }
            $hasAdmin = $adminId === null ? 0 : 1;
            $assign = $pdo->prepare(
                "UPDATE orders
                 SET assigned_admin_id = :admin_id,
                     work_status = CASE
                         WHEN :has_admin = 1 AND work_status = 'new' THEN 'assigned'
                         WHEN :unassign = 1 AND work_status = 'assigned' THEN 'new'
                         ELSE work_status
                     END
                 WHERE id = :order_id"
            );
            $assign->execute([
                'admin_id' => $adminId,
                'has_admin' => $hasAdmin,
                'unassign' => $hasAdmin === 0 ? 1 : 0,
                'order_id' => $orderId,
            ]);
            if ($assign->rowCount() === 0) {
                $exists = $pdo->prepare('SELECT id FROM orders WHERE id = :id');
                $exists->execute(['id' => $orderId]);
                if (!$exists->fetchColumn()) {
                    throw new RuntimeException('Pesanan tidak ditemukan.');
                }
            }
            log_activity($pdo, (int) current_user()['id'], 'assign_order', 'orders', $orderId, [
                'assigned_admin_id' => $adminId,
            ]);
            $flash = 'Penugasan tim berhasil diperbarui.';
        } elseif ($action === 'verify_payment') {
            $decision = input_string($_POST, 'decision');
            if (!in_array($decision, ['verify', 'reject'], true)) {
                throw new RuntimeException('Keputusan verifikasi tidak valid.');
            }

            $pdo->beginTransaction();
            $orderQuery = $pdo->prepare(
                'SELECT o.*, u.email AS customer_email, u.full_name AS customer_name
                 FROM orders o JOIN users u ON u.id = o.user_id
                 WHERE o.id = :id FOR UPDATE'
            );
            $orderQuery->execute(['id' => $orderId]);
            $order = $orderQuery->fetch();
            if (!$order || $order['payment_status'] !== 'pending_verification') {
                throw new RuntimeException('Pesanan tidak memiliki pembayaran yang sedang menunggu verifikasi.');
            }
            if ($decision === 'verify' && $order['work_status'] === 'cancelled') {
                throw new RuntimeException('Pembayaran pesanan yang dibatalkan tidak dapat diverifikasi.');
            }
            $paymentQuery = $pdo->prepare(
                "SELECT * FROM order_payments
                 WHERE order_id = :order_id AND status = 'pending'
                 ORDER BY id DESC LIMIT 1 FOR UPDATE"
            );
            $paymentQuery->execute(['order_id' => $orderId]);
            $payment = $paymentQuery->fetch();
            if (!$payment) {
                throw new RuntimeException('Bukti pembayaran pending tidak ditemukan.');
            }

            $amount = (float) $payment['amount'];
            $quoted = (float) $order['quoted_price'];
            $previouslyPaid = (float) $order['paid_amount'];
            if ($decision === 'verify') {
                $expectedAmount = match ($payment['payment_type']) {
                    'dp' => $order['payment_scheme'] === 'dp_50' && $previouslyPaid <= 0
                        ? round($quoted * 0.5, 2) : -1,
                    'full' => $previouslyPaid <= 0 ? $quoted : -1,
                    'settlement' => $previouslyPaid > 0
                        ? round($quoted - $previouslyPaid, 2) : -1,
                    default => -1,
                };
                if ($expectedAmount <= 0 || abs($amount - $expectedAmount) > 0.009) {
                    throw new RuntimeException('Nominal atau jenis pembayaran tidak sesuai jumlah yang harus dibayar.');
                }
                $newPaid = round($previouslyPaid + $amount, 2);
                $newRemaining = max(0, round($quoted - $newPaid, 2));
                $newPaymentStatus = $newRemaining === 0.0 ? 'paid' : 'dp_verified';
                $newRecordStatus = 'verified';
                $successMessage = $newPaymentStatus === 'paid'
                    ? 'Pelunasan pembayaran terverifikasi.'
                    : 'Pembayaran DP 50% terverifikasi.';
            } else {
                $newPaid = $previouslyPaid;
                $newRemaining = (float) $order['remaining_amount'];
                $newPaymentStatus = $previouslyPaid > 0 ? 'dp_verified' : 'rejected';
                $newRecordStatus = 'rejected';
                $successMessage = 'Bukti pembayaran ditolak. Status pembayaran diperbarui.';
            }

            $updatePayment = $pdo->prepare(
                'UPDATE order_payments SET status = :status, verified_by = :admin_id, verified_at = NOW() WHERE id = :id'
            );
            $updatePayment->execute([
                'status' => $newRecordStatus,
                'admin_id' => current_user()['id'],
                'id' => $payment['id'],
            ]);
            $updateOrder = $pdo->prepare(
                'UPDATE orders SET payment_status = :status, paid_amount = :paid, remaining_amount = :remaining WHERE id = :id'
            );
            $updateOrder->execute([
                'status' => $newPaymentStatus,
                'paid' => $newPaid,
                'remaining' => $newRemaining,
                'id' => $orderId,
            ]);
            $pdo->commit();
            log_activity($pdo, (int) current_user()['id'], 'verify_payment', 'order_payments', (int) $payment['id'], [
                'order_id' => $orderId,
                'decision' => $decision,
                'amount' => $amount,
            ]);
            mj_notify_order_status($pdo, [
                'customer_email' => $order['customer_email'],
                'customer_name' => $order['customer_name'],
                'order_code' => $order['order_code'],
                'status_label' => match ($newPaymentStatus) {
                    'paid' => 'Pembayaran lunas dan terverifikasi',
                    'dp_verified' => 'DP terverifikasi',
                    default => 'Bukti pembayaran ditolak',
                },
            ]);
            $flash = $successMessage;
        } else {
            throw new RuntimeException('Aksi tidak dikenali.');
        }
    } catch (RuntimeException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Mimi Joki superadmin action failed: ' . $exception->getMessage());
        $error = 'Perubahan belum dapat disimpan. Silakan coba kembali.';
    }
}

$kpi = $pdo->query(
    "SELECT COUNT(*) AS total_orders,
            COALESCE(SUM(paid_amount), 0) AS total_received,
            COALESCE(SUM(CASE WHEN quote_status IN ('not_required', 'accepted') THEN remaining_amount ELSE 0 END), 0) AS total_remaining,
            COALESCE(SUM(CASE WHEN quote_status IN ('not_required', 'accepted') THEN admin_fee_amount ELSE 0 END), 0) AS total_admin_fee
     FROM orders WHERE work_status <> 'cancelled'"
)->fetch();
$admins = $pdo->query(
    "SELECT id, full_name FROM users WHERE role = 'admin' AND is_active = 1 ORDER BY full_name ASC"
)->fetchAll();
$orders = $pdo->query(
    "SELECT o.*, p.title AS package_title, u.full_name AS customer_name, u.whatsapp AS customer_wa,
            a.full_name AS admin_name,
            (SELECT id FROM order_payments WHERE order_id = o.id AND status = 'pending' ORDER BY id DESC LIMIT 1) AS pending_payment_id,
            (SELECT payment_type FROM order_payments WHERE order_id = o.id AND status = 'pending' ORDER BY id DESC LIMIT 1) AS pending_payment_type,
            (SELECT amount FROM order_payments WHERE order_id = o.id AND status = 'pending' ORDER BY id DESC LIMIT 1) AS pending_payment_amount
     FROM orders o
     JOIN service_packages p ON p.id = o.package_id
     JOIN users u ON u.id = o.user_id
     LEFT JOIN users a ON a.id = o.assigned_admin_id
     ORDER BY o.created_at DESC"
)->fetchAll();

render_page_start('Panel super admin');
?>
<section class="content-card">
  <div class="content-heading"><div><div class="eyebrow">PANEL KENDALI</div><h1>Ringkasan bisnis</h1><p>Pantau pembayaran, penugasan, dan status pesanan.</p></div><a class="secondary-link" href="<?= h(app_url('admin/dashboard.php')) ?>">Tampilan tim</a></div>
  <?php if ($flash !== ''): ?><div class="alert-success" role="status"><?= h($flash) ?></div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="alert-error" role="alert"><?= h($error) ?></div><?php endif; ?>
  <div class="kpi-grid">
    <article><span>Total pesanan</span><strong><?= (int) $kpi['total_orders'] ?></strong></article>
    <article><span>Uang masuk</span><strong>Rp<?= h(number_format((float) $kpi['total_received'], 0, ',', '.')) ?></strong></article>
    <article><span>Sisa piutang</span><strong>Rp<?= h(number_format((float) $kpi['total_remaining'], 0, ',', '.')) ?></strong></article>
    <article><span>Fee tim</span><strong>Rp<?= h(number_format((float) $kpi['total_admin_fee'], 0, ',', '.')) ?></strong></article>
  </div>
  <?php if ($orders === []): ?>
    <div class="empty-state">Belum ada pesanan masuk.</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="order-table">
        <thead><tr><th>Pesanan &amp; pelanggan</th><th>Paket &amp; pembayaran</th><th>Verifikasi bukti</th><th>Penugasan tim</th><th>Diskusi</th></tr></thead>
        <tbody>
          <?php foreach ($orders as $order):
              $waDigits = preg_replace('/\D+/', '', (string) $order['customer_wa']) ?? '';
              if (str_starts_with($waDigits, '0')) {
                  $waDigits = '62' . substr($waDigits, 1);
              }
          ?>
            <tr>
              <td><strong><?= h($order['order_code']) ?></strong><br><?= h($order['customer_name']) ?><br>
                <a class="download-link" href="https://wa.me/<?= h($waDigits) ?>" target="_blank" rel="noopener noreferrer">WhatsApp: <?= h($order['customer_wa']) ?></a><br>
                <span class="locked-text"><?= h(date('d M Y', strtotime($order['deadline_at']))) ?></span>
              </td>
              <td><?= h($order['package_title']) ?><br><span class="locked-text">
                <?php if ($order['quote_status'] === 'pending'): ?>
                  Menunggu penawaran · dasar Rp<?= h(number_format((float) $order['quote_min'], 0, ',', '.')) ?><?= $order['quote_max'] !== null ? ' – Rp' . h(number_format((float) $order['quote_max'], 0, ',', '.')) : ' ke atas' ?>
                <?php elseif ($order['quote_status'] === 'awaiting_customer'): ?>
                  Penawaran Rp<?= h(number_format((float) $order['quote_amount'], 0, ',', '.')) ?> · menunggu persetujuan
                <?php else: ?>
                  Total Rp<?= h(number_format((float) $order['quoted_price'], 0, ',', '.')) ?> · Sisa Rp<?= h(number_format((float) $order['remaining_amount'], 0, ',', '.')) ?>
                <?php endif; ?>
              </span><br>
                <span class="status-badge <?= in_array($order['quote_status'], ['pending', 'awaiting_customer'], true) ? 'status-pending' : '' ?>">
                  <?= $order['quote_status'] === 'pending'
                      ? 'Menunggu penawaran'
                      : ($order['quote_status'] === 'awaiting_customer'
                          ? 'Menunggu persetujuan harga'
                          : h($order['payment_status'])) ?>
                </span>
              </td>
              <td>
                <?php if ($order['pending_payment_id'] !== null): ?>
                  <span class="locked-text"><?= h($order['pending_payment_type']) ?> · Rp<?= h(number_format((float) $order['pending_payment_amount'], 0, ',', '.')) ?></span><br>
                  <a class="download-link" href="<?= h(app_url('download.php?payment_id=' . (int) $order['pending_payment_id'])) ?>">Periksa bukti</a>
                  <?php foreach (['verify' => 'Verifikasi', 'reject' => 'Tolak'] as $decision => $label): ?>
                    <form method="post" class="inline-action">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="verify_payment">
                      <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                      <input type="hidden" name="decision" value="<?= h($decision) ?>">
                      <button class="small-action" type="submit"><?= h($label) ?></button>
                    </form>
                  <?php endforeach; ?>
                <?php else: ?><span class="locked-text">Tidak ada bukti pending</span><?php endif; ?>
              </td>
              <td>
                <form method="post" class="inline-action">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="assign_admin">
                  <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                  <select name="admin_id" aria-label="Tim untuk <?= h($order['order_code']) ?>">
                    <option value="0">Belum ditugaskan</option>
                    <?php foreach ($admins as $admin): ?>
                      <option value="<?= (int) $admin['id'] ?>" <?= (int) $order['assigned_admin_id'] === (int) $admin['id'] ? 'selected' : '' ?>><?= h($admin['full_name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button class="small-action" type="submit">Simpan</button>
                </form>
                <span class="locked-text"><?= h($order['admin_name'] ?? 'Belum ditugaskan') ?></span>
              </td>
              <td><a class="download-link" href="<?= h(app_url('order_chat.php?order_id=' . (int) $order['id'])) ?>">Diskusi Admin &amp; pelanggan</a><br>
                <a class="download-link" href="<?= h(app_url('revision_history.php?order_id=' . (int) $order['id'])) ?>">Riwayat revisi</a><br>
                <span class="locked-text"><?= h($order['topic_title']) ?></span>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php render_page_end(); ?>
