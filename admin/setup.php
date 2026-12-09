<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
if (PHP_SAPI !== 'cli' && !in_array($remoteAddress, ['127.0.0.1', '::1'], true)) { http_response_code(404); exit('Not found.'); }
try { $admins = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn(); }
catch (Throwable) { http_response_code(503); exit('Configure o MySQL e importe database/install.sql antes de criar o acesso administrativo.'); }
if ($admins > 0) { http_response_code(404); exit('A configuração inicial já foi concluída.'); }
$errors = [];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) $errors[] = 'Informe seu nome.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) $errors[] = 'Informe um e-mail válido.';
    if (strlen($password) < 12 || strlen($password) > 200) $errors[] = 'A senha deve ter pelo menos 12 caracteres.';
    if (!$errors) {
        try {
            $stmt = db()->prepare("INSERT INTO users (name, email, password_hash, role) SELECT ?, ?, ?, 'admin' WHERE NOT EXISTS (SELECT 1 FROM users WHERE role = 'admin')");
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            if ($stmt->rowCount() !== 1) throw new RuntimeException('O primeiro acesso administrativo já foi criado.');
            sign_in(['id' => db()->lastInsertId()]);
            redirect(app_url('admin/index.php'));
        } catch (Throwable) { $errors[] = 'Não foi possível criar o acesso. Verifique se o e-mail já está cadastrado e tente novamente.'; }
    }
}
$page_title = 'Criar acesso administrativo | Cantinho dos Animais';
require dirname(__DIR__) . '/includes/header.php';
?>
<form class="form-card" method="post" action="<?= e(app_url('admin/setup.php')) ?>"><?= csrf_field() ?><h1>Configuração inicial</h1><p>Crie o primeiro acesso administrativo da loja. Esta tela será desativada depois da criação.</p><?php if ($errors): ?><div class="error-list"><?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div><?php endif; ?><div class="field"><label for="name">Nome</label><input id="name" name="name" required maxlength="120" autocomplete="name" value="<?= e($_POST['name'] ?? '') ?>"></div><div class="field"><label for="email">E-mail administrativo</label><input id="email" name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>"></div><div class="field"><label for="password">Senha (mínimo 12 caracteres)</label><input id="password" name="password" type="password" required minlength="12" maxlength="200" autocomplete="new-password"></div><button class="btn btn-gold" type="submit">Criar acesso</button></form>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
