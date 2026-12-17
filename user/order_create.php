<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/upload.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/audit.php';
require_once __DIR__ . '/../includes/input.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/view.php';

require_role(['user']);
$user = current_user();
$packages = $pdo->query(
    'SELECT p.*, c.name AS category_name
     FROM service_packages p
     JOIN service_categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND c.is_active = 1
     ORDER BY c.sort_order ASC, p.base_price ASC'
)->fetchAll();

$error = '';
$selectedPackageId = filter_var(
    $_POST['package_id'] ?? $_GET['package_id'] ?? 0,
    FILTER_VALIDATE_INT
);
$selectedPackageId = is_int($selectedPackageId) ? $selectedPackageId : 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $packageId = filter_var(input_string($_POST, 'package_id'), FILTER_VALIDATE_INT);
    $packageId = is_int($packageId) ? $packageId : 0;
    $topicTitle = trim(input_string($_POST, 'topic_title'));
    $deadlineDate = trim(input_string($_POST, 'deadline_at'));
    $paymentScheme = input_string($_POST, 'payment_scheme') === 'dp_50' ? 'dp_50' : 'full';
    $notes = trim(input_string($_POST, 'customer_notes'));

    $packageStatement = $pdo->prepare(
        'SELECT p.* FROM service_packages p
         JOIN service_categories c ON c.id = p.category_id
         WHERE p.id = :id AND p.is_active = 1 AND c.is_active = 1
         LIMIT 1'
    );
    $packageStatement->execute(['id' => $packageId]);
    $package = $packageStatement->fetch();
    $deadline = DateTimeImmutable::createFromFormat('!Y-m-d', $deadlineDate);
    $dateErrors = DateTimeImmutable::getLastErrors();
    $validDate = $deadline !== false
        && $deadline->format('Y-m-d') === $deadlineDate
        && ($dateErrors === false || ($dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0))
        && $deadline >= new DateTimeImmutable('today');

    if (!$package || $topicTitle === '' || text_character_length($topicTitle) > 200 || !$validDate
        || text_character_length($notes) > 20000 || strlen($notes) > 60000) {
        $error = 'Paket, topik (maksimal 200 karakter), deadline hari ini atau setelahnya, dan catatan yang valid wajib diisi.';
    } elseif ($paymentScheme === 'dp_50'
        && (int) $package['category_id'] !== 1 && (float) $package['base_price'] < 350000) {
        $error = 'Skema DP 50% hanya tersedia untuk paket skripsi atau paket bernilai mulai Rp350.000.';
    } else {
        $storedPath = null;
        try {
            $pdo->beginTransaction();
            $isVariablePrice = $package['price_type'] !== 'fixed';
            $quotedPrice = $isVariablePrice ? 0.0 : (float) $package['base_price'];
            $quoteMin = $isVariablePrice ? (float) $package['base_price'] : null;
            $quoteMax = $isVariablePrice && $package['price_type'] === 'range'
                ? (float) $package['max_price']
                : null;
            $adminFeePercent = (float) $package['default_admin_fee_percent'];
            $adminFee = round($quotedPrice * ($adminFeePercent / 100), 2);
            $orderCode = 'MJ-' . date('Ym') . '-' . strtoupper(bin2hex(random_bytes(5)));
            $insertOrder = $pdo->prepare(
                "INSERT INTO orders (
                    order_code, user_id, package_id, topic_title, customer_notes,
                    deadline_at, quoted_price, quote_status, quote_min, quote_max,
                    payment_scheme, paid_amount, remaining_amount, admin_fee_amount,
                    admin_fee_percent, payment_status, work_status
                 ) VALUES (
                    :code, :user_id, :package_id, :topic, :notes,
                    :deadline, :price, :quote_status, :quote_min, :quote_max,
                    :scheme, 0.00, :remaining, :fee, :fee_percent, 'unpaid', 'new'
                 )"
            );
            $insertOrder->execute([
                'code' => $orderCode,
                'user_id' => $user['id'],
                'package_id' => $package['id'],
                'topic' => $topicTitle,
                'notes' => $notes,
                'deadline' => $deadline->format('Y-m-d') . ' 23:59:59',
                'price' => $quotedPrice,
                'quote_status' => $isVariablePrice ? 'pending' : 'not_required',
                'quote_min' => $quoteMin,
                'quote_max' => $quoteMax,
                'scheme' => $paymentScheme,
                'remaining' => $quotedPrice,
                'fee' => $adminFee,
                'fee_percent' => $adminFeePercent,
            ]);
            $orderId = (int) $pdo->lastInsertId();

            if (isset($_FILES['brief_file']) && ($_FILES['brief_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $uploaded = handle_secure_upload($_FILES['brief_file'], 'briefs');
                $storedPath = $uploaded['path'];
                $insertFile = $pdo->prepare(
                    "INSERT INTO order_files (order_id, uploaded_by, file_role, file_path, original_name)
                     VALUES (:order_id, :user_id, 'brief', :path, :original_name)"
                );
                $insertFile->execute([
                    'order_id' => $orderId,
                    'user_id' => $user['id'],
                    'path' => $uploaded['path'],
                    'original_name' => $uploaded['original_name'],
                ]);
            }

            $pdo->commit();
            log_activity($pdo, (int) $user['id'], 'create_order', 'orders', $orderId, [
                'order_code' => $orderCode,
                'package_id' => (int) $package['id'],
            ]);
            mj_notify_order_created($pdo, [
                'customer_email' => $user['email'],
                'customer_name' => $user['full_name'],
                'order_code' => $orderCode,
                'package_title' => $package['title'],
                'topic_title' => $topicTitle,
                'total_amount' => $quotedPrice,
                'quote_pending' => $isVariablePrice,
            ]);
            header('Location: ' . app_url('user/dashboard.php'), true, 303);
            exit;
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
            error_log('Mimi Joki order creation failed: ' . $exception->getMessage());
            $error = 'Pesanan belum dapat dibuat. Periksa kembali isian atau coba lagi.';
        }
    }
}

