<?php
declare(strict_types=1);

function app_url(string $path = ''): string
{
    $basePath = rtrim((string) (getenv('MIMI_BASE_PATH') ?: ''), '/');
    return $basePath . '/' . ltrim($path, '/');
}

function h(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input_string(array $source, string $key): string
{
    return isset($source[$key]) && is_string($source[$key]) ? $source[$key] : '';
}

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    $https = (getenv('MIMI_ENV') === 'production')
        || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (getenv('MIMI_COOKIE_SECURE') === '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => app_url('/'),
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

start_secure_session();

function current_user(): ?array
{
    if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
        return null;
    }

    $user = $_SESSION['user'];
    global $pdo;
    if ($pdo instanceof PDO) {
        $statement = $pdo->prepare('SELECT role, is_active FROM users WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $user['id'] ?? 0]);
        $account = $statement->fetch();
        if (!$account || !(int) $account['is_active'] || $account['role'] !== ($user['role'] ?? null)) {
            logout_user();
            return null;
        }
    }

    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function login_user(array $userRow): void
{
    $allowedRoles = ['super_admin', 'admin', 'user'];
    if (!isset($userRow['id'], $userRow['full_name'], $userRow['email'], $userRow['role'])
        || !in_array($userRow['role'], $allowedRoles, true)) {
        throw new InvalidArgumentException('Data akun tidak valid.');
    }

    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);
    $_SESSION['user'] = [
        'id' => (int) $userRow['id'],
        'full_name' => (string) $userRow['full_name'],
        'email' => (string) $userRow['email'],
        'role' => (string) $userRow['role'],
    ];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
}

function safe_local_path(?string $path): ?string
{
    if ($path === null || $path === '' || $path[0] !== '/' || str_starts_with($path, '//')
        || preg_match('/[\r\n\\\\]/', $path)) {
        return null;
    }

    $parts = parse_url($path);
    if ($parts === false || isset($parts['scheme'], $parts['host']) || isset($parts['host'])) {
        return null;
    }

    $basePath = rtrim((string) (getenv('MIMI_BASE_PATH') ?: ''), '/');
    if ($basePath !== '' && !str_starts_with($parts['path'] ?? '', $basePath . '/')) {
        return null;
    }

    return $path;
}

function redirect_by_role(string $role, ?string $returnTo = null): void
{
    $map = [
        'super_admin' => app_url('superadmin/dashboard.php'),
        'admin' => app_url('admin/dashboard.php'),
        'user' => app_url('user/dashboard.php'),
    ];
    $destination = safe_local_path($returnTo) ?? ($map[$role] ?? app_url(''));
    header('Location: ' . $destination, true, 303);
    exit;
}

function require_login(): void
{
    if (!is_logged_in()) {
        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $returnTo = safe_local_path($requestUri);
        $loginUrl = app_url('login.php');
        if ($returnTo !== null) {
            $loginUrl .= '?next=' . rawurlencode($returnTo);
        }
        header('Location: ' . $loginUrl, true, 303);
        exit;
    }
}

function require_role(array $allowedRoles): void
{
    require_login();
    $role = current_user()['role'] ?? '';
    if (!in_array($role, $allowedRoles, true)) {
        http_response_code(403);
        exit('Akses ditolak: Anda tidak memiliki izin untuk halaman ini.');
    }
}
