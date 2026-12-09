<?php
$site = $site ?? settings();
$page_title = $page_title ?? ($site['store_name'] . ' | Casa de Ração');
$current = current_user();
$dbReady = database_ready();
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#173e2e">
  <meta name="description" content="<?= e($page_description ?? 'Rações, medicamentos, acessórios e cuidados para o seu pet em Saquarema e Bacaxá.') ?>">
  <link rel="icon" type="image/png" href="<?= e(app_url('assets/logo-cantinho.png')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=DM+Serif+Display:ital@0;1&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/app.css')) ?>">
  <title><?= e($page_title) ?></title>
  <?php if (!empty($structuredData)): ?><script type="application/ld+json"><?= json_encode($structuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script><?php endif; ?>
</head>
<body<?= !empty($clearCart) ? ' data-clear-cart="true"' : '' ?>>
<div class="topbar">
  <div class="container topbar-inner">
    <div class="topbar-details">
      <span><?= icon_svg('pin') ?><?= e($site['address']) ?></span>
      <span><?= icon_svg('clock') ?><?= e($site['business_hours'] ?: 'Consulte o horário pelo WhatsApp') ?></span>
    </div>
    <div class="topbar-social">
      <a href="<?= e($site['instagram']) ?>" target="_blank" rel="noopener" aria-label="Instagram do Cantinho dos Animais">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".8" fill="currentColor"/></svg>
      </a>
      <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener" aria-label="WhatsApp do Cantinho dos Animais"><?= icon_svg('whatsapp') ?></a>
    </div>
  </div>
</div>
<header class="site-header">
  <div class="container nav-shell">
    <a class="brand" href="<?= e(app_url('index.php')) ?>" aria-label="Cantinho dos Animais, início">
      <span class="logo-round"><img src="<?= e(app_url('assets/logo-cantinho.png')) ?>" alt=""></span>
      <span class="brand-copy"><strong><?= e($site['store_name']) ?></strong><small><?= e($site['store_subtitle']) ?></small></span>
    </a>
    <button class="mobile-menu-button" type="button" id="mobile-menu-button" aria-label="Abrir menu" aria-expanded="false"><?= icon_svg('menu') ?></button>
    <nav class="main-nav" id="main-nav" aria-label="Menu principal">
      <a href="<?= e(app_url('index.php')) ?>#inicio">Início</a>
      <a href="<?= e(app_url('produtos.php')) ?>">Produtos</a>
      <a href="<?= e(app_url('index.php')) ?>#servicos">Serviços</a>
      <a href="<?= e(app_url('index.php')) ?>#sobre">Sobre nós</a>
      <a href="<?= e(app_url('index.php')) ?>#avaliacoes">Avaliações</a>
      <a href="<?= e(app_url('index.php')) ?>#contato">Contato</a>
    </nav>
    <form class="nav-search" action="<?= e(app_url('produtos.php')) ?>" method="get" role="search">
      <?= icon_svg('search') ?>
      <input type="search" name="q" placeholder="Buscar produtos" aria-label="Buscar produtos">
    </form>
    <div class="nav-actions">
      <?php if ($current): ?>
        <a class="account-link" href="<?= e(app_url(($current['role'] ?? '') === 'admin' ? 'admin/index.php' : 'minha-conta.php')) ?>"><?= icon_svg('person') ?><span><?= e(($current['role'] ?? '') === 'admin' ? 'Painel' : explode(' ', $current['name'])[0]) ?></span></a>
      <?php else: ?>
        <a class="account-link" href="<?= e(app_url('login.php')) ?>"><?= icon_svg('person') ?><span>Entrar</span></a>
      <?php endif; ?>
      <a class="cart-link" href="<?= e(app_url('carrinho.php')) ?>" aria-label="Abrir carrinho">
        <?= icon_svg('bag') ?><span class="cart-label">Carrinho</span><span class="cart-count" data-cart-count>0</span>
      </a>
    </div>
  </div>
</header>
<?php foreach (['success', 'error', 'info'] as $flashType): $message = flash($flashType); if ($message): ?>
  <div class="container flash flash-<?= e($flashType) ?>" role="status"><?= e($message) ?></div>
<?php endif; endforeach; ?>
<?php if (!$dbReady): ?>
  <div class="setup-notice"><div class="container">O site precisa do banco MySQL para carregar o catálogo. Veja a configuração local no README.</div></div>
<?php endif; ?>
<main>
