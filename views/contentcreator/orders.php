<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Valider les commandes — Star Sneakers</title>
    <link rel="stylesheet" href="style/order-validation.css">
</head>
<body>
<main class="creator-orders">
    <header class="creator-orders-heading">
        <p class="creator-orders-eyebrow">Espace créateur de contenu</p>
        <h1>Valider les commandes</h1>
        <p>Consulte les commandes en attente et confirme leur prise en charge.</p>
    </header>

    <?php if ($successMessage !== ''): ?>
        <p class="creator-orders-message creator-orders-success" role="status"><?= $escape($successMessage) ?></p>
    <?php endif; ?>
    <?php if ($errorMessage !== ''): ?>
        <p class="creator-orders-message creator-orders-error" role="alert"><?= $escape($errorMessage) ?></p>
    <?php endif; ?>

    <?php if ($orders === []): ?>
        <p class="creator-orders-empty">Aucune commande n’attend de validation.</p>
    <?php else: ?>
        <div class="creator-orders-list">
            <?php foreach ($orders as $order): ?>
                <?php
                $orderTimestamp = strtotime((string) $order['order_date']);
                $orderDateLabel = $orderTimestamp === false ? (string) $order['order_date'] : date('d/m/Y à H:i', $orderTimestamp);
                ?>
                <article class="creator-order-card">
                    <div class="creator-order-topline">
                        <div>
                            <p class="creator-order-eyebrow">Commande du <?= $escape($orderDateLabel) ?></p>
                            <h2><?= $escape($order['order_number']) ?></h2>
                        </div>
                        <span class="creator-order-status">En attente</span>
                    </div>

                    <dl class="creator-order-customer">
                        <div><dt>Client</dt><dd><?= $escape($order['customer_name']) ?></dd></div>
                        <?php if ($order['customer_email'] !== ''): ?>
                            <div><dt>Courriel</dt><dd><a href="mailto:<?= $escape($order['customer_email']) ?>"><?= $escape($order['customer_email']) ?></a></dd></div>
                        <?php endif; ?>
                        <div><dt>Adresse indiquée</dt><dd><?= $escape($order['shipping_address']) ?></dd></div>
                    </dl>

                    <ul class="creator-order-items">
                        <?php foreach ($order['items'] as $item): ?>
                            <li>
                                <span><?= $escape($item['name']) ?> × <?= (int) $item['quantity'] ?></span>
                                <span><?= number_format((float) $item['line_total'], 2, ',', ' ') ?> €</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <div class="creator-order-actions">
                        <strong>Total : <?= number_format((float) $order['total_amount'], 2, ',', ' ') ?> €</strong>
                        <form method="post" action="?page=creatorOrders">
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                            <input type="hidden" name="action" value="validate">
                            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                            <button type="submit">Valider la commande</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
</body>
</html>
