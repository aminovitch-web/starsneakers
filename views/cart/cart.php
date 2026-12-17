<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$shopAssetPath = htmlspecialchars(getApplicationBasePath() . '/', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$cartTotal = array_sum(array_map(static fn ($product) => (float) $product['line_total'], $products));
$itemCount = array_sum(array_map(static fn ($product) => (int) $product['quantity'], $products));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mon panier - Star Sneakers</title>
    <link rel="stylesheet" href="<?= $shopAssetPath ?>style/shop-pages.css?v=1">
</head>
<body class="shop-body">
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="shop-page shop-cart">
    <header class="shop-heading"><div><p class="shop-eyebrow">Votre sélection</p><h1>Mon panier <span>(<?= $itemCount ?>)</span></h1></div></header>
    <?php if ($notice !== ''): ?><p class="shop-message" role="status"><?= $escape($notice) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="shop-message shop-error" role="alert"><?= $escape($error) ?></p><?php endif; ?>

    <?php if ($products === []): ?>
        <section class="shop-empty" aria-labelledby="cart-empty-title">
            <div class="shop-empty-bag" aria-hidden="true"><svg viewBox="0 0 48 48" fill="none"><path d="M9 17h30l3 25H6l3-25Z" stroke="currentColor" stroke-width="1.7"/><path d="M17 18v-5a7 7 0 0 1 14 0v5" stroke="currentColor" stroke-width="1.7"/></svg></div>
            <h2 id="cart-empty-title">Votre panier est encore vide</h2>
            <p>Parcourez la collection et ajoutez-y les sneakers qui vous intéressent.</p>
            <a class="shop-primary" href="<?= htmlspecialchars(($siteBasePath ?? '') . '/catalogue', ENT_QUOTES, 'UTF-8') ?>">Découvrir les sneakers <span aria-hidden="true">→</span></a>
            <a class="shop-secondary-link" href="<?= htmlspecialchars(($siteBasePath ?? '') . '/favoris', ENT_QUOTES, 'UTF-8') ?>">Voir mes favoris</a>
        </section>
        <?php require __DIR__ . '/../components/shop/suggestions.php'; ?>
    <?php else: ?>
        <div class="cart-layout">
            <section class="cart-products" aria-label="Articles de votre panier">
                <?php foreach ($products as $product): ?>
                    <article class="cart-product">
                        <a class="cart-product-photo" href="<?= htmlspecialchars(($siteBasePath ?? '') . '/sneakers/' . (int) $product['product_id'], ENT_QUOTES, 'UTF-8') ?>"><img src="<?= $escape($product['image'] ?? '') ?>" alt="<?= $escape($product['name']) ?>" loading="lazy" decoding="async"></a>
                        <div class="cart-product-info"><h2><a href="<?= htmlspecialchars(($siteBasePath ?? '') . '/sneakers/' . (int) $product['product_id'], ENT_QUOTES, 'UTF-8') ?>"><?= $escape($product['name']) ?></a></h2><p><?= number_format((float) $product['price'], 2, ',', ' ') ?> € l’unité</p><p class="cart-stock"><?= (int) $product['stock'] > 0 ? 'Disponible' : 'Indisponible' ?></p>
                            <div class="cart-line-actions">
                                <form method="post" action="<?= htmlspecialchars(($siteBasePath ?? '') . '/panier', ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="line_id" value="<?= (int) $product['cart_line_id'] ?>"><label for="quantity-<?= (int) $product['cart_line_id'] ?>">Quantité</label><input id="quantity-<?= (int) $product['cart_line_id'] ?>" type="number" name="quantity" min="1" max="<?= (int) $product['stock'] ?>" value="<?= (int) $product['quantity'] ?>" required><button type="submit">Mettre à jour</button></form>
                                <form method="post" action="<?= htmlspecialchars(($siteBasePath ?? '') . '/panier', ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>"><input type="hidden" name="action" value="remove"><input type="hidden" name="line_id" value="<?= (int) $product['cart_line_id'] ?>"><button class="shop-remove" type="submit">Retirer</button></form>
                            </div>
                        </div><strong class="cart-line-total"><?= number_format((float) $product['line_total'], 2, ',', ' ') ?> €</strong>
                    </article>
                <?php endforeach; ?>
            </section>
            <aside class="cart-summary" aria-labelledby="cart-summary-title"><h2 id="cart-summary-title">Récapitulatif</h2><p><span>Sous-total</span><strong><?= number_format($cartTotal, 2, ',', ' ') ?> €</strong></p><p class="cart-no-fees">Aucun frais supplémentaire n’est calculé dans ce récapitulatif.</p><p class="cart-grand-total"><span>Total</span><strong><?= number_format($cartTotal, 2, ',', ' ') ?> €</strong></p><a class="shop-primary" href="<?= htmlspecialchars(($siteBasePath ?? '') . '/mes-commandes', ENT_QUOTES, 'UTF-8') ?>">Continuer vers la commande <span aria-hidden="true">→</span></a></aside>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
</body>
</html>
