<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$shopAssetPath = htmlspecialchars(getApplicationBasePath() . '/', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$productCount = count($products);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mes favoris - Star Sneakers</title>
    <link rel="stylesheet" href="<?= $shopAssetPath ?>style/shop-pages.css?v=1">
</head>
<body class="shop-body">
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="shop-page shop-favorites">
    <header class="shop-heading"><div><p class="shop-eyebrow">Votre sélection</p><h1>Mes favoris <span>(<?= $productCount ?>)</span></h1></div></header>
    <?php if ($notice !== ''): ?><p class="shop-message" role="status"><?= $escape($notice) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="shop-message shop-error" role="alert"><?= $escape($error) ?></p><?php endif; ?>

    <?php if ($products === []): ?>
        <section class="shop-empty" aria-labelledby="favorites-empty-title">
            <div class="shop-empty-heart" aria-hidden="true">♡</div>
            <h2 id="favorites-empty-title">Votre prochaine paire coup de cœur</h2>
            <p>Enregistrez les sneakers qui vous plaisent et retrouvez-les ici.</p>
            <a class="shop-primary" href="?page=allCatalog">Explorer la collection <span aria-hidden="true">→</span></a>
        </section>
        <?php require __DIR__ . '/../components/shop/suggestions.php'; ?>
    <?php else: ?>
        <section class="shop-product-grid" aria-label="Produits favoris">
            <?php foreach ($products as $product): ?>
                <article class="shop-product">
                    <a class="shop-product-link" href="?page=sneakerDetail&amp;id=<?= (int) $product['id'] ?>">
                        <div class="shop-product-photo"><img src="<?= $escape($product['image'] ?? '') ?>" alt="<?= $escape($product['name']) ?>" loading="lazy" decoding="async"></div>
                        <h2><?= $escape($product['name']) ?></h2>
                        <?php $playerName = trim(($product['first_name'] ?? '') . ' ' . ($product['last_name'] ?? '')); ?>
                        <?php if ($playerName !== '' || !empty($product['team_name'])): ?><p><?= $escape(implode(' · ', array_filter([$playerName, $product['team_name'] ?? '']))) ?></p><?php endif; ?>
                        <strong><?= number_format((float) $product['price'], 2, ',', ' ') ?> €</strong>
                    </a>
                    <div class="shop-product-actions">
                    <form method="post" action="<?= htmlspecialchars(($siteBasePath ?? '') . '/panier', ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>"><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"><button class="shop-primary" type="submit">Ajouter au panier</button></form>
                        <form method="post" action="<?= htmlspecialchars(($siteBasePath ?? '') . '/favoris', ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>"><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"><button class="shop-remove" type="submit">Retirer des favoris</button></form>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
</body>
</html>
