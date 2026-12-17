<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/upload.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/audit.php';
require_once __DIR__ . '/../includes/input.php';
require_once __DIR__ . '/../includes/view.php';

require_role(['user']);
$user = current_user();
$orderId = filter_var(
    $_POST['order_id'] ?? $_GET['order_id'] ?? 0,
    FILTER_VALIDATE_INT
);
$orderId = is_int($orderId) && $orderId > 0 ? $orderId : 0;
$orderQuery = $pdo->prepare(
    'SELECT o.*, p.title AS package_title, p.max_revisions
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

$error = '';
$flash = '';
$outputQuery = $pdo->prepare(
    "SELECT EXISTS(
        SELECT 1 FROM order_files
        WHERE order_id = :order_id AND file_role IN ('draft', 'final')
     )"
);
$openRevisionQuery = $pdo->prepare(
    "SELECT EXISTS(
        SELECT 1 FROM order_revisions
        WHERE order_id = :order_id AND status = 'open'
     )"
);
$outputQuery->execute(['order_id' => $orderId]);
$hasDeliveredFile = (bool) $outputQuery->fetchColumn();
$openRevisionQuery->execute(['order_id' => $orderId]);
$hasOpenRevision = (bool) $openRevisionQuery->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $notes = trim(input_string($_POST, 'revision_notes'));
    if ($notes === '' || text_character_length($notes) > 20000 || strlen($notes) > 60000) {
        $error = 'Catatan revisi wajib diisi dan maksimal 20.000 karakter.';
    } elseif ($order['work_status'] === 'cancelled') {
        $error = 'Revisi tidak tersedia untuk pesanan yang dibatalkan.';
    } elseif (!in_array($order['work_status'], ['review', 'revision', 'completed'], true) || !$hasDeliveredFile) {
        $error = 'Revisi dapat diajukan setelah tim mengirim draft atau hasil untuk ditinjau.';
    } elseif ($hasOpenRevision) {
        $error = 'Permintaan revisi sebelumnya masih diproses. Tunggu hingga ditandai selesai.';
    } else {
        $storedPath = null;
        try {
            $pdo->beginTransaction();
            $lockedOrderQuery = $pdo->prepare(
                'SELECT o.id, o.work_status, o.revision_used, p.max_revisions
                 FROM orders o
                 JOIN service_packages p ON p.id = o.package_id
                 WHERE o.id = :order_id AND o.user_id = :user_id
                 FOR UPDATE'
            );
            $lockedOrderQuery->execute(['order_id' => $orderId, 'user_id' => $user['id']]);
            $lockedOrder = $lockedOrderQuery->fetch();
            if (!$lockedOrder) {
                throw new RuntimeException('Pesanan tidak ditemukan.');
            }
            if ($lockedOrder['work_status'] === 'cancelled') {
                throw new RuntimeException('Revisi tidak tersedia untuk pesanan yang dibatalkan.');
            }
            if (!in_array($lockedOrder['work_status'], ['review', 'revision', 'completed'], true)) {
                throw new RuntimeException('Revisi dapat diajukan setelah tim mengirim draft atau hasil untuk ditinjau.');
            }
            if ((int) $lockedOrder['revision_used'] >= (int) $lockedOrder['max_revisions']) {
                throw new RuntimeException('Kuota revisi untuk pesanan ini sudah habis.');
            }
            $deliveredFileQuery = $pdo->prepare(
                "SELECT EXISTS(
                    SELECT 1 FROM order_files
                    WHERE order_id = :order_id AND file_role IN ('draft', 'final')
                 )"
            );
            $deliveredFileQuery->execute(['order_id' => $orderId]);
            if (!(bool) $deliveredFileQuery->fetchColumn()) {
                throw new RuntimeException('Revisi dapat diajukan setelah tim mengirim draft atau hasil untuk ditinjau.');
            }
            $pendingRevisionQuery = $pdo->prepare(
                "SELECT EXISTS(
                    SELECT 1 FROM order_revisions
                    WHERE order_id = :order_id AND status = 'open'
                 )"
            );
            $pendingRevisionQuery->execute(['order_id' => $orderId]);
            if ((bool) $pendingRevisionQuery->fetchColumn()) {
                throw new RuntimeException('Permintaan revisi sebelumnya masih diproses. Tunggu hingga ditandai selesai.');
            }

            $insertRevision = $pdo->prepare(
                "INSERT INTO order_revisions (order_id, requested_by, revision_notes, status)
                 VALUES (:order_id, :user_id, :notes, 'open')"
            );
            $insertRevision->execute([
                'order_id' => $orderId,
                'user_id' => $user['id'],
                'notes' => $notes,
            ]);
            if (isset($_FILES['revision_file'])
                && ($_FILES['revision_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $uploaded = handle_secure_upload($_FILES['revision_file'], 'revisions');
                $storedPath = $uploaded['path'];
                $insertFile = $pdo->prepare(
                    "INSERT INTO order_files (order_id, uploaded_by, file_role, file_path, original_name, notes)
                     VALUES (:order_id, :user_id, 'revision_note_file', :path, :original_name, :notes)"
                );
                $insertFile->execute([
                    'order_id' => $orderId,
                    'user_id' => $user['id'],
                    'path' => $uploaded['path'],
                    'original_name' => $uploaded['original_name'],
                    'notes' => $notes,
                ]);
            }
            $updateOrder = $pdo->prepare(
                "UPDATE orders SET revision_used = revision_used + 1, work_status = 'revision' WHERE id = :id"
            );
            $updateOrder->execute(['id' => $orderId]);
            $pdo->commit();
            log_activity($pdo, (int) $user['id'], 'request_revision', 'orders', $orderId);
            $flash = 'Permintaan revisi berhasil dikirim ke tim.';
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
            error_log('Mimi Joki revision request failed: ' . $exception->getMessage());
            $error = 'Permintaan revisi belum dapat disimpan. Silakan coba kembali.';
        }
    }
}

