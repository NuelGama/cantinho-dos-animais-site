<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if (current_user()) redirect(app_url('minha-conta.php'));
$error = null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    try {
        $stmt = db()->prepare('SELECT id, name, email, phone, password_hash, role FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) { $update = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?'); $update->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]); }
            sign_in($user);
            redirect(($user['role'] ?? '') === 'admin' ? app_url('admin/index.php') : app_url('minha-conta.php'));
        }
        $error = 'E-mail ou senha não conferem.';
    } catch (Throwable) { $error = 'Não foi possível validar o acesso. Tente novamente.'; }
}
$page_title = 'Entrar | ' . setting('store_name', 'Cantinho dos Animais');
require __DIR__ . '/includes/header.php';
?>
<form class="form-card" method="post" action="<?= e(app_url('login.php')) ?>"><?= csrf_field() ?><h1>Entrar na sua conta</h1><p>Acesse seu histórico de pedidos do Cantinho dos Animais.</p><?php if ($error): ?><div class="error-list" role="alert"><?= e($error) ?></div><?php endif; ?><div class="field"><label for="email">E-mail</label><input id="email" name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>"></div><div class="field"><label for="password">Senha</label><input id="password" name="password" type="password" required autocomplete="current-password"></div><button class="btn btn-gold" type="submit">Entrar</button><p class="form-note">Ainda não tem conta? <a class="text-link" href="<?= e(app_url('cadastro.php')) ?>">Cadastre-se</a>.</p></form>
<?php require __DIR__ . '/includes/footer.php'; ?>
