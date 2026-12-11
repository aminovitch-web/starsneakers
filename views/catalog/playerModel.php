<?php require __DIR__ . '/../layouts/header.php'; ?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $player ? 'Sneakers de ' . htmlspecialchars($player['first_name'] . ' ' . $player['last_name'], ENT_QUOTES, 'UTF-8') : 'Joueur introuvable' ?></title>
    <link rel="stylesheet" href="style/carrousels.css">
    <script src="js/carroussel.js" defer></script>
    <style>
        .player-page { margin: 2rem auto; }
        .player-heading { display: flex; align-items: center; gap: 1.25rem; margin-bottom: 2rem; }
        .player-heading img { width: 110px; height: 110px; object-fit: cover; border-radius: 50%; }
        .sneaker-card { flex-basis: clamp(240px, 34vw, 320px); color: inherit; }
        .sneaker-card a { color: inherit; text-decoration: none; }
        .sneaker-card img { height: 180px; }
        .sneaker-card h2 { margin: .5rem 0; font-size: 1.1rem; }
        .sneaker-price { font-weight: 700; margin: .5rem 0; }
    </style>
</head>
<body>
<main class="player-page">
    <?php if ($player === null): ?>
        <h1>Joueur introuvable</h1>
        <p><a href="?page=players">Retour aux joueurs</a></p>
    <?php else: ?>
        <header class="player-heading">
            <img src="<?= htmlspecialchars($player['image'], ENT_QUOTES, 'UTF-8') ?>"
                 alt="Portrait de <?= htmlspecialchars($player['first_name'] . ' ' . $player['last_name'], ENT_QUOTES, 'UTF-8') ?>">
            <h1>Sneakers de <?= htmlspecialchars($player['first_name'] . ' ' . $player['last_name'], ENT_QUOTES, 'UTF-8') ?></h1>
        </header>

        <?php if (empty($sneakers)): ?>
            <p>Aucune sneaker disponible pour ce joueur.</p>
        <?php else: ?>
            <div class="carousel">
                <button class="bouton-carousel" type="button" onclick="defiler('player-sneakers', -1)" aria-label="Défiler les sneakers vers la gauche">&#10094;</button>
                <div class="carousel-track" id="player-sneakers" aria-label="Sneakers du joueur">
                    <?php foreach ($sneakers as $sneaker): ?>
                        <article class="carousel-card sneaker-card">
                            <a href="?page=sneakerDetail&amp;id=<?= (int) $sneaker['id'] ?>">
                                <img src="<?= htmlspecialchars($sneaker['image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($sneaker['name'], ENT_QUOTES, 'UTF-8') ?>">
                                <h2><?= htmlspecialchars($sneaker['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                            </a>
                            <p class="sneaker-price">Prix : <?= htmlspecialchars((string) $sneaker['price'], ENT_QUOTES, 'UTF-8') ?> €</p>
                            <p><?= nl2br(htmlspecialchars($sneaker['description'] ?? '', ENT_QUOTES, 'UTF-8')) ?></p>
                            <?php $productId = (int) $sneaker['id']; require __DIR__ . '/../components/catalog/productActions.php'; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
                <button class="bouton-carousel" type="button" onclick="defiler('player-sneakers', 1)" aria-label="Défiler les sneakers vers la droite">&#10095;</button>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>
</body>
</html>