$orderQuery->execute(['order_id' => $orderId, 'user_id' => $user['id']]);
$order = $orderQuery->fetch();
$remainingQuota = max(0, (int) $order['max_revisions'] - (int) $order['revision_used']);
$outputQuery->execute(['order_id' => $orderId]);
$hasDeliveredFile = (bool) $outputQuery->fetchColumn();
$openRevisionQuery->execute(['order_id' => $orderId]);
$hasOpenRevision = (bool) $openRevisionQuery->fetchColumn();
$historyQuery = $pdo->prepare(
    'SELECT revision_notes, status, created_at FROM order_revisions WHERE order_id = :id ORDER BY created_at DESC'
);
$historyQuery->execute(['id' => $orderId]);
$revisions = $historyQuery->fetchAll();

render_page_start('Ajukan revisi');
?>
<section class="content-card order-form">
  <div class="content-heading"><div><div class="eyebrow">REVISI PESANAN</div><h1>Ajukan revisi.</h1><p><?= h($order['order_code']) ?> · <?= h($order['package_title']) ?></p></div><a class="secondary-link" href="<?= h(app_url('user/dashboard.php')) ?>">Kembali</a></div>
  <div class="quota-card"><span>Sisa kuota revisi</span><strong><?= $remainingQuota ?> dari <?= (int) $order['max_revisions'] ?>x</strong></div>
  <?php if ($flash !== ''): ?><div class="alert-success" role="status"><?= h($flash) ?></div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="alert-error" role="alert"><?= h($error) ?></div><?php endif; ?>
  <?php if ($remainingQuota > 0 && $order['work_status'] !== 'cancelled' && $hasDeliveredFile
      && in_array($order['work_status'], ['review', 'revision', 'completed'], true) && !$hasOpenRevision): ?>
    <form method="post" enctype="multipart/form-data" class="form-stack">
      <?= csrf_field() ?>
      <input type="hidden" name="order_id" value="<?= (int) $orderId ?>">
      <label class="form-field">Bagian yang perlu direvisi
        <textarea name="revision_notes" maxlength="20000" placeholder="Sebutkan bab/halaman dan perubahan yang diperlukan..." required></textarea>
      </label>
      <label class="form-field">Lampiran arahan revisi (opsional)
        <input type="file" name="revision_file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip">
        <span class="file-help">PDF, Word, JPG, PNG, atau ZIP. Maksimal 10 MB.</span>
      </label>
      <button class="primary-button" type="submit">Kirim permintaan revisi</button>
    </form>
  <?php elseif ($order['work_status'] === 'cancelled'): ?>
    <div class="alert-error" role="status">Pesanan dibatalkan; revisi tidak tersedia.</div>
  <?php elseif ($remainingQuota <= 0): ?>
    <div class="alert-error" role="status">Kuota revisi paket ini sudah habis.</div>
  <?php elseif ($hasOpenRevision): ?>
    <div class="alert-success" role="status">Permintaan revisi sedang diproses. Kamu dapat mengirim permintaan berikutnya setelah tim menyelesaikannya.</div>
  <?php elseif (!$hasDeliveredFile || !in_array($order['work_status'], ['review', 'revision', 'completed'], true)): ?>
    <div class="alert-error" role="status">Revisi tersedia setelah tim mengirim draft atau hasil untuk ditinjau.</div>
  <?php endif; ?>
  <h2 class="history-heading">Riwayat revisi</h2>
  <?php if ($revisions === []): ?><div class="empty-state">Belum ada permintaan revisi.</div>
  <?php else: foreach ($revisions as $revision): ?>
    <article class="revision-history">
      <div><strong><?= h(date('d M Y H:i', strtotime($revision['created_at']))) ?></strong><span class="status-badge <?= $revision['status'] === 'resolved' ? 'status-success' : 'status-pending' ?>"><?= $revision['status'] === 'resolved' ? 'Selesai' : 'Diproses' ?></span></div>
      <p><?= nl2br(h($revision['revision_notes'])) ?></p>
    </article>
  <?php endforeach; endif; ?>
</section>
<?php render_page_end(); ?>
