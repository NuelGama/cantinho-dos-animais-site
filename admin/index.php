<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();
$pdo = db();
$tabs = ['dashboard', 'products', 'categories', 'banners', 'orders', 'settings'];
$tab = in_array($_GET['tab'] ?? '', $tabs, true) ? (string) $_GET['tab'] : 'dashboard';
$error = null;
$adminUrl = static fn(string $to = 'dashboard'): string => app_url('admin/index.php?tab=' . rawurlencode($to));
$nullableNumber = static function (string $value, bool $integer = false): ?string {
    $value = trim($value);
    if ($value === '') return null;
    $value = str_replace(',', '.', $value);
    if (!is_numeric($value) || (float) $value < 0 || ($integer && floor((float) $value) !== (float) $value)) throw new RuntimeException('Revise o valor numérico informado.');
    return $value;
};
$httpUrl = static function (string $value): string {
    $value = trim($value);
    if ($value !== '' && (!filter_var($value, FILTER_VALIDATE_URL) || !str_starts_with(strtolower($value), 'https://'))) throw new RuntimeException('Links externos devem começar com https://.');
    return $value;
};

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'product-save') {
            $id = (int) ($_POST['id'] ?? 0); $name = trim((string) ($_POST['name'] ?? '')); $slug = slugify(trim((string) ($_POST['slug'] ?? '')) ?: $name);
            $categoryId = (int) ($_POST['category_id'] ?? 0) ?: null; $short = trim((string) ($_POST['short_description'] ?? '')); $description = trim((string) ($_POST['description'] ?? ''));
            if (mb_strlen($name) < 2 || mb_strlen($name) > 180) throw new RuntimeException('Informe o nome do produto (até 180 caracteres).');
            if (mb_strlen($short) > 255 || mb_strlen($description) > 12000) throw new RuntimeException('A descrição excede o tamanho permitido.');
            if ($categoryId) { $check = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE id = ?'); $check->execute([$categoryId]); if (!(int) $check->fetchColumn()) throw new RuntimeException('Selecione uma categoria válida.'); }
            $price = $nullableNumber((string) ($_POST['price'] ?? '')); $promo = $nullableNumber((string) ($_POST['promo_price'] ?? '')); $stock = $nullableNumber((string) ($_POST['stock'] ?? ''), true);
            if ($promo !== null && ($price === null || (float) $promo >= (float) $price)) throw new RuntimeException('O preço promocional deve ser menor que o preço regular.');
            $existing = null; if ($id) { $find = $pdo->prepare('SELECT image_path FROM products WHERE id = ?'); $find->execute([$id]); $existing = $find->fetch(); if (!$existing) throw new RuntimeException('Produto não encontrado.'); }
            $image = upload_image('image', $existing['image_path'] ?? null);
            $fields = [$categoryId, $name, $slug, $short ?: null, $description ?: null, $price, $promo, $stock, $image, isset($_POST['active']) ? 1 : 0, isset($_POST['featured']) ? 1 : 0];
            if ($id) { $fields[] = $id; $stmt = $pdo->prepare('UPDATE products SET category_id=?, name=?, slug=?, short_description=?, description=?, price=?, promo_price=?, stock=?, image_path=?, active=?, featured=? WHERE id=?'); }
            else { $stmt = $pdo->prepare('INSERT INTO products (category_id,name,slug,short_description,description,price,promo_price,stock,image_path,active,featured) VALUES (?,?,?,?,?,?,?,?,?,?,?)'); }
            $stmt->execute($fields); flash('success', 'Produto salvo.'); $tab = 'products';
        } elseif ($action === 'product-delete') {
            $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?'); $stmt->execute([(int) ($_POST['id'] ?? 0)]); flash('success', 'Produto removido do catálogo.'); $tab = 'products';
        } elseif ($action === 'category-save') {
            $id = (int) ($_POST['id'] ?? 0); $name = trim((string) ($_POST['name'] ?? '')); $slug = slugify(trim((string) ($_POST['slug'] ?? '')) ?: $name); $description = trim((string) ($_POST['description'] ?? ''));
            $icon = (string) ($_POST['icon'] ?? 'paw'); $allowedIcons = ['food','health','collar','toy','sparkle','bed','paw'];
            if (mb_strlen($name) < 2 || mb_strlen($name) > 100 || mb_strlen($description) > 255 || !in_array($icon, $allowedIcons, true)) throw new RuntimeException('Revise os dados da categoria.');
            if ($id) { $stmt = $pdo->prepare('UPDATE categories SET name=?, slug=?, description=?, icon=?, active=? WHERE id=?'); $stmt->execute([$name,$slug,$description ?: null,$icon,isset($_POST['active'])?1:0,$id]); }
            else { $stmt = $pdo->prepare('INSERT INTO categories (name,slug,description,icon,active) VALUES (?,?,?,?,?)'); $stmt->execute([$name,$slug,$description ?: null,$icon,isset($_POST['active'])?1:0]); }
            flash('success', 'Categoria salva.'); $tab = 'categories';
        } elseif ($action === 'category-delete') {
            $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?'); $stmt->execute([(int) ($_POST['id'] ?? 0)]); flash('success', 'Categoria removida. Os produtos vinculados ficam sem categoria.'); $tab = 'categories';
        } elseif ($action === 'banner-save') {
            $id = (int) ($_POST['id'] ?? 0); $title = trim((string) ($_POST['title'] ?? '')); $description = trim((string) ($_POST['description'] ?? '')); $alt = trim((string) ($_POST['alt_text'] ?? ''));
            if (mb_strlen($title) < 2 || mb_strlen($title) > 180 || mb_strlen($description) > 500 || mb_strlen($alt) > 180) throw new RuntimeException('Revise o título e o texto do banner.');
            $existing = null; if ($id) { $find = $pdo->prepare('SELECT image_path, image_url FROM banners WHERE id = ?'); $find->execute([$id]); $existing = $find->fetch(); if (!$existing) throw new RuntimeException('Banner não encontrado.'); }
            $imagePath = upload_image('image', $existing['image_path'] ?? null);
            $imageUrlInput = $httpUrl((string) ($_POST['image_url'] ?? ''));
            $uploadedImage = !empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK;
            if ($imageUrlInput !== '') $imageUrl = $imageUrlInput; elseif ($uploadedImage) $imageUrl = null; else $imageUrl = $existing['image_url'] ?? null;
            $buttonText = trim((string) ($_POST['button_text'] ?? '')); $buttonUrl = trim((string) ($_POST['button_url'] ?? ''));
            if ($buttonUrl !== '' && !preg_match('~^(https://|[a-zA-Z0-9_-]+\.php(?:\?.*)?|#[a-zA-Z0-9_-]+)$~', $buttonUrl)) throw new RuntimeException('O link do botão deve ser HTTPS, uma página interna ou uma âncora.');
            $data = [$title,$description ?: null,$imagePath,$imageUrl,$alt ?: null,$buttonText ?: null,$buttonUrl ?: null,isset($_POST['active'])?1:0,(int) ($_POST['sort_order'] ?? 0)];
            if ($id) { $data[] = $id; $stmt = $pdo->prepare('UPDATE banners SET title=?,description=?,image_path=?,image_url=?,alt_text=?,button_text=?,button_url=?,active=?,sort_order=? WHERE id=?'); }
            else { $stmt = $pdo->prepare('INSERT INTO banners (title,description,image_path,image_url,alt_text,button_text,button_url,active,sort_order) VALUES (?,?,?,?,?,?,?,?,?)'); }
            $stmt->execute($data); flash('success', 'Banner salvo.'); $tab = 'banners';
        } elseif ($action === 'banner-delete') {
            $stmt = $pdo->prepare('DELETE FROM banners WHERE id = ?'); $stmt->execute([(int) ($_POST['id'] ?? 0)]); flash('success', 'Banner removido.'); $tab = 'banners';
        } elseif ($action === 'settings-save') {
            $keys = ['store_name','store_subtitle','address','whatsapp','instagram','google_rating','google_review_count','business_hours','delivery_areas','delivery_threshold','delivery_fee','closed_days'];
            $values = [];
            foreach ($keys as $key) $values[$key] = trim((string) ($_POST[$key] ?? ''));
            if (mb_strlen($values['store_name']) < 2 || mb_strlen($values['store_name']) > 120 || mb_strlen($values['address']) > 255) throw new RuntimeException('Revise o nome e o endereço da loja.');
            if (!preg_match('/^\+?[0-9 ()-]{10,25}$/', $values['whatsapp'])) throw new RuntimeException('Informe o WhatsApp com DDD.');
            $values['instagram'] = $httpUrl($values['instagram']);
            $values['delivery_threshold'] = $nullableNumber($values['delivery_threshold']) ?? '0';
            $values['delivery_fee'] = $nullableNumber($values['delivery_fee']) ?? '';
            if (!is_numeric($values['google_rating']) || (float) $values['google_rating'] < 0 || (float) $values['google_rating'] > 5 || !ctype_digit($values['google_review_count'])) throw new RuntimeException('Revise a avaliação e o número de avaliações.');
            foreach (['service_store','service_pickup','service_delivery'] as $key) $values[$key] = isset($_POST[$key]) ? '1' : '0';
            if ($values['service_pickup'] === '0' && $values['service_delivery'] === '0') throw new RuntimeException('Mantenha ao menos uma opção de pedido ativa.');
            $stmt = $pdo->prepare('INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
            foreach ($values as $key => $value) $stmt->execute([$key, $value]);
            flash('success', 'Informações da loja atualizadas.'); $tab = 'settings';
        } elseif ($action === 'order-status') {
            $orderId = (int) ($_POST['id'] ?? 0); $newStatus = (string) ($_POST['status'] ?? '');
            $validStatuses = ['pending','confirmed','preparing','ready','out_for_delivery','completed','cancelled'];
            if (!in_array($newStatus, $validStatuses, true)) throw new RuntimeException('Status inválido.');
            $pdo->beginTransaction();
            $find = $pdo->prepare('SELECT id,status,stock_reserved FROM orders WHERE id=? FOR UPDATE'); $find->execute([$orderId]); $order = $find->fetch();
            if (!$order) throw new RuntimeException('Pedido não encontrado.');
            if ($newStatus === 'cancelled' && (int) $order['stock_reserved'] === 1) {
                $items = $pdo->prepare('SELECT product_id,quantity FROM order_items WHERE order_id=?'); $items->execute([$orderId]);
                $restore = $pdo->prepare('UPDATE products SET stock=stock+? WHERE id=? AND stock IS NOT NULL');
                foreach ($items->fetchAll() as $item) if ($item['product_id']) $restore->execute([(int) $item['quantity'],$item['product_id']]);
                $pdo->prepare('UPDATE orders SET stock_reserved=0 WHERE id=?')->execute([$orderId]);
            } elseif ($newStatus !== 'cancelled' && $newStatus !== 'pending' && (int) $order['stock_reserved'] === 0) {
                $items = $pdo->prepare('SELECT oi.product_id,oi.quantity,p.stock FROM order_items oi LEFT JOIN products p ON p.id=oi.product_id WHERE oi.order_id=?'); $items->execute([$orderId]); $rows = $items->fetchAll();
                $canReserve = $rows !== [];
                foreach ($rows as $item) {
                    if ($item['product_id'] === null || $item['stock'] === null) $canReserve = false;
                    elseif ((int) $item['stock'] < (int) $item['quantity']) throw new RuntimeException('Estoque insuficiente para confirmar este pedido.');
                }
                if ($canReserve) { $take = $pdo->prepare('UPDATE products SET stock=stock-? WHERE id=? AND stock>=?'); foreach ($rows as $item) { $take->execute([(int) $item['quantity'],$item['product_id'],(int) $item['quantity']]); if ($take->rowCount() !== 1) throw new RuntimeException('Estoque alterado durante a operação; atualize o pedido.'); } $pdo->prepare('UPDATE orders SET stock_reserved=1 WHERE id=?')->execute([$orderId]); }
            }
            $pdo->prepare('UPDATE orders SET status=? WHERE id=?')->execute([$newStatus,$orderId]);
            $pdo->commit(); flash('success', 'Status do pedido atualizado.'); $tab = 'orders';
        } else { throw new RuntimeException('Ação administrativa não reconhecida.'); }
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $exception instanceof RuntimeException ? $exception->getMessage() : 'Não foi possível salvar. Verifique se o link ou o nome já está em uso.';
    }
}

