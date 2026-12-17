<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/audit.php';

require_role(['user']);
csrf_verify();

$user = current_user();
$orderId = filter_var(input_string($_POST, 'order_id'), FILTER_VALIDATE_INT);
$orderId = is_int($orderId) && $orderId > 0 ? $orderId : 0;
$redirectUrl = app_url('user/payment_upload.php?order_id=' . $orderId);

try {
    if ($orderId <= 0) {
        throw new RuntimeException('Pesanan tidak valid.');
    }

    $pdo->beginTransaction();
    $orderQuery = $pdo->prepare(
        'SELECT quote_status, quote_amount, quote_min, quote_max, admin_fee_percent,
                payment_status, paid_amount, work_status
         FROM orders
         WHERE id = :order_id AND user_id = :user_id
         FOR UPDATE'
    );
    $orderQuery->execute(['order_id' => $orderId, 'user_id' => $user['id']]);
    $order = $orderQuery->fetch();
    if (!$order
        || $order['quote_status'] !== 'awaiting_customer'
        || $order['payment_status'] !== 'unpaid'
        || (float) $order['paid_amount'] > 0
        || $order['work_status'] === 'cancelled') {
        throw new RuntimeException('Penawaran tidak dapat disetujui. Muat ulang halaman untuk melihat status terbaru.');
    }

    $quoteAmount = (float) $order['quote_amount'];
    $minimum = (float) $order['quote_min'];
    $maximum = $order['quote_max'] === null ? null : (float) $order['quote_max'];
    if ($quoteAmount < $minimum || ($maximum !== null && $quoteAmount > $maximum)) {
        throw new RuntimeException('Nominal penawaran tidak valid. Hubungi Admin untuk bantuan.');
    }

    $update = $pdo->prepare(
        "UPDATE orders
         SET quote_status = 'accepted',
             quoted_price = :quoted_price,
             remaining_amount = :remaining_amount,
             admin_fee_amount = :admin_fee_amount
         WHERE id = :order_id"
    );
    $update->execute([
        'quoted_price' => $quoteAmount,
        'remaining_amount' => $quoteAmount,
        'admin_fee_amount' => round($quoteAmount * ((float) $order['admin_fee_percent'] / 100), 2),
        'order_id' => $orderId,
    ]);
    $pdo->commit();
    log_activity($pdo, (int) $user['id'], 'accept_order_quote', 'orders', $orderId, [
        'quote_amount' => $quoteAmount,
    ]);
    header('Location: ' . $redirectUrl . '&quote=accepted', true, 303);
    exit;
} catch (RuntimeException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['quote_accept_error'] = $exception->getMessage();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Mimi Joki quote acceptance failed: ' . $exception->getMessage());
    $_SESSION['quote_accept_error'] = 'Penawaran belum dapat disetujui. Silakan coba kembali.';
}

header('Location: ' . $redirectUrl, true, 303);
exit;
