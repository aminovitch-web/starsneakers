<?php require __DIR__ . '/../layouts/header.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon panier</title>
    <style>
        .shop-page { width: min(1050px, 92%); margin: 2rem auto; }
        .shop-list { display: grid; gap: 1rem; }
        .shop-item { display: grid; grid-template-columns: 130px 1fr; gap: 1rem; align-items: center; padding: 1rem; border: 1px solid #ddd; border-radius: 12px; }
        .shop-item img { width: 130px; height: 110px; object-fit: contain; }
        .shop-item h2 { margin: 0 0 .5rem; font-size: 1.15rem; }
        .shop-actions { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; }
        .shop-actions form { margin: 0; }
        .shop-page button { padding: .55rem .85rem; cursor: pointer; }
        .shop-message { padding: .75rem; background: #f0f7f0; border-radius: 8px; }
        .cart-total { text-align: right; font-size: 1.25rem; font-weight: 700; }
        @media (max-width: 560px) { .shop-item { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<main class="shop-page">
    <h1>Mon panier</h1>
    <?php if ($notice !== ''): ?><p class="shop-message" role="status"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

    <?php if ($products === []): ?>
        <p>Votre panier est vide.</p>
        <p><a href="?page=sneakers">Découvrir les sneakers</a></p>
    <?php else: ?>
        <?php $cartTotal = 0.0; ?>
        <section class="shop-list" aria-label="Produits du panier">
            <?php foreach ($products as $product): ?>
                <?php $cartTotal += (float) $product['line_total']; ?>
                <article class="shop-item">
                    <a href="?page=sneakerDetail&amp;id=<?= (int) $product['product_id'] ?>">
                        <img src="<?= htmlspecialchars($product['image'] ?? '', ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>">
                    </a>
                    <div>
                        <h2><a href="?page=sneakerDetail&amp;id=<?= (int) $product['product_id'] ?>"><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></a></h2>
                        <p><?= number_format((float) $product['price'], 2, ',', ' ') ?> € l’unité — stock : <?= (int) $product['stock'] ?></p>
                        <p>Sous-total : <?= number_format((float) $product['line_total'], 2, ',', ' ') ?> €</p>
                        <div class="shop-actions">
                            <form method="post" action="?page=cart">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="line_id" value="<?= (int) $product['cart_line_id'] ?>">
                                <label>Quantité
                                    <input type="number" name="quantity" min="1" max="<?= (int) $product['stock'] ?>" value="<?= (int) $product['quantity'] ?>" required>
                                </label>
                                <button type="submit">Mettre à jour</button>
                            </form>
                            <form method="post" action="?page=cart">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="line_id" value="<?= (int) $product['cart_line_id'] ?>">
                                <button type="submit">Retirer</button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
        <p class="cart-total">Total : <?= number_format($cartTotal, 2, ',', ' ') ?> €</p>
        <p><a href="?page=commande">Continuer vers la commande</a></p>
    <?php endif; ?>
</main>
</body>
</html>
