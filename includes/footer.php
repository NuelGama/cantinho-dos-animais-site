<?php $site = $site ?? settings(); ?>
</main>
<footer class="site-footer" id="contato">
  <div class="container footer-main">
    <div class="footer-brand-column">
      <a class="brand footer-brand" href="<?= e(app_url('index.php')) ?>">
        <span class="logo-round"><img src="<?= e(app_url('assets/logo-cantinho.png')) ?>" alt=""></span>
        <span class="brand-copy"><strong><?= e($site['store_name']) ?></strong><small><?= e($site['store_subtitle']) ?></small></span>
      </a>
      <p>Cuidado, alimentação e carinho para quem faz parte da sua família.</p>
      <div class="footer-social">
        <a href="<?= e($site['instagram']) ?>" target="_blank" rel="noopener">Instagram ↗</a>
        <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener">WhatsApp ↗</a>
      </div>
    </div>
    <div><h2>Explore</h2><a href="<?= e(app_url('produtos.php')) ?>">Produtos</a><a href="<?= e(app_url('index.php')) ?>#servicos">Serviços</a><a href="<?= e(app_url('index.php')) ?>#sobre">Sobre nós</a><a href="<?= e(app_url('index.php')) ?>#avaliacoes">Avaliações</a></div>
    <div><h2>Atendimento</h2><a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener">Fale pelo WhatsApp</a><span>Loja física</span><span>Retirada na loja</span><span>Entrega em <?= e($site['delivery_areas']) ?></span></div>
    <div><h2>Encontre a loja</h2><p><?= e($site['address']) ?></p><a href="https://maps.google.com/?q=<?= rawurlencode($site['address']) ?>" target="_blank" rel="noopener">Abrir rota no mapa ↗</a><?php if ($site['business_hours']): ?><p class="footer-hours">Horário: <?= e($site['business_hours']) ?></p><?php endif; ?></div>
  </div>
  <div class="container footer-bottom"><span>© <?= date('Y') ?> <?= e($site['store_name']) ?> · Saquarema, RJ</span><span>Catálogo demonstrativo; valores e disponibilidade podem ser configurados pela loja.</span></div>
</footer>
<a class="whatsapp-float" href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener" aria-label="Chamar o Cantinho dos Animais no WhatsApp"><?= icon_svg('whatsapp') ?><span>Fale com a loja</span></a>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script src="<?= e(app_url('assets/js/store.js')) ?>" defer></script>
<script src="<?= e(app_url('assets/js/cart.js')) ?>" defer></script>
</body>
</html>
