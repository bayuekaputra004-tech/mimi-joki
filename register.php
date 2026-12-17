<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/input.php';
require_once __DIR__ . '/includes/view.php';

if (is_logged_in()) {
    $currentNext = safe_local_path(isset($_GET['next']) && is_string($_GET['next']) ? $_GET['next'] : null);
    redirect_by_role((string) current_user()['role'], $currentNext);
}

$error = '';
$next = safe_local_path(isset($_GET['next']) && is_string($_GET['next']) ? $_GET['next'] : null);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $fullName = trim(input_string($_POST, 'full_name'));
    $email = strtolower(trim(input_string($_POST, 'email')));
    $whatsappInput = trim(input_string($_POST, 'whatsapp'));
    $whatsapp = preg_replace('/\D+/', '', $whatsappInput) ?? '';
    $password = input_string($_POST, 'password');
    $postedNext = isset($_POST['next']) && is_string($_POST['next']) ? $_POST['next'] : null;
    $next = safe_local_path($postedNext) ?? $next;

    if ($fullName === '' || text_character_length($fullName) > 120
        || filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 150
        || strlen($whatsapp) < 8 || strlen($whatsapp) > 15
        || strlen($password) < 6 || strlen($password) > 72) {
        $error = 'Lengkapi semua kolom dengan benar. Kata sandi minimal 6 karakter.';
    } else {
        try {
            $statement = $pdo->prepare(
                "INSERT INTO users (full_name, email, whatsapp, password_hash, role, is_active)
                 VALUES (:name, :email, :whatsapp, :hash, 'user', 1)"
            );
            $statement->execute([
                'name' => $fullName,
                'email' => $email,
                'whatsapp' => $whatsapp,
                'hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);

            login_user([
                'id' => (int) $pdo->lastInsertId(),
                'full_name' => $fullName,
                'email' => $email,
                'role' => 'user',
            ]);
            redirect_by_role('user', $next);
        } catch (PDOException $exception) {
            if (($exception->errorInfo[1] ?? null) === 1062) {
                $error = 'Email sudah terdaftar. Silakan masuk atau gunakan email lain.';
            } else {
                error_log('Mimi Joki registration failed: ' . $exception->getMessage());
                http_response_code(500);
                $error = 'Akun belum dapat dibuat. Silakan coba kembali.';
            }
        }
    }
}

render_page_start('Daftar akun');
?>
<section class="auth-card">
  <div class="eyebrow">MULAI BARENG MIMI</div>
  <h1>Buat akun pelanggan.</h1>
  <p class="auth-intro">Daftar untuk membuat pesanan dan memantau progresnya.</p>
  <?php if ($error !== ''): ?><div class="alert-error" role="alert"><?= h($error) ?></div><?php endif; ?>
  <form class="form-stack" method="post" action="<?= h(app_url('register.php')) ?>">
    <?= csrf_field() ?>
    <?php if ($next !== null): ?><input type="hidden" name="next" value="<?= h($next) ?>"><?php endif; ?>
    <label class="form-field">Nama lengkap
      <input type="text" name="full_name" autocomplete="name" maxlength="120" value="<?= h(input_string($_POST, 'full_name')) ?>" required>
    </label>
    <label class="form-field">Email
      <input type="email" name="email" autocomplete="email" maxlength="150" value="<?= h(input_string($_POST, 'email')) ?>" required>
    </label>
    <label class="form-field">Nomor WhatsApp aktif
      <input type="tel" name="whatsapp" autocomplete="tel" inputmode="tel" maxlength="30" placeholder="Contoh: 081234567890" value="<?= h(input_string($_POST, 'whatsapp')) ?>" required>
    </label>
    <label class="form-field">Kata sandi
      <input type="password" name="password" autocomplete="new-password" minlength="6" maxlength="72" required>
      <span class="form-help">Minimal 6 karakter, maksimal 72 karakter.</span>
    </label>
    <button class="primary-button" type="submit">Daftar &amp; lanjutkan</button>
  </form>
  <p class="auth-links">Sudah punya akun? <a href="<?= h(app_url('login.php')) ?>">Masuk</a></p>
</section>
<?php render_page_end(); ?>
