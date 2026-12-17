<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/view.php';

require_role(['admin', 'super_admin']);
$user = current_user();
$isSuperAdmin = $user['role'] === 'super_admin';
$orderId = filter_var($_POST['order_id'] ?? $_GET['order_id'] ?? 0, FILTER_VALIDATE_INT);
$orderId = is_int($orderId) && $orderId > 0 ? $orderId : 0;
$orderQuery = $pdo->prepare(
    'SELECT id, order_code, topic_title, assigned_admin_id
     FROM orders WHERE id = :id LIMIT 1'
);
$orderQuery->execute(['id' => $orderId]);
$order = $orderQuery->fetch();
if (!$order || (!$isSuperAdmin && (int) $order['assigned_admin_id'] !== (int) $user['id'])) {
    http_response_code(404);
    exit('Pesanan tidak ditemukan atau tidak ditugaskan kepada Anda.');
}

$error = '';
$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $revisionId = filter_var(input_string($_POST, 'revision_id'), FILTER_VALIDATE_INT);
    if (!is_int($revisionId) || $revisionId <= 0) {
        $error = 'Permintaan revisi tidak valid.';
    } else {
        $resolve = $pdo->prepare(
            "UPDATE order_revisions SET status = 'resolved'
             WHERE id = :revision_id AND order_id = :order_id AND status = 'open'"
        );
        $resolve->execute(['revision_id' => $revisionId, 'order_id' => $orderId]);
        $flash = $resolve->rowCount() > 0
            ? 'Permintaan revisi ditandai selesai.'
            : 'Permintaan revisi sudah selesai atau tidak ditemukan.';
    }
}

$revisionsQuery = $pdo->prepare(
    'SELECT id, revision_notes, status, created_at
     FROM order_revisions WHERE order_id = :id ORDER BY created_at DESC, id DESC'
);
$revisionsQuery->execute(['id' => $orderId]);
$revisions = $revisionsQuery->fetchAll();
$filesQuery = $pdo->prepare(
    "SELECT id, original_name, created_at
     FROM order_files WHERE order_id = :id AND file_role = 'revision_note_file'
     ORDER BY created_at DESC, id DESC"
);
$filesQuery->execute(['id' => $orderId]);
$revisionFiles = $filesQuery->fetchAll();

render_page_start('Riwayat revisi');
?>
<section class="content-card">
  <div class="content-heading"><div><div class="eyebrow">RIWAYAT REVISI TIM</div><h1><?= h($order['order_code']) ?></h1><p><?= h($order['topic_title']) ?></p></div><a class="secondary-link" href="<?= h(app_url('admin/dashboard.php')) ?>">Kembali ke tugas</a></div>
  <?php if ($flash !== ''): ?><div class="alert-success" role="status"><?= h($flash) ?></div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="alert-error" role="alert"><?= h($error) ?></div><?php endif; ?>
  <?php if ($revisions === []): ?>
    <div class="empty-state">Belum ada permintaan revisi.</div>
  <?php else: foreach ($revisions as $revision): ?>
    <article class="revision-history">
      <div><strong><?= h(date('d M Y H:i', strtotime($revision['created_at']))) ?></strong>
        <span class="status-badge <?= $revision['status'] === 'resolved' ? 'status-success' : 'status-pending' ?>"><?= $revision['status'] === 'resolved' ? 'Selesai' : 'Diproses' ?></span>
      </div>
      <p><?= nl2br(h($revision['revision_notes'])) ?></p>
      <?php if ($revision['status'] === 'open'): ?>
        <form method="post" class="inline-action">
          <?= csrf_field() ?>
          <input type="hidden" name="order_id" value="<?= (int) $orderId ?>">
          <input type="hidden" name="revision_id" value="<?= (int) $revision['id'] ?>">
          <button class="small-action" type="submit">Tandai selesai</button>
        </form>
      <?php endif; ?>
    </article>
  <?php endforeach; endif; ?>
  <?php if ($revisionFiles !== []): ?>
    <h2 class="history-heading">Lampiran arahan revisi</h2>
    <?php foreach ($revisionFiles as $file): ?>
      <p><a class="download-link" href="<?= h(app_url('download.php?file_id=' . (int) $file['id'])) ?>"><?= h($file['original_name']) ?></a></p>
    <?php endforeach; ?>
  <?php endif; ?>
</section>
<?php render_page_end(); ?>
