<?php $catalogResultCount = count($teams) + count($players) + count($sneakers); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catalogue Star Sneakers</title>
    <link rel="stylesheet" href="style/carrousels.css">
    <link rel="stylesheet" href="style/home-sections.css?v=4">
    <script src="js/carroussel.js" defer></script>
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="all-catalog">
    <h1 class="catalog-section" style="width:min(1100px,92%);margin:2rem auto 0">Catalogue Star Sneakers</h1>

    <div class="catalog-search">
        <form id="catalog-search-form" method="get" role="search">
            <input type="hidden" name="page" value="allCatalog">
            <?php require __DIR__ . '/../layouts/catalogFilter.php'; ?>
            <label for="catalog-search-input">Rechercher un joueur, une équipe ou une sneaker</label>
            <div style="display:flex;gap:.5rem">
                <input type="search" id="catalog-search-input" name="search" value="<?= htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8') ?>" placeholder="Exemple : Lakers, Jordan, Nike…" autocomplete="off">
                <button type="submit">Filtrer</button>
            </div>
        </form>
    </div>
    <?php if ($searchTerm !== '' || $selectedCategory !== 'all'): ?>
        <p class="catalog-search-status" aria-live="polite">
            <?= $catalogResultCount ?> résultat(s) trouvé(s).
        </p>
    <?php endif; ?>

    <?php if (in_array($selectedCategory, ['all', 'teams'], true)): ?>
    <section class="catalog-section" data-catalog-category="teams" aria-labelledby="teams-title">
        <h2 id="teams-title">Équipes</h2>
        <p>Sélectionnez une équipe pour voir ses joueurs.</p>
        <div class="carousel">
            <button class="bouton-carousel" type="button" onclick="defiler('catalog-teams', -1)" aria-label="Défiler les équipes vers la gauche">&#10094;</button>
            <div class="carousel-track" id="catalog-teams">
                <?php if (empty($teams)): ?>
                    <p><?= $searchTerm === '' ? 'Aucune équipe disponible.' : 'Aucune équipe ne correspond à la recherche.' ?></p>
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
    <?php endif; ?>

    <?php if (in_array($selectedCategory, ['all', 'players'], true)): ?>
    <section class="catalog-section" data-catalog-category="players" aria-labelledby="players-title">
        <h2 id="players-title">Joueurs</h2>
        <p>Sélectionnez un joueur pour voir ses sneakers.</p>
        <div class="carousel">
            <button class="bouton-carousel" type="button" onclick="defiler('catalog-players', -1)" aria-label="Défiler les joueurs vers la gauche">&#10094;</button>
            <div class="carousel-track" id="catalog-players">
                <?php if (empty($players)): ?>
                    <p><?= $searchTerm === '' ? 'Aucun joueur disponible.' : 'Aucun joueur ne correspond à la recherche.' ?></p>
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
    <?php endif; ?>

    <?php if (in_array($selectedCategory, ['all', 'sneakers'], true)): ?>
    <section class="catalog-section" data-catalog-category="sneakers" aria-labelledby="sneakers-title">
        <h2 id="sneakers-title">Sneakers</h2>
        <div class="carousel">
            <button class="bouton-carousel" type="button" onclick="defiler('catalog-sneakers', -1)" aria-label="Défiler les sneakers vers la gauche">&#10094;</button>
            <div class="carousel-track" id="catalog-sneakers">
                <?php if (empty($sneakers)): ?>
                    <p><?= $searchTerm === '' ? 'Aucune sneaker disponible.' : 'Aucune sneaker ne correspond à la recherche.' ?></p>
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
    <?php endif; ?>

</main>

<footer class="home-footer"><div class="home-footer-grid"><div><a href="?page=home"><img src="images/starsneakers/logo-star-sneakers.png?v=2" alt="Star Sneakers" loading="lazy"></a><p>L'esprit du basket, la culture sneaker.</p></div><div><h2>Navigation</h2><a href="?page=home">Accueil</a><a href="?page=allCatalog">Catalogue</a><a href="?page=about">À propos</a></div><div><h2>Services</h2><a href="?page=expertiseRequest">Demander une expertise</a><a href="?page=expertiseTracking">Mes expertises</a><a href="?page=messagerie">Messagerie</a></div><div><h2>Informations</h2><a href="?page=contact">Contact</a><a href="?page=legalnotice">Mentions légales</a></div></div><p class="home-copyright">&copy; <?= date('Y') ?> Star Sneakers. Tous droits réservés.</p></footer>

</body>
</html>
