<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/upload.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/audit.php';
require_once __DIR__ . '/../includes/view.php';

require_role(['user']);
$user = current_user();
$orderId = filter_var(
    $_POST['order_id'] ?? $_GET['order_id'] ?? 0,
    FILTER_VALIDATE_INT
);
$orderId = is_int($orderId) && $orderId > 0 ? $orderId : 0;
$orderQuery = $pdo->prepare(
    'SELECT o.*, p.title AS package_title
     FROM orders o
     JOIN service_packages p ON p.id = o.package_id
     WHERE o.id = :order_id AND o.user_id = :user_id
     LIMIT 1'
);
$orderQuery->execute(['order_id' => $orderId, 'user_id' => $user['id']]);
$order = $orderQuery->fetch();
if (!$order) {
    http_response_code(404);
    exit('Pesanan tidak ditemukan.');
}

$bankInfo = $pdo->query("SELECT setting_value FROM site_settings WHERE setting_key = 'bank_info' LIMIT 1")
    ->fetchColumn();
$bankInfo = is_string($bankInfo) && $bankInfo !== ''
    ? $bankInfo
    : 'Hubungi Mimi untuk informasi rekening pembayaran.';
$error = '';
$flash = '';
$eligible = [];
$paidAmount = (float) $order['paid_amount'];
$remainingAmount = (float) $order['remaining_amount'];
$quotedAmount = (float) $order['quoted_price'];
$isPending = $order['payment_status'] === 'pending_verification';
$isPaid = $order['payment_status'] === 'paid' && $remainingAmount <= 0;