$settings = settings();
$categories = $pdo->query('SELECT * FROM categories ORDER BY sort_order,name')->fetchAll();
$products = $pdo->query('SELECT p.*,c.name AS category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id ORDER BY p.created_at DESC LIMIT 200')->fetchAll();
$banners = $pdo->query('SELECT * FROM banners ORDER BY sort_order,id DESC')->fetchAll();
$orders = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 100')->fetchAll();
$productEdit = null; if ($tab === 'products' && isset($_GET['edit'])) { $edit = $pdo->prepare('SELECT * FROM products WHERE id=?'); $edit->execute([(int) $_GET['edit']]); $productEdit = $edit->fetch() ?: null; }
$categoryEdit = null; if ($tab === 'categories' && isset($_GET['edit'])) { $edit = $pdo->prepare('SELECT * FROM categories WHERE id=?'); $edit->execute([(int) $_GET['edit']]); $categoryEdit = $edit->fetch() ?: null; }
$bannerEdit = null; if ($tab === 'banners' && isset($_GET['edit'])) { $edit = $pdo->prepare('SELECT * FROM banners WHERE id=?'); $edit->execute([(int) $_GET['edit']]); $bannerEdit = $edit->fetch() ?: null; }
$page_title = 'Painel da loja | ' . setting('store_name', 'Cantinho dos Animais');
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="admin-shell"><aside class="admin-sidebar"><h2>Gestão da loja</h2><a class="<?= $tab==='dashboard'?'active':'' ?>" href="<?= e($adminUrl('dashboard')) ?>">Visão geral</a><a class="<?= $tab==='products'?'active':'' ?>" href="<?= e($adminUrl('products')) ?>">Produtos</a><a class="<?= $tab==='categories'?'active':'' ?>" href="<?= e($adminUrl('categories')) ?>">Categorias</a><a class="<?= $tab==='banners'?'active':'' ?>" href="<?= e($adminUrl('banners')) ?>">Banners</a><a class="<?= $tab==='orders'?'active':'' ?>" href="<?= e($adminUrl('orders')) ?>">Pedidos</a><a class="<?= $tab==='settings'?'active':'' ?>" href="<?= e($adminUrl('settings')) ?>">Informações da loja</a><a href="<?= e(app_url('index.php')) ?>">Ver site ↗</a></aside><div class="admin-content"><div class="admin-topline"><h1><?= e(['dashboard'=>'Visão geral','products'=>'Produtos','categories'=>'Categorias','banners'=>'Banners','orders'=>'Pedidos','settings'=>'Informações da loja'][$tab]) ?></h1><span><?= e($current_user_name = current_user()['name'] ?? 'Administração') ?></span></div><?php if ($error): ?><div class="error-list" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if ($tab === 'dashboard'): ?><div class="admin-grid"><div class="admin-stat"><strong><?= count($orders) ?></strong><span>Pedidos recentes</span></div><div class="admin-stat"><strong><?= count($products) ?></strong><span>Produtos cadastrados</span></div><div class="admin-stat"><strong><?= count($categories) ?></strong><span>Categorias</span></div></div><section class="admin-card"><h2>Próximos passos</h2><p>Cadastre os produtos e confirme preços e estoque antes de publicar o catálogo. Os dados iniciais não incluem produtos fictícios.</p><div class="admin-actions"><a class="btn btn-green" href="<?= e($adminUrl('products')) ?>">Cadastrar produtos</a><a class="btn btn-outline" href="<?= e($adminUrl('settings')) ?>">Configurar horário e entrega</a></div></section><?php endif; ?>

