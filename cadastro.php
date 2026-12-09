<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if (current_user()) redirect(app_url('minha-conta.php'));
$errors = [];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) $errors[] = 'Informe seu nome.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) $errors[] = 'Informe um e-mail válido.';
    if ($phone !== '' && mb_strlen($phone) > 30) $errors[] = 'Revise o número de telefone.';
    if (strlen($password) < 10 || strlen($password) > 200) $errors[] = 'A senha deve ter pelo menos 10 caracteres.';
    if (!$errors) {
        try {
            $stmt = db()->prepare('INSERT INTO users (name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, \'customer\')');
            $stmt->execute([$name, $email, $phone ?: null, password_hash($password, PASSWORD_DEFAULT)]);
            sign_in(['id' => db()->lastInsertId()]);
            flash('success', 'Conta criada com sucesso.');
            redirect(app_url('minha-conta.php'));
        } catch (PDOException) { $errors[] = 'Não foi possível criar a conta. Esse e-mail pode já estar cadastrado.'; }
    }
}
$page_title = 'Criar conta | ' . setting('store_name', 'Cantinho dos Animais');
require __DIR__ . '/includes/header.php';
?>
<form class="form-card" method="post" action="<?= e(app_url('cadastro.php')) ?>"><?= csrf_field() ?><h1>Criar sua conta</h1><p>Acompanhe seus pedidos e facilite suas próximas compras.</p><?php if ($errors): ?><div class="error-list"><?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div><?php endif; ?><div class="field"><label for="name">Nome completo</label><input id="name" name="name" required maxlength="120" autocomplete="name" value="<?= e($_POST['name'] ?? '') ?>"></div><div class="field"><label for="email">E-mail</label><input id="email" name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>"></div><div class="field"><label for="phone">WhatsApp (opcional)</label><input id="phone" name="phone" maxlength="30" autocomplete="tel" value="<?= e($_POST['phone'] ?? '') ?>"></div><div class="field"><label for="password">Senha</label><input id="password" name="password" type="password" required minlength="10" maxlength="200" autocomplete="new-password"></div><button class="btn btn-gold" type="submit">Criar conta</button><p class="form-note">Já tem uma conta? <a class="text-link" href="<?= e(app_url('login.php')) ?>">Entre por aqui</a>.</p></form>
<?php require __DIR__ . '/includes/footer.php'; ?>
