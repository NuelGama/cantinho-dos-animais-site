<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { redirect(app_url('carrinho.php')); }
verify_csrf();
$name = trim((string) ($_POST['customer_name'] ?? ''));
$phone = trim((string) ($_POST['customer_phone'] ?? ''));
$email = trim((string) ($_POST['customer_email'] ?? ''));
$method = (string) ($_POST['delivery_method'] ?? '');
$address = trim((string) ($_POST['delivery_address'] ?? ''));
$neighborhood = trim((string) ($_POST['delivery_neighborhood'] ?? ''));
$notes = trim((string) ($_POST['delivery_notes'] ?? ''));
$rawCart = (string) ($_POST['cart'] ?? '');
$cart = json_decode($rawCart, true);
$errors = [];
if (mb_strlen($name) < 2 || mb_strlen($name) > 120) $errors[] = 'Informe seu nome completo.';
if (mb_strlen(preg_replace('/\D+/', '', $phone) ?? '') < 10 || mb_strlen($phone) > 30) $errors[] = 'Informe um WhatsApp válido.';
if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190)) $errors[] = 'Informe um e-mail válido.';
if (!in_array($method, ['delivery', 'pickup'], true)) $errors[] = 'Escolha entrega ou retirada.';
if ($method === 'delivery' && empty(setting('service_delivery', '1'))) $errors[] = 'A loja não está aceitando pedidos para entrega no momento.';
if ($method === 'pickup' && empty(setting('service_pickup', '1'))) $errors[] = 'A loja não está aceitando retirada no momento.';
if ($method === 'delivery' && ($address === '' || $neighborhood === '')) $errors[] = 'Informe o endereço e o bairro para entrega.';
if (mb_strlen($address) > 255 || mb_strlen($neighborhood) > 120 || mb_strlen($notes) > 500) $errors[] = 'Revise o tamanho dos campos preenchidos.';
if (!is_array($cart) || !$cart || count($cart) > 50) $errors[] = 'Sua sacola está vazia ou inválida.';
if ($errors) { foreach ($errors as $error) flash('error', $error); redirect(app_url('carrinho.php')); }

try {
    $pdo = db();
    $quantities = [];
    foreach ($cart as $row) {
        if (!is_array($row) || !isset($row['id'], $row['quantity'])) continue;
        $id = filter_var($row['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $qty = filter_var($row['quantity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
        if ($id && $qty) $quantities[$id] = min(99, ($quantities[$id] ?? 0) + $qty);
    }
    if (!$quantities) throw new RuntimeException('Sua sacola está vazia. Adicione produtos antes de continuar.');
    $ids = array_keys($quantities);
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT id, name, price, promo_price, stock FROM products WHERE active = 1 AND id IN ($marks)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();
    if (count($products) !== count($ids)) throw new RuntimeException('Um ou mais produtos não estão mais disponíveis. Atualize sua sacola.');
    $subtotal = 0.0; $knownTotal = true;
    foreach ($products as $product) {
        $qty = $quantities[(int) $product['id']];
        if ($product['stock'] !== null && (int) $product['stock'] < $qty) throw new RuntimeException('Estoque insuficiente para ' . $product['name'] . '. Ajuste a quantidade.');
        $unit = $product['promo_price'] !== null ? $product['promo_price'] : $product['price'];
        if ($unit === null) $knownTotal = false; else $subtotal += (float) $unit * $qty;
    }
    $deliveryFee = 0.0;
    if ($method === 'delivery') {
        $normalizedArea = normalize_text(setting('delivery_areas', '') ?? '');
        $normalizedNeighborhood = normalize_text($neighborhood);
        $areaParts = preg_split('/[,;\/]|\s+e\s+/i', $normalizedArea) ?: [];
        $served = false;
        foreach ($areaParts as $part) { $part = trim($part); if ($part !== '' && str_contains($normalizedNeighborhood, $part)) $served = true; }
        if (!$served) throw new RuntimeException('A entrega está disponível em ' . setting('delivery_areas', 'áreas atendidas') . '. Para outras localidades, consulte a loja pelo WhatsApp.');
        $threshold = (float) (setting('delivery_threshold', '50') ?: 0);
        if ($knownTotal && $subtotal > $threshold) $deliveryFee = 0.0;
        elseif (setting('delivery_fee', '') !== '') $deliveryFee = (float) setting('delivery_fee');
        else $deliveryFee = null;
    }
    if (!$knownTotal) $subtotal = null;
    $total = $subtotal === null || $deliveryFee === null ? null : $subtotal + $deliveryFee;
    $token = bin2hex(random_bytes(16));
    $user = current_user();
    $pdo->beginTransaction();
    $insert = $pdo->prepare('INSERT INTO orders (public_token, user_id, customer_name, customer_email, customer_phone, delivery_method, delivery_address, delivery_neighborhood, delivery_notes, subtotal, delivery_fee, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $insert->execute([$token, $user['id'] ?? null, $name, $email !== '' ? $email : null, $phone, $method, $method === 'delivery' ? $address : null, $method === 'delivery' ? $neighborhood : null, $notes !== '' ? $notes : null, $subtotal, $deliveryFee, $total]);
    $orderId = (int) $pdo->lastInsertId();
    $itemInsert = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, line_total) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($products as $product) {
        $unit = $product['promo_price'] !== null ? $product['promo_price'] : $product['price'];
        $qty = $quantities[(int) $product['id']];
        $itemInsert->execute([$orderId, $product['id'], $product['name'], $qty, $unit, $unit === null ? null : (float) $unit * $qty]);
    }
    $pdo->commit();
    redirect(app_url('pedido.php?token=' . $token));
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    $message = $exception instanceof RuntimeException ? $exception->getMessage() : 'Não foi possível registrar seu pedido agora. Tente novamente ou fale com a loja pelo WhatsApp.';
    flash('error', $message);
    redirect(app_url('carrinho.php'));
}
