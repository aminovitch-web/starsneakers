<?php require __DIR__ . '/../layouts/header.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes favoris</title>
    <link rel="stylesheet" href="style/style.css">
    <style>
        .shop-page { width: min(1050px, 92%); margin: 2rem auto; }
        .shop-list { display: grid; gap: 1rem; }
        .shop-item { display: grid; grid-template-columns: 130px 1fr; gap: 1rem; align-items: center; padding: 1rem; border: 1px solid #ddd; border-radius: 12px; }
        .shop-item img { width: 130px; height: 110px; object-fit: contain; }
        .shop-item h2 { margin: 0 0 .5rem; font-size: 1.15rem; }
        .shop-actions, .product-actions { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .75rem; }
        .shop-actions form, .product-actions form { margin: 0; }
        .shop-page button { padding: .55rem .85rem; cursor: pointer; }
        .shop-message { padding: .75rem; background: #f0f7f0; border-radius: 8px; }
        @media (max-width: 560px) { .shop-item { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<main class="shop-page">
    <h1>Mes favoris</h1>
    <?php if ($notice !== ''): ?><p class="shop-message" role="status"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

    <?php if ($products === []): ?>
        <p>Vous n’avez pas encore ajouté de produit à vos favoris.</p>
        <p><a href="?page=sneakers">Découvrir les sneakers</a></p>
    <?php else: ?>
        <section class="shop-list" aria-label="Produits favoris">
            <?php foreach ($products as $product): ?>
                <article class="shop-item">
                    <a href="?page=sneakerDetail&amp;id=<?= (int) $product['id'] ?>">
                        <img src="<?= htmlspecialchars($product['image'] ?? '', ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>">
                    </a>
                    <div>
                        <h2><a href="?page=sneakerDetail&amp;id=<?= (int) $product['id'] ?>"><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></a></h2>
                        <p><?= number_format((float) $product['price'], 2, ',', ' ') ?> €</p>
                        <div class="shop-actions">
                            <form method="post" action="?page=cart">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                <button type="submit">Ajouter au panier</button>
                            </form>
                            <form method="post" action="?page=wishlist">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                <button type="submit">Retirer des favoris</button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