<?php if ($tab === 'products'): ?>
<section class="admin-card"><h2><?= $productEdit ? 'Editar produto' : 'Cadastrar produto' ?></h2><form class="admin-form" method="post" enctype="multipart/form-data" action="<?= e($adminUrl('products')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="product-save"><input type="hidden" name="id" value="<?= (int) ($productEdit['id'] ?? 0) ?>"><div class="form-grid"><div class="field"><label>Nome</label><input name="name" required maxlength="180" value="<?= e($productEdit['name'] ?? '') ?>"></div><div class="field"><label>URL curta (opcional)</label><input name="slug" maxlength="200" value="<?= e($productEdit['slug'] ?? '') ?>" placeholder="gerada a partir do nome"></div></div><div class="form-grid"><div class="field"><label>Categoria</label><select name="category_id"><option value="">Sem categoria</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (int) ($productEdit['category_id'] ?? 0)===(int) $category['id']?'selected':'' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></div><div class="field"><label>Imagem (JPG, PNG ou WebP até 5 MB)</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></div></div><div class="field"><label>Descrição curta</label><input name="short_description" maxlength="255" value="<?= e($productEdit['short_description'] ?? '') ?>"></div><div class="field"><label>Descrição completa</label><textarea name="description" maxlength="12000"><?= e($productEdit['description'] ?? '') ?></textarea></div><div class="form-grid"><div class="field"><label>Preço (R$; deixe em branco para consultar)</label><input name="price" type="number" min="0" step="0.01" value="<?= e($productEdit['price'] ?? '') ?>"></div><div class="field"><label>Preço promocional (opcional)</label><input name="promo_price" type="number" min="0" step="0.01" value="<?= e($productEdit['promo_price'] ?? '') ?>"></div><div class="field"><label>Estoque (em branco = não informado)</label><input name="stock" type="number" min="0" step="1" value="<?= e($productEdit['stock'] ?? '') ?>"></div></div><label class="check-field"><input type="checkbox" name="active" <?= !$productEdit || $productEdit['active']?'checked':'' ?>> Publicado no catálogo</label><label class="check-field"><input type="checkbox" name="featured" <?= !empty($productEdit['featured'])?'checked':'' ?>> Destacar na página inicial</label><button class="btn btn-gold" type="submit">Salvar produto</button><?php if ($productEdit): ?> <a class="btn btn-outline" href="<?= e($adminUrl('products')) ?>">Cancelar edição</a><?php endif; ?></form></section>
<section class="admin-card"><h2>Produtos cadastrados</h2><div class="table-wrap"><table><thead><tr><th>Produto</th><th>Categoria</th><th>Preço</th><th>Estoque</th><th>Publicado</th><th>Ações</th></tr></thead><tbody><?php foreach ($products as $p): ?><tr><td><?= e($p['name']) ?></td><td><?= e($p['category_name'] ?? '—') ?></td><td><?= $p['promo_price'] !== null ? e(money($p['promo_price'])) : e(money($p['price'])) ?></td><td><?= $p['stock'] === null ? 'Não informado' : (int) $p['stock'] ?></td><td><?= $p['active']?'Sim':'Não' ?></td><td><div class="admin-actions"><a class="btn btn-outline" href="<?= e($adminUrl('products') . '&edit=' . (int) $p['id']) ?>">Editar</a><form method="post" action="<?= e($adminUrl('products')) ?>" onsubmit="return confirm('Remover este produto do catálogo?')"><?= csrf_field() ?><input type="hidden" name="action" value="product-delete"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="btn btn-danger" type="submit">Remover</button></form></div></td></tr><?php endforeach; ?></tbody></table></div></section><?php endif; ?>

