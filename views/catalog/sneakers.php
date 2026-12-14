<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sneakers</title>
    <link rel="stylesheet" href="style/carrousels.css">
    <script src="js/carroussel.js" defer></script>
    <script src="js/catalogSearch.js" defer></script>
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="sneakers-page">
    <h1>Sneakers</h1>
    <?php require __DIR__ . '/../layouts/SearchbarSneakers.php'; ?>

    <div class="carousel sneakers-carousel">
        <button class="bouton-carousel" type="button" onclick="defiler('catalog-sneakers', -1)" aria-label="Défiler vers la gauche">&#10094;</button>
        <div class="carousel-track" id="catalog-sneakers">
            <?php if (empty($sneakers)): ?>
                <p>Aucune sneaker disponible.</p>
            <?php else: ?>
                <?php foreach ($sneakers as $sneaker): ?>
                    <article class="carousel-card sneaker-card">
                        <a href="?page=sneakerDetail&amp;id=<?= (int) $sneaker['id'] ?>">
                            <img src="<?= htmlspecialchars($sneaker['image'], ENT_QUOTES, 'UTF-8') ?>"
                                 alt="<?= htmlspecialchars($sneaker['name'], ENT_QUOTES, 'UTF-8') ?>">
                            <h3><?= htmlspecialchars($sneaker['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                        </a>
                        <?php $productId = (int) $sneaker['id']; require __DIR__ . '/../components/catalog/productActions.php'; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <button class="bouton-carousel" type="button" onclick="defiler('catalog-sneakers', 1)" aria-label="Défiler vers la droite">&#10095;</button>
    </div>
</main>
</body>
</html>
