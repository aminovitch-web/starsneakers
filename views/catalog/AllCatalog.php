<?php require __DIR__ . '/../layouts/header.php'; ?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catalogue Star Sneakers</title>
    <link rel="stylesheet" href="style/carrousels.css">
    <script src="js/carroussel.js" defer></script>
    <style>
        .all-catalog { padding: 1rem 0 3rem; }
        .catalog-section { margin: 2rem auto 3rem; }
        .catalog-section > h1, .catalog-section > h2, .catalog-section > p { width: min(1100px, 92%); margin-left: auto; margin-right: auto; }
        .catalog-section .carousel-card { color: inherit; text-align: center; text-decoration: none; }
        .catalog-section .carousel-card a { color: inherit; text-decoration: none; }
        .catalog-section .carousel-card h3 { margin: .75rem 0 0; font-size: 1rem; }
        .catalog-section .carousel-card img { height: 170px; }
    </style>
</head>
<body>
<main class="all-catalog">
    <h1 class="catalog-section" style="width:min(1100px,92%);margin:2rem auto 0">Catalogue Star Sneakers</h1>

    <section class="catalog-section" aria-labelledby="teams-title">
        <h2 id="teams-title">Équipes</h2>
        <p>Sélectionnez une équipe pour voir ses joueurs.</p>
        <div class="carousel">
            <button class="bouton-carousel" type="button" onclick="defiler('catalog-teams', -1)" aria-label="Défiler les équipes vers la gauche">&#10094;</button>
            <div class="carousel-track" id="catalog-teams">
                <?php if (empty($teams)): ?>
                    <p>Aucune équipe disponible.</p>
                <?php else: ?>
                    <?php foreach ($teams as $team): ?>
                        <a class="carousel-card" href="?page=teamPlayers&amp;id=<?= (int) $team['id'] ?>">
                            <img src="<?= htmlspecialchars($team['image'], ENT_QUOTES, 'UTF-8') ?>" alt="Logo des <?= htmlspecialchars($team['name'], ENT_QUOTES, 'UTF-8') ?>">
                            <h3><?= htmlspecialchars($team['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <button class="bouton-carousel" type="button" onclick="defiler('catalog-teams', 1)" aria-label="Défiler les équipes vers la droite">&#10095;</button>
        </div>
    </section>

    <section class="catalog-section" aria-labelledby="players-title">
        <h2 id="players-title">Joueurs</h2>
        <p>Sélectionnez un joueur pour voir ses sneakers.</p>
        <div class="carousel">
            <button class="bouton-carousel" type="button" onclick="defiler('catalog-players', -1)" aria-label="Défiler les joueurs vers la gauche">&#10094;</button>
            <div class="carousel-track" id="catalog-players">
                <?php if (empty($players)): ?>
                    <p>Aucun joueur disponible.</p>
                <?php else: ?>
                    <?php foreach ($players as $player): ?>
                        <?php $playerName = $player['first_name'] . ' ' . $player['last_name']; ?>
                        <a class="carousel-card" href="?page=sneakersbyplayer&amp;id=<?= (int) $player['id'] ?>">
                            <img src="<?= htmlspecialchars($player['image'], ENT_QUOTES, 'UTF-8') ?>" alt="Portrait de <?= htmlspecialchars($playerName, ENT_QUOTES, 'UTF-8') ?>">
                            <h3><?= htmlspecialchars($playerName, ENT_QUOTES, 'UTF-8') ?></h3>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <button class="bouton-carousel" type="button" onclick="defiler('catalog-players', 1)" aria-label="Défiler les joueurs vers la droite">&#10095;</button>
        </div>
    </section>

    <section class="catalog-section" aria-labelledby="sneakers-title">
        <h2 id="sneakers-title">Sneakers</h2>
        <div class="carousel">
            <button class="bouton-carousel" type="button" onclick="defiler('catalog-sneakers', -1)" aria-label="Défiler les sneakers vers la gauche">&#10094;</button>
            <div class="carousel-track" id="catalog-sneakers">
                <?php if (empty($sneakers)): ?>
                    <p>Aucune sneaker disponible.</p>
                <?php else: ?>
                    <?php foreach ($sneakers as $sneaker): ?>
                        <article class="carousel-card">
                            <a href="?page=sneakerDetail&amp;id=<?= (int) $sneaker['id'] ?>">
                                <img src="<?= htmlspecialchars($sneaker['image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($sneaker['name'], ENT_QUOTES, 'UTF-8') ?>">
                                <h3><?= htmlspecialchars($sneaker['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                            </a>
                            <?php $productId = (int) $sneaker['id']; require __DIR__ . '/../components/catalog/productActions.php'; ?>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <button class="bouton-carousel" type="button" onclick="defiler('catalog-sneakers', 1)" aria-label="Défiler les sneakers vers la droite">&#10095;</button>
        </div>
    </section>
</main>
</body>
</html>