<?php if ($tab === 'categories'): ?><section class="admin-card"><h2><?= $categoryEdit?'Editar categoria':'Nova categoria' ?></h2><form class="admin-form" method="post" action="<?= e($adminUrl('categories')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="category-save"><input type="hidden" name="id" value="<?= (int) ($categoryEdit['id']??0) ?>"><div class="form-grid"><div class="field"><label>Nome</label><input name="name" required maxlength="100" value="<?= e($categoryEdit['name']??'') ?>"></div><div class="field"><label>Slug (opcional)</label><input name="slug" maxlength="120" value="<?= e($categoryEdit['slug']??'') ?>"></div></div><div class="form-grid"><div class="field"><label>Descrição</label><input name="description" maxlength="255" value="<?= e($categoryEdit['description']??'') ?>"></div><div class="field"><label>Ícone</label><select name="icon"><?php foreach (['food'=>'Rações','health'=>'Saúde','collar'=>'Acessórios','toy'=>'Brinquedos','sparkle'=>'Higiene','bed'=>'Camas','paw'=>'Patas'] as $value=>$label): ?><option value="<?= e($value) ?>" <?= ($categoryEdit['icon']??'paw')===$value?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></div></div><label class="check-field"><input type="checkbox" name="active" <?= !$categoryEdit||$categoryEdit['active']?'checked':'' ?>> Ativa no site</label><button class="btn btn-gold" type="submit">Salvar categoria</button></form></section><section class="admin-card"><h2>Categorias</h2><div class="table-wrap"><table><thead><tr><th>Nome</th><th>URL</th><th>Status</th><th>Ações</th></tr></thead><tbody><?php foreach ($categories as $c): ?><tr><td><?= e($c['name']) ?></td><td><?= e($c['slug']) ?></td><td><?= $c['active']?'Ativa':'Oculta' ?></td><td><div class="admin-actions"><a class="btn btn-outline" href="<?= e($adminUrl('categories').'&edit='.(int)$c['id']) ?>">Editar</a><form method="post" action="<?= e($adminUrl('categories')) ?>" onsubmit="return confirm('Remover esta categoria? Os produtos vinculados continuarão no catálogo.')"><?= csrf_field() ?><input type="hidden" name="action" value="category-delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn btn-danger">Remover</button></form></div></td></tr><?php endforeach; ?></tbody></table></div></section><?php endif; ?>