render_page_start('Buat pesanan');
?>
<section class="content-card order-form">
  <div class="content-heading">
    <div><div class="eyebrow">PESANAN BARU</div><h1>Ceritakan kebutuhanmu.</h1><p>Paket aktif, detail, dan tenggat akan dikonfirmasi sebelum pengerjaan.</p></div>
    <a class="secondary-link" href="<?= h(app_url('user/dashboard.php')) ?>">Kembali</a>
  </div>
  <?php if ($error !== ''): ?><div class="alert-error" role="alert"><?= h($error) ?></div><?php endif; ?>
  <form class="form-stack" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label class="form-field">Pilih paket layanan
      <select name="package_id" required>
        <option value="">Pilih paket</option>
        <?php foreach ($packages as $package): ?>
          <?php
            $basePriceLabel = 'Rp' . number_format((float) $package['base_price'], 0, ',', '.');
            $packagePriceLabel = match ($package['price_type']) {
                'fixed' => $basePriceLabel,
                'range' => $basePriceLabel . ' – Rp' . number_format((float) $package['max_price'], 0, ',', '.'),
                default => 'mulai ' . $basePriceLabel,
            };
          ?>
          <option value="<?= (int) $package['id'] ?>" <?= $selectedPackageId === (int) $package['id'] ? 'selected' : '' ?>>
            [<?= h($package['category_name']) ?>] <?= h($package['title']) ?> — <?= h($packagePriceLabel) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <span class="file-help">Paket “Mulai dari” atau “Rentang” akan dikirim ke Admin untuk penetapan harga final sebelum pembayaran.</span>
    </label>
    <label class="form-field">Judul atau topik tugas
      <input type="text" name="topic_title" maxlength="200" placeholder="Contoh: Analisis pengaruh X terhadap Y" value="<?= h(input_string($_POST, 'topic_title')) ?>" required>
    </label>
    <div class="form-grid">
      <label class="form-field">Deadline
        <input type="date" name="deadline_at" min="<?= h(date('Y-m-d')) ?>" value="<?= h(input_string($_POST, 'deadline_at')) ?>" required>
      </label>
      <label class="form-field">Skema pembayaran
        <select name="payment_scheme">
          <option value="full" <?= input_string($_POST, 'payment_scheme') !== 'dp_50' ? 'selected' : '' ?>>Lunas penuh</option>
          <option value="dp_50" <?= input_string($_POST, 'payment_scheme') === 'dp_50' ? 'selected' : '' ?>>DP 50% (paket skripsi / mulai Rp350.000)</option>
        </select>
      </label>
    </div>
    <label class="form-field">Catatan tambahan / instruksi
      <textarea name="customer_notes" maxlength="20000" placeholder="Jumlah halaman, format, ketentuan kampus, atau informasi lain."><?= h(input_string($_POST, 'customer_notes')) ?></textarea>
    </label>
    <label class="form-field">Brief atau soal (opsional)
      <input type="file" name="brief_file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.sav,.zip,.jpg,.jpeg,.png">
      <span class="file-help">Maksimal 10 MB. Format yang diterima: PDF, Office, SAV, ZIP, JPG, PNG.</span>
    </label>
    <button class="primary-button" type="submit">Kirim pesanan</button>
  </form>
</section>
<?php render_page_end(); ?>
