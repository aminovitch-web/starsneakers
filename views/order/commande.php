<?php require __DIR__ . '/../layouts/header.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commande</title>
    <style>
        .shop-page { width: min(900px, 92%); margin: 2rem auto; }
        .order-list { display: grid; gap: .75rem; padding: 0; list-style: none; }
        .order-item { display: flex; justify-content: space-between; gap: 1rem; padding: .85rem; border: 1px solid #ddd; border-radius: 8px; }
        .order-form { display: grid; gap: .75rem; max-width: 560px; margin: 1.5rem 0; }
        .order-form textarea { min-height: 90px; padding: .65rem; }
        .order-form button { justify-self: start; padding: .65rem 1rem; cursor: pointer; }
        .order-total { text-align: right; font-size: 1.2rem; font-weight: 700; }
    </style>
</head>
<body>
<main class="shop-page">
    <h1><?= $createdOrder !== null ? 'Commande enregistrée' : 'Préparer ma commande' ?></h1>
    <?php if ($error !== ''): ?><p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

    <?php if ($createdOrder !== null): ?>
        <?php $createdOrderStatusLabel = $createdOrder['status'] === 'paid' ? 'Validée' : 'En attente de validation'; ?>
        <p>Votre commande <strong><?= htmlspecialchars($createdOrder['order_number'], ENT_QUOTES, 'UTF-8') ?></strong> est enregistrée : <?= htmlspecialchars($createdOrderStatusLabel, ENT_QUOTES, 'UTF-8') ?>.</p>
        <p>Adresse de livraison : <?= htmlspecialchars($createdOrder['shipping_address'], ENT_QUOTES, 'UTF-8') ?></p>
        <ul class="order-list">
            <?php foreach ($orderProducts as $product): ?>
                <li class="order-item">
                    <span><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?> × <?= (int) $product['quantity'] ?></span>
                    <span><?= number_format((float) $product['line_total'], 2, ',', ' ') ?> €</span>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="order-total">Total : <?= number_format((float) $createdOrder['total_amount'], 2, ',', ' ') ?> €</p>
        <?php if ($createdOrder['status'] === 'paid' && $createdOrder['review_id'] === null): ?>
            <p><a href="?page=review&amp;id=<?= (int) $createdOrder['id'] ?>">Laisser un avis sur cette commande</a></p>
        <?php elseif ($createdOrder['status'] === 'paid' && $createdOrder['review_id'] !== null): ?>
            <p><a href="?page=review&amp;id=<?= (int) $createdOrder['id'] ?>">Voir mon avis</a></p>
        <?php else: ?>
            <p>Vous pourrez laisser un avis après validation de votre commande.</p>
        <?php endif; ?>
        <p><a href="?page=commande">Voir toutes mes commandes</a> · <a href="?page=sneakers">Retour au catalogue</a></p>
    <?php elseif ($products === []): ?>
        <p>Votre panier est vide. <a href="?page=sneakers">Choisissez des sneakers</a> avant de préparer une commande.</p>
    <?php else: ?>
        <?php $orderTotal = 0.0; ?>
        <h2>Récapitulatif</h2>
        <ul class="order-list">
            <?php foreach ($products as $product): ?>
                <?php $orderTotal += (float) $product['line_total']; ?>
                <li class="order-item">
                    <span><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?> × <?= (int) $product['quantity'] ?></span>
                    <span><?= number_format((float) $product['line_total'], 2, ',', ' ') ?> €</span>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="order-total">Total : <?= number_format($orderTotal, 2, ',', ' ') ?> €</p>
        <form class="order-form" method="post" action="<?= htmlspecialchars(($siteBasePath ?? '') . '/mes-commandes', ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <label for="shipping_address">Adresse de livraison</label>
            <textarea id="shipping_address" name="shipping_address" maxlength="255" required></textarea>
            <button type="submit">Confirmer la commande</button>
        </form>
    <?php endif; ?>

    <?php if ($createdOrder === null && $orders !== []): ?>
        <section aria-labelledby="orders-title">
            <h2 id="orders-title">Mes commandes précédentes</h2>
            <ul class="order-list">
                <?php foreach ($orders as $order): ?>
                    <li class="order-item">
                        <a href="?page=commande&amp;id=<?= (int) $order['id'] ?>"><?= htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8') ?></a>
                        <span>
                            <?= $order['status'] === 'paid' ? 'Validée' : 'En attente de validation' ?> — <?= number_format((float) $order['total_amount'], 2, ',', ' ') ?> €
                            <?php if ($order['status'] === 'paid' && $order['review_id'] === null): ?>
                                · <a href="?page=review&amp;id=<?= (int) $order['id'] ?>">Laisser un avis</a>
                            <?php elseif ($order['status'] === 'paid' && $order['review_id'] !== null): ?>
                                · <a href="?page=review&amp;id=<?= (int) $order['id'] ?>">Voir l’avis</a>
                            <?php else: ?>
                                · Avis disponible après validation
                            <?php endif; ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