<?php if ($tab === 'banners'): ?><section class="admin-card"><h2><?= $bannerEdit?'Editar banner':'Novo banner' ?></h2><form class="admin-form" method="post" enctype="multipart/form-data" action="<?= e($adminUrl('banners')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="banner-save"><input type="hidden" name="id" value="<?= (int) ($bannerEdit['id']??0) ?>"><div class="field"><label>Título</label><input name="title" maxlength="180" required value="<?= e($bannerEdit['title']??'') ?>"></div><div class="field"><label>Texto</label><textarea name="description" maxlength="500"><?= e($bannerEdit['description']??'') ?></textarea></div><div class="form-grid"><div class="field"><label>Enviar imagem (preferencial)</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></div><div class="field"><label>Ou URL da imagem HTTPS</label><input type="url" name="image_url" value="<?= e($bannerEdit['image_url']??'') ?>" placeholder="https://..."></div></div><div class="form-grid"><div class="field"><label>Texto alternativo da imagem</label><input name="alt_text" maxlength="180" value="<?= e($bannerEdit['alt_text']??'') ?>"></div><div class="field"><label>Ordem</label><input type="number" name="sort_order" step="1" value="<?= e((string)($bannerEdit['sort_order']??0)) ?>"></div></div><div class="form-grid"><div class="field"><label>Texto do botão (opcional)</label><input name="button_text" maxlength="80" value="<?= e($bannerEdit['button_text']??'') ?>"></div><div class="field"><label>Link do botão (opcional)</label><input name="button_url" maxlength="500" value="<?= e($bannerEdit['button_url']??'') ?>" placeholder="produtos.php ou https://..."></div></div><label class="check-field"><input type="checkbox" name="active" <?= !$bannerEdit||$bannerEdit['active']?'checked':'' ?>> Ativo</label><button class="btn btn-gold" type="submit">Salvar banner</button></form></section><section class="admin-card"><h2>Banners cadastrados</h2><div class="table-wrap"><table><thead><tr><th>Título</th><th>Ativo</th><th>Ordem</th><th>Ações</th></tr></thead><tbody><?php foreach ($banners as $b): ?><tr><td><?= e($b['title']) ?></td><td><?= $b['active']?'Sim':'Não' ?></td><td><?= (int)$b['sort_order'] ?></td><td><div class="admin-actions"><a class="btn btn-outline" href="<?= e($adminUrl('banners').'&edit='.(int)$b['id']) ?>">Editar</a><form method="post" action="<?= e($adminUrl('banners')) ?>" onsubmit="return confirm('Remover este banner?')"><?= csrf_field() ?><input type="hidden" name="action" value="banner-delete"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="btn btn-danger">Remover</button></form></div></td></tr><?php endforeach; ?></tbody></table></div></section><?php endif; ?>

