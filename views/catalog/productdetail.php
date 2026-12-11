<?php require __DIR__ . '/../layouts/header.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détail de la sneaker</title>
</head>
<body>
    <?php if ($sneaker === null): ?>
        <h1>Sneaker introuvable</h1>
    <?php else: ?>
        <h1><?= htmlspecialchars($sneaker['name'], ENT_QUOTES, 'UTF-8') ?></h1>

        <img
            src="<?= htmlspecialchars($sneaker['image'], ENT_QUOTES, 'UTF-8') ?>"
            alt="<?= htmlspecialchars($sneaker['name'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <p><?= htmlspecialchars($sneaker['description'], ENT_QUOTES, 'UTF-8') ?></p>
        <p>Prix : <?= htmlspecialchars((string) $sneaker['price'], ENT_QUOTES, 'UTF-8') ?> €</p>
        <?php $productId = (int) $sneaker['id']; require __DIR__ . '/../components/catalog/productActions.php'; ?>
    <?php endif; ?>
</body>
</html>
