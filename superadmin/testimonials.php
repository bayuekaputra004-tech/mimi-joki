<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/audit.php';
require_once __DIR__ . '/../includes/view.php';

require_role(['super_admin']);
$user = current_user();
$flash = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = input_string($_POST, 'action');
    $testimonialId = filter_var(input_string($_POST, 'testimonial_id'), FILTER_VALIDATE_INT);
    try {
        if (!is_int($testimonialId) || $testimonialId <= 0) {
            throw new RuntimeException('Testimoni tidak valid.');
        }
        $lookup = $pdo->prepare('SELECT id, is_published FROM testimonials WHERE id = :id LIMIT 1');
        $lookup->execute(['id' => $testimonialId]);
        $existing = $lookup->fetch();
        if (!$existing) {
            throw new RuntimeException('Testimoni tidak ditemukan.');
        }

        if ($action === 'toggle_publish') {
            $newStatus = (int) $existing['is_published'] === 1 ? 0 : 1;
            $update = $pdo->prepare('UPDATE testimonials SET is_published = :published WHERE id = :id');
            $update->execute(['published' => $newStatus, 'id' => $testimonialId]);
            log_activity($pdo, (int) $user['id'], 'toggle_testimonial', 'testimonials', $testimonialId, [
                'is_published' => $newStatus,
            ]);
            $flash = $newStatus === 1 ? 'Testimoni disetujui dan akan tampil di website.' : 'Testimoni disembunyikan.';
        } elseif ($action === 'delete') {
            $delete = $pdo->prepare('DELETE FROM testimonials WHERE id = :id');
            $delete->execute(['id' => $testimonialId]);
            log_activity($pdo, (int) $user['id'], 'delete_testimonial', 'testimonials', $testimonialId);
            $flash = 'Testimoni berhasil dihapus.';
        } else {
            throw new RuntimeException('Aksi moderasi tidak dikenali.');
        }
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        error_log('Mimi Joki testimonial moderation failed: ' . $exception->getMessage());
        $error = 'Perubahan moderasi belum dapat disimpan. Silakan coba kembali.';
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && input_string($_GET, 'saved') === '1') {
    $flash = 'Perubahan moderasi testimoni berhasil disimpan.';
}
if ($flash !== '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Location: ' . app_url('superadmin/testimonials.php?saved=1'), true, 303);
    exit;
}

$testimonials = $pdo->query(
    'SELECT t.id, t.rating, t.comment, t.is_published, t.created_at,
            u.full_name AS customer_name, o.order_code, p.title AS package_title
     FROM testimonials t
     JOIN users u ON u.id = t.user_id
     JOIN orders o ON o.id = t.order_id
     JOIN service_packages p ON p.id = o.package_id
     ORDER BY t.created_at DESC, t.id DESC'
)->fetchAll();

render_page_start('Moderasi testimoni');
?>
<section class="content-card">
  <div class="content-heading">
    <div><div class="eyebrow">MODERASI KONTEN PUBLIK</div><h1>Testimoni pelanggan</h1><p>Testimoni baru tidak tampil sampai disetujui Super Admin.</p></div>
    <a class="secondary-link" href="<?= h(app_url('superadmin/dashboard.php')) ?>">Panel Super Admin</a>
  </div>
  <?php if ($flash !== ''): ?><div class="alert-success" role="status"><?= h($flash) ?></div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="alert-error" role="alert"><?= h($error) ?></div><?php endif; ?>
  <?php if ($testimonials === []): ?>
    <div class="empty-state">Belum ada testimoni yang dikirim.</div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="order-table">
        <thead><tr><th>Pelanggan &amp; pesanan</th><th>Rating</th><th>Ulasan</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody><?php foreach ($testimonials as $testimonial): ?>
          <tr>
            <td><strong><?= h($testimonial['customer_name']) ?></strong><br><?= h($testimonial['order_code']) ?><br><span class="locked-text"><?= h($testimonial['package_title']) ?> · <?= h(date('d M Y', strtotime($testimonial['created_at']))) ?></span></td>
            <td><span class="testimonial-stars"><?= str_repeat('★', (int) $testimonial['rating']) . str_repeat('☆', 5 - (int) $testimonial['rating']) ?></span></td>
            <td><?= nl2br(h($testimonial['comment'])) ?></td>
            <td><span class="status-badge <?= (int) $testimonial['is_published'] === 1 ? 'status-success' : 'status-pending' ?>"><?= (int) $testimonial['is_published'] === 1 ? 'Tampil' : 'Menunggu' ?></span></td>
            <td>
              <form method="post" class="inline-action">
                <?= csrf_field() ?><input type="hidden" name="testimonial_id" value="<?= (int) $testimonial['id'] ?>">
                <input type="hidden" name="action" value="toggle_publish">
                <button class="small-action" type="submit"><?= (int) $testimonial['is_published'] === 1 ? 'Sembunyikan' : 'Setujui' ?></button>
              </form>
              <form method="post" class="inline-action" onsubmit="return confirm('Hapus testimoni ini secara permanen?')">
                <?= csrf_field() ?><input type="hidden" name="testimonial_id" value="<?= (int) $testimonial['id'] ?>">
                <input type="hidden" name="action" value="delete">
                <button class="small-action danger-action" type="submit">Hapus</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?></tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php render_page_end(); ?>
