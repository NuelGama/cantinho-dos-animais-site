<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$site = settings();
$categories = $featured = $offers = [];
$heroBanner = null;
try {
    $categories = db()->query('SELECT id, name, slug, description, icon FROM categories WHERE active = 1 ORDER BY sort_order, name')->fetchAll();
    $featured = db()->query('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.active = 1 AND p.featured = 1 ORDER BY p.created_at DESC LIMIT 4')->fetchAll();
    $offers = db()->query('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.active = 1 AND p.promo_price IS NOT NULL AND p.price IS NOT NULL AND p.promo_price < p.price ORDER BY p.updated_at DESC LIMIT 4')->fetchAll();
    $heroBanner = db()->query('SELECT * FROM banners WHERE active = 1 ORDER BY sort_order, id DESC LIMIT 1')->fetch() ?: null;
} catch (Throwable) {
}
if ($heroBanner) {
    $site['hero_title'] = $heroBanner['title'] ?: $site['hero_title'];
    $site['hero_description'] = $heroBanner['description'] ?: $site['hero_description'];
    $site['hero_image'] = $heroBanner['image_path'] ?: ($heroBanner['image_url'] ?: $site['hero_image']);
}
$serviceCards = [];
if (!empty($site['service_store'])) $serviceCards[] = ['icon'=>'store','title'=>'Loja física','text'=>'Visite o Cantinho dos Animais em Rio da Areia, Saquarema.','link'=>'https://maps.google.com/?q=' . rawurlencode($site['address']),'label'=>'Ver como chegar ↗'];
if (!empty($site['service_delivery'])) $serviceCards[] = ['icon'=>'delivery','title'=>'Entrega','text'=>'Entrega grátis em ' . $site['delivery_areas'] . ' para pedidos acima de ' . money($site['delivery_threshold']) . '.','note'=>$site['closed_days']];
if (!empty($site['service_pickup'])) $serviceCards[] = ['icon'=>'pickup','title'=>'Retirada na loja','text'=>'Faça seu pedido e combine a retirada com a equipe pelo WhatsApp.','link'=>whatsapp_link('Olá! Quero fazer um pedido para retirar na loja.'),'label'=>'Combinar retirada ↗'];
$structuredData = [
    '@context' => 'https://schema.org', '@type' => 'PetStore', 'name' => $site['store_name'],
    'telephone' => '+' . (str_starts_with(preg_replace('/\D+/', '', $site['whatsapp']), '55') ? preg_replace('/\D+/', '', $site['whatsapp']) : '55' . preg_replace('/\D+/', '', $site['whatsapp'])),
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'Estr. Latino Melo Palmital, 9 - Rio da Areia', 'addressLocality' => 'Saquarema', 'addressRegion' => 'RJ', 'postalCode' => '28990-000', 'addressCountry' => 'BR'],
    'sameAs' => [$site['instagram']], 'aggregateRating' => ['@type' => 'AggregateRating', 'ratingValue' => $site['google_rating'], 'reviewCount' => $site['google_review_count']],
];
$page_title = $site['store_name'] . ' | Rações, acessórios e cuidado pet em Saquarema';
$page_description = 'Rações, medicamentos e acessórios para cães e gatos. Peça pelo site ou WhatsApp e consulte entrega em Saquarema e Bacaxá.';
require __DIR__ . '/includes/header.php';
?>
<section class="hero" id="inicio">
  <div class="container hero-grid">
    <div class="hero-copy">
      <span class="eyebrow">Alimento, saúde e diversão</span>
      <h1><?= e($site['hero_title']) ?></h1>
      <p><?= e($site['hero_description']) ?></p>
      <div class="hero-actions"><a class="btn btn-gold" href="<?= e($heroBanner['button_url'] ?? app_url('produtos.php')) ?>"><?= e($heroBanner['button_text'] ?? 'Comprar agora') ?> <span aria-hidden="true">→</span></a><a class="btn btn-outline" href="<?= e(whatsapp_link('Olá! Gostaria de consultar os produtos disponíveis.')) ?>" target="_blank" rel="noopener">Falar pelo WhatsApp</a></div>
      <div class="hero-rating"><span class="stars" aria-label="5 estrelas">★★★★★</span><strong><?= e($site['google_rating']) ?> no Google</strong><span><?= e($site['google_review_count']) ?> avaliações</span></div>
    </div>
    <div class="hero-visual" aria-label="Cães e gatos bem cuidados">
      <div class="hero-photo"><img src="<?= e(str_starts_with($site['hero_image'], 'assets/') ? app_url($site['hero_image']) : $site['hero_image']) ?>" alt="<?= e($heroBanner['alt_text'] ?? 'Cachorro em um ambiente natural') ?>" fetchpriority="high"></div>
      <div class="hero-services">
        <?php if (!empty($site['service_store'])): ?><div class="hero-service"><?= icon_svg('store') ?><span>Loja física</span></div><?php endif; ?>
        <?php if (!empty($site['service_delivery'])): ?><div class="hero-service"><?= icon_svg('delivery') ?><span>Delivery</span></div><?php endif; ?>
        <?php if (!empty($site['service_pickup'])): ?><div class="hero-service"><?= icon_svg('pickup') ?><span>Retirada na loja</span></div><?php endif; ?>
      </div>
      <div class="hero-cat-card"><img src="https://images.unsplash.com/photo-1573865526739-10659fec78a5?auto=format&fit=crop&w=160&h=160&q=80" alt="Gato descansando" loading="lazy"><span>Um cuidado especial para cada pet<small>Conte com a equipe do Cantinho</small></span></div>
      <div class="hero-seal"><?= icon_svg('paw') ?><span>Feito com carinho</span></div>
    </div>
  </div>
