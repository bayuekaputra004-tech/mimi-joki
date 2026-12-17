<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/view.php';

require_role(['super_admin']);
$logs = [];
$error = '';
try {
    $logs = $pdo->query(
        'SELECT l.id, l.user_id, l.action, l.target_type, l.target_id, l.details,
                l.ip_address, l.user_agent, l.created_at, u.full_name, u.role
         FROM audit_logs l
         LEFT JOIN users u ON u.id = l.user_id
         ORDER BY l.id DESC
         LIMIT 150'
    )->fetchAll();
} catch (Throwable $exception) {
    error_log('Mimi Joki audit log list failed: ' . $exception->getMessage());
    $error = 'Log aktivitas belum tersedia. Pastikan tabel audit_logs sudah dibuat dari database.sql.';
}

render_page_start('Audit log');
?>
<section class="content-card">
  <div class="content-heading">
    <div><div class="eyebrow">KEAMANAN &amp; AKUNTABILITAS</div><h1>Audit log aktivitas</h1><p>Menampilkan hingga 150 aktivitas terbaru yang tercatat.</p></div>
    <a class="secondary-link" href="<?= h(app_url('superadmin/dashboard.php')) ?>">Panel Super Admin</a>
  </div>
  <?php if ($error !== ''): ?><div class="alert-error" role="alert"><?= h($error) ?></div><?php endif; ?>
  <?php if ($logs === [] && $error === ''): ?><div class="empty-state">Belum ada aktivitas tercatat.</div><?php else: ?>
    <div class="table-wrap">
      <table class="order-table">
        <thead><tr><th>Waktu</th><th>Aktor</th><th>Aksi</th><th>Target</th><th>Detail</th><th>Alamat IP</th><th>Browser / perangkat</th></tr></thead>
        <tbody><?php foreach ($logs as $log):
            $details = null;
            if (is_string($log['details']) && $log['details'] !== '') {
                $decoded = json_decode($log['details'], true);
                $details = json_last_error() === JSON_ERROR_NONE
                    ? json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
                    : $log['details'];
            }
        ?>
          <tr>
            <td><?= h(date('d M Y H:i:s', strtotime($log['created_at']))) ?></td>
            <td><?= h($log['full_name'] ?? 'Akun dihapus') ?><br><span class="locked-text"><?= h($log['role'] ?? '—') ?><?= $log['user_id'] !== null ? ' · #' . (int) $log['user_id'] : '' ?></span></td>
            <td><strong><?= h($log['action']) ?></strong></td>
            <td><?= h($log['target_type']) ?><?= $log['target_id'] !== null ? ' · #' . (int) $log['target_id'] : '' ?></td>
            <td><code class="audit-details"><?= h($details ?? '—') ?></code></td>
            <td><?= h($log['ip_address']) ?></td>
            <td><span class="audit-user-agent"><?= h($log['user_agent']) ?></span></td>
          </tr>
        <?php endforeach; ?></tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php render_page_end(); ?>
