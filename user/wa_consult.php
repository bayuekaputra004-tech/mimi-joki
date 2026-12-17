<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/wa_consult.php';
require_once __DIR__ . '/../includes/view.php';

$user = current_user();
$waNumber = mj_get_official_wa($pdo);
$orderId = filter_var($_POST['order_id'] ?? $_GET['order_id'] ?? 0, FILTER_VALIDATE_INT);
$orderId = is_int($orderId) && $orderId > 0 ? $orderId : 0;
$requestedPackageId = filter_var($_POST['package_id'] ?? $_GET['package_id'] ?? 0, FILTER_VALIDATE_INT);
$requestedPackageId = is_int($requestedPackageId) && $requestedPackageId > 0 ? $requestedPackageId : 0;
$order = null;
$error = '';

if ($orderId > 0) {
    if ($user === null) {
        http_response_code(403);
        exit('Masuk ke akun pelanggan untuk mengonsultasikan pesanan.');
    }
    $orderSql = 'SELECT o.id, o.order_code, o.topic_title, o.deadline_at, o.customer_notes,
                        o.package_id, o.assigned_admin_id, o.user_id, p.title AS package_title
                 FROM orders o
                 JOIN service_packages p ON p.id = o.package_id
                 WHERE o.id = :order_id';
    $orderParams = ['order_id' => $orderId];
    if ($user['role'] === 'user') {
        $orderSql .= ' AND o.user_id = :user_id';
        $orderParams['user_id'] = $user['id'];
    } elseif ($user['role'] === 'admin') {
        $orderSql .= ' AND o.assigned_admin_id = :admin_id';
        $orderParams['admin_id'] = $user['id'];
    } elseif ($user['role'] !== 'super_admin') {
        http_response_code(403);
        exit('Anda tidak memiliki akses ke pesanan ini.');
    }
    $orderQuery = $pdo->prepare($orderSql . ' LIMIT 1');
    $orderQuery->execute($orderParams);
    $order = $orderQuery->fetch() ?: null;
    if (!$order) {
        http_response_code(404);
        exit('Pesanan tidak ditemukan atau tidak ditugaskan kepada Anda.');
    }
}

$packages = $pdo->query(
    'SELECT p.id, p.title, c.name AS category_name
     FROM service_packages p
     JOIN service_categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND c.is_active = 1
     ORDER BY c.sort_order ASC, p.base_price ASC, p.id ASC'
)->fetchAll();
$packageIds = array_map(static fn(array $package): int => (int) $package['id'], $packages);
$selectedPackageId = (int) ($order['package_id'] ?? $requestedPackageId);
if (!in_array($selectedPackageId, $packageIds, true) && $order === null) {
    $selectedPackageId = 0;
}

$values = [
    'customer_name' => trim(input_string($_POST, 'customer_name') ?: (string) ($user['full_name'] ?? '')),
    'package_id' => $selectedPackageId,
    'topic_title' => trim(input_string($_POST, 'topic_title') ?: (string) ($order['topic_title'] ?? '')),
    'deadline' => trim(input_string($_POST, 'deadline') ?: (!empty($order['deadline_at']) ? date('Y-m-d', strtotime($order['deadline_at'])) : '')),
    'notes' => trim(input_string($_POST, 'notes')),
];
$deadlineDate = $values['deadline'] === ''
    ? null
    : DateTimeImmutable::createFromFormat('!Y-m-d', $values['deadline']);
$generatedWaUrl = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (strlen($values['customer_name']) > 120 || strlen($values['topic_title']) > 200
        || strlen($values['notes']) > 4000) {
        $error = 'Nama, topik, atau catatan terlalu panjang.';
    } elseif ($values['topic_title'] === '' && $values['notes'] === '') {
        $error = 'Isi topik atau catatan konsultasi agar admin memahami kebutuhan Anda.';
    } elseif ($values['deadline'] !== ''
        && ($deadlineDate === false || $deadlineDate->format('Y-m-d') !== $values['deadline'])) {
        $error = 'Format deadline tidak valid.';
    } else {
        $packageTitle = '';
        foreach ($packages as $package) {
            if ((int) $package['id'] === $values['package_id']) {
                $packageTitle = (string) $package['title'];
                break;
            }
        }
        if ($order !== null) {
            $packageTitle = (string) $order['package_title'];
            $savedNotes = trim((string) $order['customer_notes']);
            if ($savedNotes !== '') {
                $values['notes'] = trim($savedNotes . "\n" . $values['notes']);
            }
        }
        $generatedWaUrl = mj_build_wa_consult_url($waNumber, [
            'customer_name' => $values['customer_name'],
            'order_code' => $order['order_code'] ?? '',
            'package_title' => $packageTitle,
            'topic_title' => $values['topic_title'],
            'deadline' => $values['deadline'] !== '' ? date('d M Y', strtotime($values['deadline'])) : '',
            'notes' => $values['notes'],
        ]);
    }
}

$backPath = $user === null
    ? ''
    : match ($user['role']) {
        'super_admin' => 'superadmin/dashboard.php',
        'admin' => 'admin/dashboard.php',
        default => 'user/dashboard.php',
    };
render_page_start('Konsultasi WhatsApp');
?>
<section class="content-card order-form">
  <div class="content-heading">
    <div><div class="eyebrow">KONSULTASI LAYANAN</div><h1>Siapkan pesan WhatsApp.</h1><p>Detailmu disusun otomatis agar konsultasi lebih mudah.</p></div>
    <a class="secondary-link" href="<?= h(app_url($backPath)) ?>">Kembali</a>
  </div>
  <?php if ($error !== ''): ?><div class="alert-error" role="alert"><?= h($error) ?></div><?php endif; ?>
  <?php if ($order !== null): ?><div class="alert-success" role="status">Terkait pesanan <?= h($order['order_code']) ?>.</div><?php endif; ?>
  <form method="post" class="form-stack">
    <?= csrf_field() ?>
    <?php if ($order !== null): ?><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><?php endif; ?>
    <label class="form-field">Nama Anda
      <input name="customer_name" maxlength="120" value="<?= h($values['customer_name']) ?>" autocomplete="name">
    </label>
    <label class="form-field">Paket layanan
      <select name="package_id">
        <option value="0">Konsultasi umum / belum menentukan paket</option>
        <?php foreach ($packages as $package): ?>
          <option value="<?= (int) $package['id'] ?>" <?= $values['package_id'] === (int) $package['id'] ? 'selected' : '' ?>><?= h($package['category_name'] . ' — ' . $package['title']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="form-field">Topik atau judul
      <input name="topic_title" maxlength="200" value="<?= h($values['topic_title']) ?>" placeholder="Contoh: konsultasi analisis data">
    </label>
    <label class="form-field">Deadline (opsional)
      <input type="date" name="deadline" value="<?= h($values['deadline']) ?>">
    </label>
    <label class="form-field">Catatan atau pertanyaan
      <textarea name="notes" maxlength="4000" rows="4" placeholder="Tuliskan detail yang perlu diketahui admin."><?= h($values['notes']) ?></textarea>
    </label>
    <button class="primary-button" type="submit">Susun pesan WhatsApp</button>
  </form>
  <?php if ($generatedWaUrl !== ''): ?>
    <p class="file-help">Pesan akan terbuka di WhatsApp resmi <?= h($waNumber) ?>. Periksa kembali isinya sebelum dikirim.</p>
    <a class="primary-button wa-consult-button" href="<?= h($generatedWaUrl) ?>" target="_blank" rel="noopener noreferrer">Buka WhatsApp</a>
  <?php endif; ?>
</section>
<?php render_page_end(); ?>