</section>
<section class="category-strip" aria-labelledby="category-title">
  <div class="container"><div class="category-head"><div><span class="section-kicker">Encontre o que precisa</span><h2 id="category-title">Tudo para o seu melhor amigo</h2></div><a href="<?= e(app_url('produtos.php')) ?>">Ver catálogo completo →</a></div>
    <div class="category-grid">
      <?php foreach ($categories as $category): ?><a class="category-card" href="<?= e(app_url('categoria/' . $category['slug'])) ?>"><span class="category-icon"><?= icon_svg($category['icon']) ?></span><strong><?= e($category['name']) ?></strong></a><?php endforeach; ?>
      <?php if (!$categories): ?><a class="category-card" href="<?= e(app_url('produtos.php')) ?>"><span class="category-icon"><?= icon_svg('food') ?></span><strong>Ver produtos</strong></a><?php endif; ?>
    </div>
  </div>
</section>
<section class="section featured-section" id="produtos"><div class="container">
  <div class="section-heading"><div><span class="section-kicker">Seleção da loja</span><h2>Produtos em destaque</h2><p>Consulte disponibilidade e valores atualizados com a equipe.</p></div><a class="btn btn-outline" href="<?= e(app_url('produtos.php')) ?>">Ver catálogo</a></div>
  <?php if ($featured): ?><div class="products-grid"><?php foreach ($featured as $product): require __DIR__ . '/includes/product-card.php'; endforeach; ?></div><?php else: ?><div class="empty-products"><span class="category-icon"><?= icon_svg('paw') ?></span><h3>O catálogo está sendo preparado</h3><p>Enquanto isso, fale com a equipe para consultar produtos e disponibilidade.</p><a class="btn btn-green" href="<?= e(whatsapp_link('Olá! Gostaria de consultar os produtos disponíveis.')) ?>" target="_blank" rel="noopener">Consultar pelo WhatsApp</a></div><?php endif; ?>
