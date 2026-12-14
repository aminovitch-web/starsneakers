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
        .all-catalog { color: #222; font-family: Arial, Helvetica, sans-serif; }
        .catalog-section { margin: 2rem auto 3rem; }
        .catalog-section > h1, .catalog-section > h2, .catalog-section > p { width: min(1100px, 92%); margin-left: auto; margin-right: auto; }
        .all-catalog .carousel { display: flex; align-items: center; gap: .75rem; width: min(1100px, 92%); margin: 1rem auto; }
        .all-catalog .carousel-track { display: flex; align-items: stretch; gap: 1rem; flex: 1; min-width: 0; overflow-x: auto; padding: .5rem; scroll-behavior: smooth; }
        .catalog-section .carousel-card { display: block; flex: 0 0 190px; overflow: hidden; padding: .75rem; border: 1px solid #ddd; border-radius: 10px; color: inherit; text-align: center; text-decoration: none; }
        .catalog-section .carousel-card a { color: inherit; text-decoration: none; }
        .catalog-section .carousel-card h3 { margin: .75rem 0 0; font-size: 1rem; }
        .catalog-section .carousel-card img { display: block; width: 100%; height: 170px; object-fit: contain; }
        .all-catalog .bouton-carousel { flex: 0 0 42px; height: 42px; border: 1px solid #aaa; border-radius: 50%; background: #fff; cursor: pointer; }
        .all-catalog .product-actions { justify-content: center; }
        .catalog-search { width: min(700px, 92%); margin: 1.5rem auto; }
        .catalog-search label { display: block; margin-bottom: .5rem; font-weight: bold; }
        .catalog-search input { box-sizing: border-box; min-width: 0; flex: 1; padding: .75rem; border: 1px solid #aaa; border-radius: 6px; font-size: 1rem; }
        .catalog-search select { box-sizing: border-box; width: 100%; margin-bottom: .75rem; padding: .75rem; border: 1px solid #aaa; border-radius: 6px; font-size: 1rem; background: #fff; }
        .catalog-search button { padding: .75rem 1rem; border: 0; border-radius: 6px; background: #222; color: #fff; cursor: pointer; }
        .catalog-search-status { width: min(700px, 92%); margin: -.5rem auto 1rem; }
        .catalog-section .carousel-card[hidden] { display: none; }
        @media (max-width: 600px) {
            .all-catalog .carousel { width: 96%; gap: .35rem; }
            .catalog-section .carousel-card { flex-basis: 155px; }
            .all-catalog .bouton-carousel { flex-basis: 32px; height: 32px; }
        }
    </style>
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="all-catalog">
    <h1 class="catalog-section" style="width:min(1100px,92%);margin:2rem auto 0">Catalogue Star Sneakers</h1>

    <div class="catalog-search">
        <form id="catalog-search-form" role="search">
            <?php require __DIR__ . '/../layouts/catalogFilter.php'; ?>
            <label for="catalog-search-input">Rechercher un joueur, une équipe ou une sneaker</label>
            <div style="display:flex;gap:.5rem">
                <input type="search" id="catalog-search-input" placeholder="Exemple : Lakers, Jordan, Nike…" autocomplete="off">
                <button type="submit">Rechercher</button>
            </div>
        </form>
    </div>
    <p class="catalog-search-status" id="catalog-search-status" aria-live="polite"></p>

    <section class="catalog-section" data-catalog-category="teams" aria-labelledby="teams-title">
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

    <section class="catalog-section" data-catalog-category="players" aria-labelledby="players-title">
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

    <section class="catalog-section" data-catalog-category="sneakers" aria-labelledby="sneakers-title">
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
<?php require __DIR__ . '/../layouts/searchbarCatalog.php'; ?>

</body>
</html>