if (!$isPending && !$isPaid && $remainingAmount > 0) {
    if ($paidAmount <= 0) {
        if ($order['payment_scheme'] === 'dp_50') {
            $eligible['dp'] = round($quotedAmount * 0.5, 2);
        }
        $eligible['full'] = $quotedAmount;
    } else {
        $eligible['settlement'] = $remainingAmount;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $paymentType = input_string($_POST, 'payment_type');
    $amountInput = input_string($_POST, 'amount');
    $amount = filter_var($amountInput, FILTER_VALIDATE_FLOAT);

    if ($isPending) {
        $error = 'Bukti pembayaran sebelumnya masih menunggu verifikasi.';
    } elseif ($isPaid || $eligible === []) {
        $error = 'Tidak ada pembayaran yang perlu dikirim untuk pesanan ini.';
    } elseif (!isset($eligible[$paymentType]) || !is_float($amount) && !is_int($amount)
        || $amount <= 0 || abs((float) $amount - $eligible[$paymentType]) > 0.009) {
        $error = 'Jenis pembayaran atau nominal tidak sesuai dengan jumlah yang harus dibayar.';
    } elseif (!isset($_FILES['proof_file'])
        || ($_FILES['proof_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $error = 'Silakan unggah bukti transfer JPG, PNG, atau PDF.';
    } else {
        $storedPath = null;
        try {
            $pdo->beginTransaction();
            $lockOrder = $pdo->prepare('SELECT * FROM orders WHERE id = :id AND user_id = :user_id FOR UPDATE');
            $lockOrder->execute(['id' => $orderId, 'user_id' => $user['id']]);
            $currentOrder = $lockOrder->fetch();
            if (!$currentOrder
                || $currentOrder['payment_status'] === 'pending_verification'
                || $currentOrder['payment_status'] === 'paid'
                || (float) $currentOrder['remaining_amount'] <= 0) {
                throw new RuntimeException('Status pembayaran berubah. Muat ulang halaman dan periksa kembali.');
            }

            $currentPaid = (float) $currentOrder['paid_amount'];
            $currentRemaining = (float) $currentOrder['remaining_amount'];
            $expectedAmount = match ($paymentType) {
                'dp' => $currentOrder['payment_scheme'] === 'dp_50' && $currentPaid <= 0
                    ? round((float) $currentOrder['quoted_price'] * 0.5, 2) : -1,
                'full' => $currentPaid <= 0 ? (float) $currentOrder['quoted_price'] : -1,
                'settlement' => $currentPaid > 0 ? $currentRemaining : -1,
                default => -1,
            };
            if ($expectedAmount <= 0 || abs((float) $amount - $expectedAmount) > 0.009) {
                throw new RuntimeException('Nominal pembayaran tidak sesuai dengan sisa tagihan terbaru.');
            }

            $uploaded = handle_secure_upload($_FILES['proof_file'], 'payments');
            if (!in_array(pathinfo($uploaded['original_name'], PATHINFO_EXTENSION), ['jpg', 'jpeg', 'png', 'pdf'], true)) {
                remove_stored_upload($uploaded['path']);
                throw new RuntimeException('Bukti pembayaran harus berupa JPG, PNG, atau PDF.');
            }
            $storedPath = $uploaded['path'];
            $payment = $pdo->prepare(
                "INSERT INTO order_payments (order_id, payment_type, amount, proof_path, status)
                 VALUES (:order_id, :type, :amount, :path, 'pending')"
            );
            $payment->execute([
                'order_id' => $orderId,
                'type' => $paymentType,
                'amount' => $amount,
                'path' => $uploaded['path'],
            ]);
            $paymentId = (int) $pdo->lastInsertId();
            $update = $pdo->prepare(
                "UPDATE orders SET payment_status = 'pending_verification' WHERE id = :id"
            );
            $update->execute(['id' => $orderId]);
            $pdo->commit();
            log_activity($pdo, (int) $user['id'], 'submit_payment_proof', 'order_payments', $paymentId, [
                'order_id' => $orderId,
                'payment_type' => $paymentType,
                'amount' => (float) $amount,
            ]);
            $flash = 'Bukti pembayaran berhasil dikirim. Menunggu verifikasi Super Admin.';
            $isPending = true;
            $eligible = [];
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
            error_log('Mimi Joki payment submission failed: ' . $exception->getMessage());
            $error = 'Bukti belum dapat dikirim. Periksa file atau coba kembali.';
        }
    }
}

$historyQuery = $pdo->prepare(
    'SELECT payment_type, amount, status, created_at
     FROM order_payments WHERE order_id = :id ORDER BY id DESC'
);
$historyQuery->execute(['id' => $orderId]);
$paymentHistory = $historyQuery->fetchAll();

render_page_start('Unggah bukti pembayaran');
?>
<section class="content-card order-form">
  <div class="content-heading"><div><div class="eyebrow">PEMBAYARAN PESANAN</div><h1>Unggah bukti transfer.</h1><p><?= h($order['order_code']) ?> · <?= h($order['package_title']) ?></p></div><a class="secondary-link" href="<?= h(app_url('user/dashboard.php')) ?>">Kembali</a></div>
  <?php if ($flash !== ''): ?><div class="alert-success" role="status"><?= h($flash) ?></div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="alert-error" role="alert"><?= h($error) ?></div><?php endif; ?>
  <div class="payment-summary">
    <div><span>Total pesanan</span><strong>Rp<?= h(number_format($quotedAmount, 0, ',', '.')) ?></strong></div>
    <div><span>Sudah dibayar</span><strong>Rp<?= h(number_format($paidAmount, 0, ',', '.')) ?></strong></div>
    <div><span>Sisa pembayaran</span><strong>Rp<?= h(number_format($remainingAmount, 0, ',', '.')) ?></strong></div>
  </div>
  <div class="bank-card"><span>INFORMASI REKENING</span><p><?= nl2br(h($bankInfo)) ?></p></div>
  <?php if ($isPending): ?>
    <div class="alert-success" role="status">Bukti pembayaran sedang menunggu verifikasi. Tunggu hasil pemeriksaan sebelum mengirim pembayaran berikutnya.</div>
  <?php elseif ($isPaid): ?>
    <div class="alert-success" role="status">Pembayaran pesanan ini sudah lunas dan terverifikasi.</div>
  <?php elseif ($eligible !== []): ?>
    <form method="post" enctype="multipart/form-data" class="form-stack">
      <?= csrf_field() ?>
      <input type="hidden" name="order_id" value="<?= (int) $orderId ?>">
      <label class="form-field">Jenis pembayaran
        <select name="payment_type" id="payment-type" required>
          <?php foreach ($eligible as $type => $expectedAmount): ?>
            <?php $label = match ($type) { 'dp' => 'DP 50%', 'settlement' => 'Pelunasan sisa', default => 'Lunas penuh' }; ?>
            <option value="<?= h($type) ?>" data-amount="<?= h(number_format($expectedAmount, 2, '.', '')) ?>"><?= h($label) ?> — Rp<?= h(number_format($expectedAmount, 0, ',', '.')) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="form-field">Nominal transfer (Rp)
        <input type="number" name="amount" id="payment-amount" min="1" step="0.01" value="<?= h(number_format((float) reset($eligible), 2, '.', '')) ?>" required>
      </label>
      <label class="form-field">Bukti transfer
        <input type="file" name="proof_file" accept=".jpg,.jpeg,.png,.pdf" required>
        <span class="file-help">JPG, PNG, atau PDF. Maksimal 10 MB.</span>
      </label>
      <button class="primary-button" type="submit">Kirim bukti untuk diverifikasi</button>
    </form>
    <script>
      document.getElementById('payment-type')?.addEventListener('change', (event) => {
        const option = event.currentTarget.selectedOptions[0];
        document.getElementById('payment-amount').value = option.dataset.amount;
      });
    </script>
  <?php else: ?>
    <div class="alert-error" role="status">Belum ada sisa pembayaran yang dapat dibayarkan.</div>
  <?php endif; ?>
  <?php if ($paymentHistory !== []): ?>
    <h2 class="history-heading">Riwayat bukti pembayaran</h2>
    <?php foreach ($paymentHistory as $payment): ?>
      <div class="history-row"><span><?= h(match ($payment['payment_type']) { 'dp' => 'DP 50%', 'settlement' => 'Pelunasan', default => 'Pembayaran penuh' }) ?><small><?= h(date('d M Y H:i', strtotime($payment['created_at']))) ?></small></span><strong>Rp<?= h(number_format((float) $payment['amount'], 0, ',', '.')) ?></strong><span class="status-badge"><?= h(match ($payment['status']) { 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak', default => 'Menunggu verifikasi' }) ?></span></div>
    <?php endforeach; ?>
  <?php endif; ?>
</section>
<?php render_page_end(); ?>
