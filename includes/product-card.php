<?php
$product = $product ?? [];
$price = $product['promo_price'] ?? $product['price'] ?? null;
$image = product_image($product['image_path'] ?? null);
?>
<article class="product-card">
  <a class="product-image" href="<?= e(app_url('produto/' . ($product['slug'] ?? ''))) ?>">
    <?php if (!empty($product['featured'])): ?><span class="product-ribbon">Destaque</span><?php endif; ?>
    <img src="<?= e($image) ?>" alt="<?= e($product['name'] ?? 'Produto para pets') ?>" loading="lazy">
  </a>
  <div class="product-info">
    <span class="product-category"><?= e($product['category_name'] ?? 'Para o seu pet') ?></span>
    <h3><a href="<?= e(app_url('produto/' . ($product['slug'] ?? ''))) ?>"><?= e($product['name'] ?? '') ?></a></h3>
    <?php if (!empty($product['short_description'])): ?><p><?= e($product['short_description']) ?></p><?php endif; ?>
    <?php if (array_key_exists('stock', $product)): ?><small class="product-availability"><?= $product['stock'] === null ? 'Disponibilidade sob consulta' : ((int) $product['stock'] > 0 ? 'Estoque informado: ' . (int) $product['stock'] : 'Indisponível no estoque informado') ?></small><?php endif; ?>
    <div class="product-purchase">
      <div class="product-price">
        <?php if ($price !== null && $price !== ''): ?>
          <?php if (!empty($product['promo_price']) && !empty($product['price'])): ?><del><?= e(money($product['price'])) ?></del><?php endif; ?>
          <strong><?= e(money($price)) ?></strong>
        <?php else: ?><strong class="price-consult">Consulte o preço</strong><?php endif; ?>
      </div>
      <button class="add-to-cart" type="button" data-cart-add="<?= (int) ($product['id'] ?? 0) ?>" data-name="<?= e($product['name'] ?? '') ?>" data-price="<?= e($price === null ? '' : (string) $price) ?>" data-stock="<?= e(isset($product['stock']) ? (string) $product['stock'] : '') ?>" data-image="<?= e($image) ?>" aria-label="Adicionar <?= e($product['name'] ?? 'produto') ?> ao carrinho">+</button>
    </div>
  </div>
</article>
