<?php
declare(strict_types=1);

function current_user(): ?array
{
    static $user = false;
    if (is_array($user)) {
        return $user;
    }
    if (empty($_SESSION['user_id'])) {
        $user = null;
        return null;
    }
    try {
        $stmt = db()->prepare('SELECT id, name, email, phone, role FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
    } catch (Throwable) {
        $user = null;
    }
    if (!$user) {
        unset($_SESSION['user_id']);
    }
    return $user;
}

function sign_in(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    unset($_SESSION['_csrf']);
}

function sign_out(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('info', 'Entre ou crie uma conta para continuar.');
        redirect(app_url('login.php'));
    }
    return $user;
}

function require_admin(): array
{
    $user = current_user();
    if (!$user || $user['role'] !== 'admin') {
        flash('error', 'Entre com uma conta administrativa para acessar esta área.');
        redirect(app_url('login.php'));
    }
    return $user;
}