<?php if ($tab === 'orders'): ?><section class="admin-card"><h2>Pedidos recentes</h2><div class="table-wrap"><table><thead><tr><th>Pedido</th><th>Cliente</th><th>Data</th><th>Recebimento</th><th>Total</th><th>Status</th><th>Atualizar</th></tr></thead><tbody><?php foreach ($orders as $o): ?><tr><td>#<?= (int)$o['id'] ?></td><td><?= e($o['customer_name']) ?><br><small><?= e($o['customer_phone']) ?></small></td><td><?= e(format_date($o['created_at'])) ?></td><td><?= $o['delivery_method']==='delivery'?'Entrega · '.e($o['delivery_neighborhood']):'Retirada' ?></td><td><?= $o['total']===null?'A confirmar':e(money($o['total'])) ?></td><td><?= e(order_status_label($o['status'])) ?></td><td><form class="inline-status" method="post" action="<?= e($adminUrl('orders')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="order-status"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><select name="status" aria-label="Status do pedido #<?= (int)$o['id'] ?>"><?php foreach (['pending','confirmed','preparing','ready','out_for_delivery','completed','cancelled'] as $status): ?><option value="<?= e($status) ?>" <?= $o['status']===$status?'selected':'' ?>><?= e(order_status_label($status)) ?></option><?php endforeach; ?></select><button class="btn btn-outline" type="submit">Salvar</button></form></td></tr><?php endforeach; ?></tbody></table></div></section><?php endif; ?>

