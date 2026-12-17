<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/audit.php';
require_once __DIR__ . '/../includes/view.php';

require_role(['user']);
$user = current_user();
$orderId = filter_var($_POST['order_id'] ?? $_GET['order_id'] ?? 0, FILTER_VALIDATE_INT);
$orderId = is_int($orderId) && $orderId > 0 ? $orderId : 0;
$orderQuery = $pdo->prepare(
    'SELECT o.id, o.order_code, o.topic_title, o.work_status, p.title AS package_title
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

$testimonialQuery = $pdo->prepare(
    'SELECT id, rating, comment, is_published, created_at
     FROM testimonials WHERE order_id = :order_id AND user_id = :user_id LIMIT 1'
);
$testimonialQuery->execute(['order_id' => $orderId, 'user_id' => $user['id']]);
$testimonial = $testimonialQuery->fetch();
$error = '';
$ratingValue = $_SERVER['REQUEST_METHOD'] === 'POST' ? input_string($_POST, 'rating') : '5';
$commentValue = input_string($_POST, 'comment');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$testimonial) {
    csrf_verify();
    $rating = filter_var($ratingValue, FILTER_VALIDATE_INT);
    $comment = trim($commentValue);
    if ($order['work_status'] !== 'completed') {
        $error = 'Testimoni hanya dapat dikirim setelah pesanan selesai.';
    } elseif (!is_int($rating) || $rating < 1 || $rating > 5) {
        $error = 'Pilih rating antara 1 sampai 5 bintang.';
    } elseif (strlen($comment) < 5 || strlen($comment) > 4000) {
        $error = 'Ulasan wajib diisi dengan panjang 5 sampai 4.000 karakter.';
    } else {
        try {
            $pdo->beginTransaction();
            $lockedOrderQuery = $pdo->prepare(
                'SELECT work_status FROM orders WHERE id = :order_id AND user_id = :user_id FOR UPDATE'
            );
            $lockedOrderQuery->execute(['order_id' => $orderId, 'user_id' => $user['id']]);
            $lockedOrder = $lockedOrderQuery->fetch();
            if (!$lockedOrder || $lockedOrder['work_status'] !== 'completed') {
                throw new RuntimeException('Pesanan harus selesai sebelum mengirim testimoni.');
            }
            $insert = $pdo->prepare(
                'INSERT INTO testimonials (order_id, user_id, rating, comment, is_published)
                 VALUES (:order_id, :user_id, :rating, :comment, 0)'
            );
            $insert->execute([
                'order_id' => $orderId,
                'user_id' => $user['id'],
                'rating' => $rating,
                'comment' => $comment,
            ]);
            $testimonialId = (int) $pdo->lastInsertId();
            log_activity($pdo, (int) $user['id'], 'submit_testimonial', 'testimonials', $testimonialId, [
                'order_id' => $orderId,
                'rating' => $rating,
            ]);
            $pdo->commit();
            header('Location: ' . app_url('user/testimonial.php?order_id=' . $orderId . '&submitted=1'), true, 303);
            exit;
        } catch (RuntimeException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Mimi Joki testimonial submission failed: ' . $exception->getMessage());
            $error = 'Testimoni belum dapat dikirim. Pesanan mungkin sudah memiliki testimoni.';
        }
    }
}

if (!$testimonial) {
    $testimonialQuery->execute(['order_id' => $orderId, 'user_id' => $user['id']]);
    $testimonial = $testimonialQuery->fetch();
}
$submitted = input_string($_GET, 'submitted') === '1';

render_page_start('Testimoni pesanan');
?>
<section class="content-card order-form">
  <div class="content-heading">
    <div><div class="eyebrow">CERITAKAN PENGALAMANMU</div><h1>Testimoni pesanan</h1><p><?= h($order['order_code']) ?> · <?= h($order['package_title']) ?></p></div>
    <a class="secondary-link" href="<?= h(app_url('user/dashboard.php')) ?>">Kembali</a>
  </div>
  <?php if ($submitted): ?><div class="alert-success" role="status">Terima kasih! Testimonimu menunggu moderasi sebelum ditampilkan.</div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="alert-error" role="alert"><?= h($error) ?></div><?php endif; ?>
  <?php if ($testimonial): ?>
    <article class="testimonial-history">
      <div class="testimonial-stars" aria-label="Rating <?= (int) $testimonial['rating'] ?> dari 5"><?= str_repeat('★', (int) $testimonial['rating']) . str_repeat('☆', 5 - (int) $testimonial['rating']) ?></div>
      <p><?= nl2br(h($testimonial['comment'])) ?></p>
      <span class="status-badge <?= (int) $testimonial['is_published'] === 1 ? 'status-success' : 'status-pending' ?>"><?= (int) $testimonial['is_published'] === 1 ? 'Tampil di website' : 'Menunggu moderasi' ?></span>
    </article>
  <?php elseif ($order['work_status'] !== 'completed'): ?>
    <div class="alert-error" role="status">Kamu dapat mengirim testimoni setelah pesanan selesai.</div>
  <?php else: ?>
    <form method="post" class="form-stack">
      <?= csrf_field() ?>
      <input type="hidden" name="order_id" value="<?= (int) $orderId ?>">
      <label class="form-field">Rating
        <select name="rating" required>
          <?php for ($stars = 5; $stars >= 1; $stars--): ?>
            <option value="<?= $stars ?>" <?= $ratingValue === (string) $stars ? 'selected' : '' ?>><?= $stars ?> bintang</option>
          <?php endfor; ?>
        </select>
      </label>
      <label class="form-field">Ulasan
        <textarea name="comment" minlength="5" maxlength="4000" rows="5" required><?= h($commentValue) ?></textarea>
        <span class="file-help">Ulasan akan diperiksa sebelum ditampilkan di halaman publik.</span>
      </label>
      <button class="primary-button" type="submit">Kirim testimoni</button>
    </form>
  <?php endif; ?>
</section>
<?php render_page_end(); ?>
