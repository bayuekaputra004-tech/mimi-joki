<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/audit.php';
require_once __DIR__ . '/includes/input.php';
require_once __DIR__ . '/includes/view.php';

require_login();
$user = current_user();
$orderId = filter_var(
    $_POST['order_id'] ?? $_GET['order_id'] ?? 0,
    FILTER_VALIDATE_INT
);
$orderId = is_int($orderId) && $orderId > 0 ? $orderId : 0;
$orderQuery = $pdo->prepare(
    'SELECT o.id, o.order_code, o.user_id, o.assigned_admin_id, o.topic_title,
            o.work_status, p.title AS package_title
     FROM orders o
     JOIN service_packages p ON p.id = o.package_id
     WHERE o.id = :id LIMIT 1'
);
$orderQuery->execute(['id' => $orderId]);
$order = $orderQuery->fetch();
if (!$order) {
    http_response_code(404);
    exit('Pesanan tidak ditemukan.');
}

$role = (string) $user['role'];
$isSuperAdmin = $role === 'super_admin';
$isAssignedAdmin = $role === 'admin'
    && (int) $order['assigned_admin_id'] === (int) $user['id'];
$isOwner = $role === 'user' && (int) $order['user_id'] === (int) $user['id'];
if (!$isSuperAdmin && !$isAssignedAdmin && !$isOwner) {
    http_response_code(403);
    exit('Anda tidak memiliki akses ke ruang diskusi pesanan ini.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $message = trim(input_string($_POST, 'message'));
    if ($message === '' || text_character_length($message) > 5000) {
        $error = 'Pesan wajib diisi dan maksimal 5.000 karakter.';
    } else {
        $internal = !$isOwner && input_string($_POST, 'is_internal') === '1' ? 1 : 0;
        $insert = $pdo->prepare(
            'INSERT INTO order_messages (order_id, sender_id, message, is_internal)
             VALUES (:order_id, :sender_id, :message, :is_internal)'
        );
        $insert->execute([
            'order_id' => $orderId,
            'sender_id' => $user['id'],
            'message' => $message,
            'is_internal' => $internal,
        ]);
        log_activity($pdo, (int) $user['id'], 'send_order_message', 'orders', $orderId, [
            'is_internal' => (bool) $internal,
        ]);
        header('Location: ' . app_url('order_chat.php?order_id=' . $orderId), true, 303);
        exit;
    }
}

$messageSql = 'SELECT m.id, m.sender_id, m.message, m.is_internal, m.created_at,
                      u.full_name, u.role
               FROM order_messages m
               JOIN users u ON u.id = m.sender_id
               WHERE m.order_id = :order_id';
if ($isOwner) {
    $messageSql .= ' AND m.is_internal = 0';
}
$messageSql .= ' ORDER BY m.created_at ASC, m.id ASC';
$messageQuery = $pdo->prepare($messageSql);
$messageQuery->execute(['order_id' => $orderId]);
$messages = $messageQuery->fetchAll();
$roleLabels = [
    'user' => 'Pelanggan',
    'admin' => 'Admin',
    'super_admin' => 'Super Admin',
];
$backPath = $isOwner ? 'user/dashboard.php'
    : ($isSuperAdmin ? 'superadmin/dashboard.php' : 'admin/dashboard.php');

render_page_start('Diskusi pesanan');
?>
<section class="content-card chat-card">
  <div class="content-heading"><div><div class="eyebrow">DISKUSI PESANAN</div><h1><?= h($order['order_code']) ?></h1><p><?= h($order['package_title']) ?> · <?= h($order['topic_title']) ?></p></div><a class="secondary-link" href="<?= h(app_url($backPath)) ?>">Kembali</a></div>
  <?php if ($error !== ''): ?><div class="alert-error" role="alert"><?= h($error) ?></div><?php endif; ?>
  <div class="chat-audience-note" role="note">
    <?php if ($isOwner): ?>
      Pesan di sini dapat dibaca Admin yang menangani pesanan dan Super Admin. Catatan internal tim tidak ditampilkan kepada pelanggan.
    <?php else: ?>
      Pesan biasa dapat dibaca pelanggan, Admin, dan Super Admin. Untuk koordinasi khusus tim, tandai pesan sebagai internal sebelum mengirim.
    <?php endif; ?>
  </div>
  <div class="chat-box" aria-live="polite">
    <?php if ($messages === []): ?><div class="empty-state">Belum ada pesan. Mulai diskusi di bawah ini.</div>
    <?php else: foreach ($messages as $message):
        $isMine = (int) $message['sender_id'] === (int) $user['id'];
        $internal = (int) $message['is_internal'] === 1;
    ?>
      <article class="chat-message <?= $isMine ? 'chat-mine' : '' ?> <?= $internal ? 'chat-internal' : '' ?>">
        <div class="chat-message-head"><strong><?= h($message['full_name']) ?> · <?= h($roleLabels[$message['role']] ?? 'Anggota') ?><?= $internal ? ' · Catatan internal tim' : '' ?></strong><time><?= h(date('d M Y H:i', strtotime($message['created_at']))) ?></time></div>
        <p><?= nl2br(h($message['message'])) ?></p>
      </article>
    <?php endforeach; endif; ?>
  </div>
  <form method="post" class="chat-form">
    <?= csrf_field() ?>
    <input type="hidden" name="order_id" value="<?= (int) $orderId ?>">
    <label class="form-field">Pesan
      <textarea name="message" maxlength="5000" rows="3" placeholder="Tulis pesan untuk pesanan ini..." required><?= h(input_string($_POST, 'message')) ?></textarea>
    </label>
    <div class="chat-form-bottom">
      <?php if (!$isOwner): ?><label class="internal-toggle"><input type="checkbox" name="is_internal" value="1"> Internal tim saja (Admin dan Super Admin; tidak terlihat pelanggan)</label><?php else: ?><span class="file-help">Pesan Anda akan terlihat oleh Admin yang ditugaskan dan Super Admin.</span><?php endif; ?>
      <button class="primary-button" type="submit">Kirim pesan</button>
    </div>
  </form>
</section>
<?php render_page_end(); ?>
