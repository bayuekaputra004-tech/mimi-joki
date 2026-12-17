<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/upload.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/view.php';

require_role(['user']);
$user = current_user();
$statement = $pdo->prepare(
    "SELECT o.*, p.title AS package_title, t.id AS testimonial_id,
      (SELECT id FROM order_files WHERE order_id = o.id AND file_role = 'draft' ORDER BY id DESC LIMIT 1) AS draft_file_id,
      (SELECT id FROM order_files WHERE order_id = o.id AND file_role = 'final' ORDER BY id DESC LIMIT 1) AS final_file_id
     FROM orders o
     JOIN service_packages p ON p.id = o.package_id
     LEFT JOIN testimonials t ON t.order_id = o.id
     WHERE o.user_id = :user_id
     ORDER BY o.created_at DESC"
);
$statement->execute(['user_id' => $user['id']]);
$orders = $statement->fetchAll();

$paymentLabels = [
    'unpaid' => ['Belum dibayar', ''],
    'pending_verification' => ['Menunggu verifikasi', 'status-pending'],
    'dp_verified' => ['DP terverifikasi', 'status-success'],
    'paid' => ['Lunas', 'status-success'],
    'rejected' => ['Pembayaran ditolak', 'status-danger'],
];
$workLabels = [
    'new' => 'Pesanan baru',
    'assigned' => 'Ditugaskan',
    'in_progress' => 'Sedang dikerjakan',
    'review' => 'Menunggu review',
    'revision' => 'Dalam revisi',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan',
];

render_page_start('Pesanan saya');
?>
<section class="content-card">
  <div class="content-heading">
    <div>
      <div class="eyebrow">AREA PELANGGAN</div>
      <h1>Pesanan saya</h1>
      <p>Halo, <?= h($user['full_name']) ?>. Pantau status dan berkas pesananmu di sini.</p>
    </div>
    <a class="primary-button" href="<?= h(app_url('user/order_create.php')) ?>">Buat pesanan baru</a>
  </div>
  <?php if ($orders === []): ?>
    <div class="empty-state">
      <strong>Belum ada pesanan.</strong>
      <p>Pilih layanan yang sesuai untuk memulai.</p>
      <a class="secondary-link" href="<?= h(app_url('#layanan')) ?>">Jelajahi layanan</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="order-table">
        <thead><tr><th>Kode</th><th>Paket</th><th>Topik</th><th>Deadline</th><th>Pembayaran</th><th>Status kerja</th><th>Berkas</th></tr></thead>
        <tbody>
          <?php foreach ($orders as $order):
              [$paymentLabel, $paymentClass] = match ($order['quote_status']) {
                  'pending' => ['Menunggu penawaran', 'status-pending'],
                  'awaiting_customer' => ['Tinjau penawaran', 'status-pending'],
                  default => $paymentLabels[$order['payment_status']] ?? ['Status tidak diketahui', ''],
              };
              $workLabel = $workLabels[$order['work_status']] ?? 'Status tidak diketahui';
              $isPaid = $order['payment_status'] === 'paid' && (float) $order['remaining_amount'] <= 0;
          ?>
            <tr>
              <td><strong><?= h($order['order_code']) ?></strong></td>
              <td><?= h($order['package_title']) ?></td>
              <td><?= h($order['topic_title']) ?></td>
              <td><?= h(date('d M Y', strtotime($order['deadline_at']))) ?></td>
              <td><span class="status-badge <?= h($paymentClass) ?>"><?= h($paymentLabel) ?></span></td>
              <td><span class="status-badge"><?= h($workLabel) ?></span></td>
              <td>
                <a class="download-link" href="<?= h(app_url('order_chat.php?order_id=' . (int) $order['id'])) ?>">Diskusi dengan Admin &amp; Super Admin</a><br>
                <a class="download-link" href="<?= h(app_url('user/wa_consult.php?order_id=' . (int) $order['id'])) ?>">Konsultasi WhatsApp</a><br>
                <a class="download-link" href="<?= h(app_url('user/revision_request.php?order_id=' . (int) $order['id'])) ?>">Ajukan revisi</a><br>
                <?php if ($order['work_status'] === 'completed'): ?>
                  <a class="download-link" href="<?= h(app_url('user/testimonial.php?order_id=' . (int) $order['id'])) ?>"><?= $order['testimonial_id'] === null ? 'Tulis testimoni' : 'Lihat testimoni' ?></a><br>
                <?php endif; ?>
                <?php if (!empty($order['draft_file_id'])): ?>
                  <a class="download-link" href="<?= h(app_url('download.php?file_id=' . (int) $order['draft_file_id'])) ?>">Unduh draft</a><br>
                <?php endif; ?>
                <?php if (!empty($order['final_file_id']) && $isPaid): ?>
                  <a class="download-link" href="<?= h(app_url('download.php?file_id=' . (int) $order['final_file_id'])) ?>">Unduh final</a>
                <?php elseif (!empty($order['final_file_id'])): ?>
                  <span class="locked-text">Final terkunci</span>
                <?php endif; ?>
                <?php if ($order['quote_status'] === 'pending'): ?>
                  <span class="locked-text">Admin sedang menyiapkan harga final.</span>
                <?php elseif ($order['quote_status'] === 'awaiting_customer'): ?>
                  <br><a class="download-link" href="<?= h(app_url('user/payment_upload.php?order_id=' . (int) $order['id'])) ?>">Tinjau penawaran</a>
                <?php elseif ($order['work_status'] !== 'cancelled'
                    && ($order['payment_status'] !== 'paid' || (float) $order['remaining_amount'] > 0)): ?>
                  <br><a class="download-link" href="<?= h(app_url('user/payment_upload.php?order_id=' . (int) $order['id'])) ?>">Pembayaran</a>
                <?php endif; ?>
                <?php if (empty($order['draft_file_id']) && empty($order['final_file_id'])): ?>
                  <span class="locked-text">Belum ada berkas</span>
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
