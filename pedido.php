<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$token = preg_replace('/[^a-f0-9]/', '', (string) ($_GET['token'] ?? ''));
$order = $items = null;
try { $stmt = db()->prepare('SELECT * FROM orders WHERE public_token = ? LIMIT 1'); $stmt->execute([$token]); $order = $stmt->fetch() ?: null; if ($order) { $itemsStmt = db()->prepare('SELECT product_name, quantity, unit_price, line_total FROM order_items WHERE order_id = ? ORDER BY id'); $itemsStmt->execute([$order['id']]); $items = $itemsStmt->fetchAll(); } } catch (Throwable) {}
if (!$order) { http_response_code(404); $page_title = 'Pedido não encontrado'; require __DIR__ . '/includes/header.php'; echo '<section class="empty-products container"><h1>Pedido não encontrado</h1><a class="btn btn-green" href="' . e(app_url('index.php')) . '">Voltar ao início</a></section>'; require __DIR__ . '/includes/footer.php'; exit; }
$message = "Olá! Fiz o pedido #{$order['id']} pelo site do Cantinho dos Animais.\n";
foreach ($items as $item) $message .= $item['quantity'] . 'x ' . $item['product_name'] . "\n";
$message .= 'Recebimento: ' . ($order['delivery_method'] === 'delivery' ? 'Entrega - ' . $order['delivery_address'] . ', ' . $order['delivery_neighborhood'] : 'Retirada na loja') . "\n";
$message .= 'Total: ' . ($order['total'] === null ? 'a confirmar com a loja' : money($order['total']));
$page_title = 'Pedido #' . $order['id'] . ' | Cantinho dos Animais';
$clearCart = true;
require __DIR__ . '/includes/header.php';
?>
<section class="container order-confirmation"><div class="order-success-icon"><?= icon_svg('paw') ?></div><span class="section-kicker">Pedido registrado</span><h1>Obrigado, <?= e(explode(' ', $order['customer_name'])[0]) ?>!</h1><p>Seu pedido <strong>#<?= (int) $order['id'] ?></strong> está aguardando confirmação da loja pelo WhatsApp.</p><div class="order-summary-card"><h2>Resumo</h2><?php foreach ($items as $item): ?><div class="summary-line"><span><?= (int) $item['quantity'] ?> × <?= e($item['product_name']) ?></span><strong><?= $item['line_total'] === null ? 'A confirmar' : e(money($item['line_total'])) ?></strong></div><?php endforeach; ?><div class="summary-line"><span>Recebimento</span><strong><?= $order['delivery_method'] === 'delivery' ? 'Entrega em ' . e($order['delivery_neighborhood']) : 'Retirada na loja' ?></strong></div><div class="summary-line total"><span>Total</span><strong><?= $order['total'] === null ? 'A confirmar' : e(money($order['total'])) ?></strong></div><span class="status-pill"><?= e(order_status_label($order['status'])) ?></span></div><a class="btn btn-green" href="<?= e(whatsapp_link($message)) ?>" target="_blank" rel="noopener"><?= icon_svg('whatsapp') ?> Confirmar pedido no WhatsApp</a><p class="form-note">Guarde esta página para consultar o pedido. A loja confirmará valores, estoque e prazo de entrega.</p></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