<?php if ($tab === 'settings'): ?><section class="admin-card"><h2>Dados e funcionamento</h2><form class="admin-form" method="post" action="<?= e($adminUrl('settings')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="settings-save"><?php $settingFields=[['store_name','Nome da loja'],['store_subtitle','Subtítulo'],['address','Endereço'],['whatsapp','WhatsApp com DDD'],['instagram','Link do Instagram'],['business_hours','Horário (deixe vazio se não confirmado)'],['delivery_areas','Áreas atendidas'],['delivery_threshold','Valor mínimo para entrega grátis (R$)'],['delivery_fee','Taxa abaixo do mínimo (vazio = confirmar manualmente)'],['closed_days','Dias sem entrega'],['google_rating','Nota Google informada'],['google_review_count','Número de avaliações informado']]; foreach ($settingFields as [$key,$label]): ?><div class="field"><label for="set-<?= e($key) ?>"><?= e($label) ?></label><input id="set-<?= e($key) ?>" name="<?= e($key) ?>" <?= in_array($key,['delivery_threshold','delivery_fee','google_rating'],true)?'type="number" min="0" step="0.01"':'' ?> <?= $key==='google_review_count'?'type="number" min="0" step="1"':'' ?> value="<?= e($settings[$key]??'') ?>" maxlength="500"></div><?php endforeach; ?><label class="check-field"><input type="checkbox" name="service_store" <?= !empty($settings['service_store'])?'checked':'' ?>> Compras na loja</label><label class="check-field"><input type="checkbox" name="service_pickup" <?= !empty($settings['service_pickup'])?'checked':'' ?>> Retirada na loja</label><label class="check-field"><input type="checkbox" name="service_delivery" <?= !empty($settings['service_delivery'])?'checked':'' ?>> Entrega</label><button class="btn btn-gold" type="submit">Salvar informações</button></form><p>Altere a capa, o título e as imagens pela área de <a class="text-link" href="<?= e($adminUrl('banners')) ?>">Banners</a>. Se não houver banner ativo, o site usa o texto padrão inicial.</p></section><?php endif; ?>
</div></section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
