<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>

<?php if (empty($sneakerdetail)): ?>
    <p>Sneaker introuvable.</p>
<?php else: ?>
   <?php foreach ($sneakerdetail as $sneaker): ?>
        <h1>Détail du Sneaker</h1>
        <img src="<?= htmlspecialchars($sneaker['image'], ENT_QUOTES, 'UTF-8') ?>" alt="Sneaker">
        <p>Nom: <?= htmlspecialchars($sneaker['name'], ENT_QUOTES, 'UTF-8') ?></p>
        <p>Description: <?= htmlspecialchars($sneaker['description'], ENT_QUOTES, 'UTF-8') ?></p>
        <p>Prix: <?= htmlspecialchars($sneaker['price'], ENT_QUOTES, 'UTF-8') ?> €</p>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>