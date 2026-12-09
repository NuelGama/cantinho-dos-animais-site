<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$query = trim((string) ($_GET['q'] ?? ''));
$categorySlug = trim((string) ($_GET['categoria'] ?? ''));
$categories = $products = [];
$selectedCategory = null;
try {
    $pdo = db();
    $categories = $pdo->query('SELECT id, name, slug FROM categories WHERE active = 1 ORDER BY sort_order, name')->fetchAll();
    if ($categorySlug !== '') {
        $stmt = $pdo->prepare('SELECT id, name, slug FROM categories WHERE slug = ? AND active = 1 LIMIT 1');
        $stmt->execute([$categorySlug]);
        $selectedCategory = $stmt->fetch() ?: null;
    }
    $sql = 'SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.active = 1';
    $params = [];
    if ($query !== '') { $sql .= ' AND (p.name LIKE ? OR p.short_description LIKE ? OR p.description LIKE ?)'; $like = '%' . $query . '%'; array_push($params, $like, $like, $like); }
    if ($selectedCategory) { $sql .= ' AND p.category_id = ?'; $params[] = $selectedCategory['id']; }
    $sql .= ' ORDER BY p.featured DESC, p.name LIMIT 120';
    $stmt = $pdo->prepare($sql); $stmt->execute($params); $products = $stmt->fetchAll();
} catch (Throwable) {}
$heading = $selectedCategory['name'] ?? 'Catálogo de produtos';
$page_title = $heading . ' | ' . setting('store_name', 'Cantinho dos Animais');
require __DIR__ . '/includes/header.php';
?>
<section class="page-intro"><div class="container"><span class="section-kicker">Cantinho dos Animais</span><h1><?= e($heading) ?></h1><p>Consulte valores e disponibilidade atualizados com a nossa equipe.</p></div></section>
<section class="section catalog-section"><div class="container">
  <form class="catalog-search" action="<?= e(app_url('produtos.php')) ?>" method="get"><label class="field"><span>Buscar no catálogo</span><input type="search" name="q" value="<?= e($query) ?>" placeholder="Ex.: ração, brinquedo, shampoo" data-live-search></label><button class="btn btn-green" type="submit">Buscar</button></form>
  <div class="filter-chips"><a class="filter-chip <?= !$selectedCategory ? 'active' : '' ?>" href="<?= e(app_url('produtos.php' . ($query !== '' ? '?q=' . rawurlencode($query) : ''))) ?>">Todos</a><?php foreach ($categories as $category): ?><a class="filter-chip <?= (int) ($selectedCategory['id'] ?? 0) === (int) $category['id'] ? 'active' : '' ?>" href="<?= e(app_url('categoria/' . $category['slug'])) ?>"><?= e($category['name']) ?></a><?php endforeach; ?></div>
  <?php if ($products): ?><div class="products-grid"><?php foreach ($products as $product): require __DIR__ . '/includes/product-card.php'; endforeach; ?></div><?php elseif ($query !== '' || $selectedCategory): ?><div class="empty-products"><h2>Nenhum produto encontrado</h2><p>Tente outro termo ou peça ajuda à equipe pelo WhatsApp.</p><a class="btn btn-green" href="<?= e(app_url('produtos.php')) ?>">Limpar filtros</a></div><?php else: ?><div class="empty-products"><span class="category-icon"><?= icon_svg('paw') ?></span><h2>Estamos montando o catálogo online</h2><p>Os produtos e valores serão publicados conforme a loja confirmar disponibilidade.</p><a class="btn btn-green" href="<?= e(whatsapp_link('Olá! Gostaria de consultar os produtos disponíveis.')) ?>" target="_blank" rel="noopener">Consultar pelo WhatsApp</a></div><?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