</div></section>
<section class="section story-section" id="sobre"><div class="container story-grid"><div class="story-image"><img src="https://images.unsplash.com/photo-1601758228041-f3b2795255f1?auto=format&fit=crop&w=1000&q=82" alt="Pessoa cuidando com carinho de um cachorro" loading="lazy"><span class="story-caption">Cuidado de verdade, perto de você</span></div><div class="story-copy"><span class="section-kicker">Cantinho dos Animais · Saquarema</span><h2>Seu pet é parte da família. A gente sabe.</h2><p>O Cantinho dos Animais é uma casa de ração e produtos para pets em Saquarema. A loja oferece compras presenciais, retirada e entrega para facilitar a rotina de quem cuida.</p><div class="story-points"><div class="story-point"><span class="category-icon"><?= icon_svg('food') ?></span><span><strong>Alimentação</strong><small>Rações de qualidade para cães e gatos</small></span></div><div class="story-point"><span class="category-icon"><?= icon_svg('health') ?></span><span><strong>Saúde e cuidado</strong><small>Medicamentos e itens para o dia a dia</small></span></div></div><a class="text-link" href="<?= e(app_url('index.php')) ?>#contato">Conheça a loja e fale com a equipe →</a></div></div></section>
<section class="section services-section" id="servicos"><div class="container"><div class="section-heading centered"><div><span class="section-kicker">Escolha como comprar</span><h2>Mais praticidade para vocês</h2><p>Atendimento próximo, do jeito que funciona melhor para você e seu pet.</p></div></div><div class="services-grid"><?php foreach ($serviceCards as $card): ?><article class="service-card"><span class="category-icon"><?= icon_svg($card['icon']) ?></span><h3><?= e($card['title']) ?></h3><p><?= e($card['text']) ?></p><?php if (!empty($card['note'])): ?><small><?= e($card['note']) ?></small><?php endif; ?><?php if (!empty($card['link'])): ?><a href="<?= e($card['link']) ?>" target="_blank" rel="noopener"><?= e($card['label']) ?></a><?php endif; ?></article><?php endforeach; ?></div></div></section>
<?php if ($offers): ?><section class="section offers-section"><div class="container"><div class="section-heading"><div><span class="section-kicker">Condições cadastradas pela loja</span><h2>Ofertas atuais</h2><p>Valores e disponibilidade sujeitos a confirmação.</p></div></div><div class="products-grid"><?php foreach ($offers as $product): require __DIR__ . '/includes/product-card.php'; endforeach; ?></div></div></section><?php endif; ?>
<?php if (!empty($site['service_delivery'])): ?><section class="offer-section"><div class="container"><div class="offer-banner"><div><span class="section-kicker">Entrega local</span><h2>Mais conforto para você. Mais carinho para seu pet.</h2><p>Entrega grátis em <?= e($site['delivery_areas']) ?> em pedidos acima de <?= e(money($site['delivery_threshold'])) ?>. Consulte a disponibilidade com a loja.</p></div><a class="btn btn-gold" href="<?= e(whatsapp_link('Olá! Quero consultar a entrega e fazer um pedido.')) ?>" target="_blank" rel="noopener">Consultar entrega</a></div></div></section><?php endif; ?>
<section class="section reviews-section" id="avaliacoes"><div class="container"><div class="reviews-layout"><div class="rating-panel"><span class="section-kicker">Quem conhece recomenda</span><div class="rating-number"><?= e($site['google_rating']) ?><span>/5</span></div><div class="stars" aria-label="5 estrelas">★★★★★</div><p><?= e($site['google_review_count']) ?> avaliações informadas no Google</p><a class="btn btn-outline" href="https://www.google.com/maps/search/?api=1&query=<?= rawurlencode($site['address']) ?>" target="_blank" rel="noopener">Ver avaliações no Google ↗</a></div><div class="reviews-note"><span class="quote-mark">“</span><blockquote>“Lugar agradável e com bons preços nos produtos!”</blockquote><p>Avaliação publicada no Google Maps.</p><a class="text-link" href="https://www.google.com/maps/search/?api=1&query=<?= rawurlencode($site['address']) ?>" target="_blank" rel="noopener">Leia as avaliações da loja →</a></div></div></div></section>
<section class="section location-section" id="localizacao"><div class="container"><div class="section-heading"><div><span class="section-kicker">Estamos por perto</span><h2>Venha conhecer a loja</h2><p>Atendimento em Rio da Areia, Saquarema, RJ.</p></div></div><div class="location-grid"><div class="location-card"><span class="category-icon"><?= icon_svg('pin') ?></span><h3>Cantinho dos Animais</h3><p><?= e($site['address']) ?></p><p class="location-hours"><?= e($site['business_hours'] ?: 'Consulte o horário de funcionamento pelo WhatsApp.') ?></p><a class="btn btn-green" href="https://maps.google.com/?q=<?= rawurlencode($site['address']) ?>" target="_blank" rel="noopener">Abrir rota no Google Maps</a><a class="text-link" href="<?= e($site['instagram']) ?>" target="_blank" rel="noopener">Acompanhe no Instagram ↗</a></div><div class="map-box"><iframe title="Mapa da localização do Cantinho dos Animais em Saquarema" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://maps.google.com/maps?q=<?= rawurlencode($site['address']) ?>&output=embed"></iframe></div></div></div></section>
<section class="closing-section"><div class="container closing-inner"><div><span class="section-kicker">Estamos aqui para ajudar</span><h2>Como podemos ajudar hoje?</h2><p>Peça pelo WhatsApp e tire suas dúvidas com a equipe.</p></div><a class="btn btn-gold" href="<?= e(whatsapp_link('Olá! Vim pelo site do Cantinho dos Animais e gostaria de ajuda.')) ?>" target="_blank" rel="noopener"><?= icon_svg('whatsapp') ?> Conversar com a loja</a></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
