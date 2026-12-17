<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/view.php';

if (is_logged_in()) {
    $currentNext = safe_local_path(isset($_GET['next']) && is_string($_GET['next']) ? $_GET['next'] : null);
    redirect_by_role((string) current_user()['role'], $currentNext);
}

$error = '';
$loginRoles = [
    'user' => 'Pelanggan',
    'admin' => 'Admin',
    'super_admin' => 'Super Admin',
];
$requestedRole = isset($_GET['role']) && is_string($_GET['role'])
    && isset($loginRoles[$_GET['role']])
        ? $_GET['role']
        : 'user';
$next = safe_local_path(isset($_GET['next']) && is_string($_GET['next']) ? $_GET['next'] : null);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $requestedRole = input_string($_POST, 'role');
    $postedNext = isset($_POST['next']) && is_string($_POST['next']) ? $_POST['next'] : null;
    $next = safe_local_path($postedNext) ?? $next;
    $email = strtolower(trim(input_string($_POST, 'email')));
    $password = input_string($_POST, 'password');

    if (!isset($loginRoles[$requestedRole])
        || $email === '' || $password === '' || strlen($password) > 4096
        || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $error = 'Email atau kata sandi salah.';
    } else {
        $statement = $pdo->prepare(
            'SELECT id, full_name, email, password_hash, role, is_active FROM users WHERE email = :email LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        if (!$user || !(int) $user['is_active'] || $user['role'] !== $requestedRole
            || !password_verify($password, $user['password_hash'])) {
            $error = 'Email atau kata sandi salah.';
        } else {
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $update = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
                $update->execute(['hash' => $hash, 'id' => $user['id']]);
            }
            login_user($user);
            redirect_by_role((string) $user['role'], $next);
        }
    }
}

render_page_start('Masuk');
?>
<section class="auth-card">
  <div class="eyebrow">SELAMAT DATANG KEMBALI</div>
  <h1>Masuk ke akunmu.</h1>
  <p class="auth-intro">Pilih jenis akun untuk masuk ke area yang sesuai.</p>
  <?php if ($error !== ''): ?><div class="alert-error" role="alert"><?= h($error) ?></div><?php endif; ?>
  <form class="form-stack" method="post" action="<?= h(app_url('login.php')) ?>">
    <?= csrf_field() ?>
    <?php if ($next !== null): ?><input type="hidden" name="next" value="<?= h($next) ?>"><?php endif; ?>
    <label class="form-field">Masuk sebagai
      <select name="role" required>
        <?php foreach ($loginRoles as $role => $label): ?>
          <option value="<?= h($role) ?>" <?= $requestedRole === $role ? 'selected' : '' ?>><?= h($label) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="form-field">Email
      <input type="email" name="email" autocomplete="email" maxlength="150" value="<?= h(input_string($_POST, 'email')) ?>" required autofocus>
    </label>
    <label class="form-field">Kata sandi
      <input type="password" name="password" autocomplete="current-password" required>
    </label>
    <button class="primary-button" type="submit">Masuk</button>
  </form>
  <p class="auth-links">Belum punya akun? <a href="<?= h(app_url('register.php')) ?>">Daftar sebagai pelanggan</a></p>
</section>
<?php render_page_end(); ?>
