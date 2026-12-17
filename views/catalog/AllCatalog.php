<?php
$catalogResultCount = count($teams) + count($players) + count($sneakers);
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$catalogBase = getApplicationBasePath();
$catalogImageUrl = static function ($path) use ($catalogBase): string {
    $path = trim((string) $path);

    if ($path === '' || preg_match('~^(?:[a-z][a-z0-9+.-]*:|//|/)~i', $path) === 1) {
        return $path;
    }

    return $catalogBase . '/' . ltrim($path, './');
};
$sneakerCount = count($sneakers);
$pageCount = max(1, (int) ceil($sneakerCount / 12));
$requestedPage = filter_var($_GET['p'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$currentPage = min($pageCount, $requestedPage === false ? 1 : $requestedPage);
$visibleSneakers = array_slice($sneakers, ($currentPage - 1) * 12, 12);
$pageUrl = static function (int $page) use ($catalogBase, $searchTerm, $selectedCategory): string {
    return $catalogBase . '/catalogue?' . http_build_query(['search' => $searchTerm, 'category' => $selectedCategory, 'p' => $page]) . '#sneakers-title';
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catalogue Star Sneakers</title>
    <link rel="stylesheet" href="<?= $escape($catalogBase) ?>/style/home-sections.css?v=5">
    <link rel="stylesheet" href="<?= $escape($catalogBase) ?>/style/catalogue.css?v=<?= filemtime(__DIR__ . '/../../public/style/catalogue.css') ?>">
    <script src="<?= $escape($catalogBase) ?>/js/home-teams.js?v=3" defer></script>
    <script src="<?= $escape($catalogBase) ?>/js/catalogue.js?v=<?= filemtime(__DIR__ . '/../../public/js/catalogue.js') ?>" defer></script>
</head>
<body class="catalogue-body">
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="all-catalog catalogue-page">
    <nav class="catalogue-breadcrumb" aria-label="Fil d’Ariane"><a href="<?= $escape($catalogBase) ?>/accueil">Accueil</a><span aria-hidden="true">/</span><span aria-current="page">Catalogue</span></nav>
    <h1>Explorez la collection</h1>
    <form class="catalogue-toolbar" method="get" action="<?= $escape($catalogBase) ?>/catalogue" role="search">
        <label class="catalogue-search"><span aria-hidden="true">⌕</span><span class="catalogue-visually-hidden">Rechercher un joueur, une équipe ou une sneaker</span><input type="search" name="search" value="<?= $escape($searchTerm) ?>" placeholder="Rechercher une sneaker, un joueur, une équipe…" autocomplete="off"></label>
        <div class="catalogue-filter"><span aria-hidden="true">☷</span><?php require __DIR__ . '/../layouts/catalogFilter.php'; ?></div>
        <button type="submit">Rechercher</button>
        <?php if ($searchTerm !== '' || $selectedCategory !== 'all'): ?><a href="<?= $escape($catalogBase) ?>/catalogue">Réinitialiser</a><?php endif; ?>
    </form>
    <?php if ($searchTerm !== '' || $selectedCategory !== 'all'): ?><p class="catalogue-results" role="status"><?= $catalogResultCount ?> résultat(s)<?= $searchTerm !== '' ? ' pour « ' . $escape($searchTerm) . ' »' : '' ?>.</p><?php endif; ?>

    <?php if (in_array($selectedCategory, ['all', 'teams'], true)): ?>
    <section class="catalogue-section" aria-labelledby="teams-title">
        <div class="home-section-heading"><h2 id="teams-title">Équipes</h2><div class="catalogue-controls"><button type="button" data-scroll="catalog-teams" data-direction="-1" aria-controls="catalog-teams" aria-label="Équipes précédentes">‹</button><button type="button" data-scroll="catalog-teams" data-direction="1" aria-controls="catalog-teams" aria-label="Équipes suivantes">›</button></div></div>
        <?php if ($teams === []): ?><p>Aucune équipe ne correspond à votre recherche.</p><?php else: ?>
        <div class="home-teams" id="catalog-teams" tabindex="0" aria-label="Équipes disponibles">
            <?php foreach ($teams as $team): ?><a class="home-team" href="<?= $escape($catalogBase) ?>/equipes/<?= (int) $team['id'] ?>/joueurs"><img src="<?= $escape($catalogImageUrl($team['image'])) ?>" alt="" loading="lazy"><span><?= $escape($team['name']) ?></span></a><?php endforeach; ?>
        </div><?php endif; ?>
    </section><?php endif; ?>

    <?php if (in_array($selectedCategory, ['all', 'players'], true)): ?>
    <section class="catalogue-section home-players catalogue-players" aria-labelledby="players-title">
        <div class="home-section-heading"><h2 id="players-title">Joueurs</h2><div class="catalogue-controls"><button type="button" data-scroll="catalog-players" data-direction="-1" aria-controls="catalog-players" aria-label="Joueurs précédents">‹</button><button type="button" data-scroll="catalog-players" data-direction="1" aria-controls="catalog-players" aria-label="Joueurs suivants">›</button></div></div>
        <?php if ($players === []): ?><p>Aucun joueur ne correspond à votre recherche.</p><?php else: ?>
        <div class="catalogue-player-track" id="catalog-players" tabindex="0" aria-label="Joueurs disponibles">
            <?php foreach ($players as $player): $playerName = trim($player['first_name'] . ' ' . $player['last_name']); ?><a class="catalogue-player" href="<?= $escape($catalogBase) ?>/joueurs/<?= (int) $player['id'] ?>/sneakers"><img src="<?= $escape($catalogImageUrl($player['image'])) ?>" alt="" loading="lazy"><span><?= $escape($playerName) ?></span></a><?php endforeach; ?>
        </div><?php endif; ?>
    </section><?php endif; ?>

    <?php if (in_array($selectedCategory, ['all', 'sneakers'], true)): ?>
    <section class="catalogue-section" aria-labelledby="sneakers-title">
        <div class="home-section-heading"><h2 id="sneakers-title">Sneakers</h2><span class="catalogue-count"><?= $sneakerCount ?> produit<?= $sneakerCount > 1 ? 's' : '' ?></span></div>
        <?php if ($sneakers === []): ?><p>Aucune sneaker ne correspond à votre recherche.</p><?php else: ?>
        <div class="home-product-grid catalogue-products">
            <?php foreach ($visibleSneakers as $sneaker): $favorite = (bool) $sneaker['favorite']; $playerName = trim(($sneaker['first_name'] ?? '') . ' ' . ($sneaker['last_name'] ?? '')); ?>
            <article class="home-product">
                <a class="home-product-link" href="<?= $escape($catalogBase) ?>/sneakers/<?= (int) $sneaker['id'] ?>"><div class="home-product-photo"><img src="<?= $escape($catalogImageUrl($sneaker['image'])) ?>" alt="" loading="lazy"></div><h3><?= $escape($sneaker['name']) ?></h3><p><?= $escape(implode(' · ', array_filter([$playerName, $sneaker['team_name']]))) ?></p><strong><?= number_format((float) $sneaker['price'], 2, ',', ' ') ?> €</strong></a>
                <form class="home-favorite" method="post" action="<?= $escape($catalogBase) ?>/favoris"><input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>"><input type="hidden" name="action" value="<?= $favorite ? 'remove' : 'add' ?>"><input type="hidden" name="product_id" value="<?= (int) $sneaker['id'] ?>"><button type="submit" aria-label="Favori pour <?= $escape($sneaker['name']) ?>" aria-pressed="<?= $favorite ? 'true' : 'false' ?>"><?= $favorite ? '♥' : '♡' ?></button></form>
                <p class="home-feedback" role="status"></p>
                <form class="catalogue-cart" method="post" action="<?= $escape($catalogBase) ?>/panier"><input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>"><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= (int) $sneaker['id'] ?>"><button type="submit">Ajouter au panier <span aria-hidden="true">→</span></button></form>
            </article><?php endforeach; ?>
        </div>
        <?php if ($pageCount > 1): ?><nav class="catalogue-pagination" aria-label="Pages des sneakers"><span><?= ($currentPage - 1) * 12 + 1 ?>–<?= min($currentPage * 12, $sneakerCount) ?> sur <?= $sneakerCount ?></span><div><?php if ($currentPage > 1): ?><a href="<?= $escape($pageUrl($currentPage - 1)) ?>">Précédent</a><?php endif; ?><?php for ($i = 1; $i <= $pageCount; $i++): ?><a href="<?= $escape($pageUrl($i)) ?>" <?= $i === $currentPage ? 'aria-current="page"' : '' ?>><?= $i ?></a><?php endfor; ?><?php if ($currentPage < $pageCount): ?><a href="<?= $escape($pageUrl($currentPage + 1)) ?>">Suivant</a><?php endif; ?></div></nav><?php endif; ?>
        <?php endif; ?>
    </section><?php endif; ?>
</main>

<footer class="home-footer"><div class="home-footer-grid"><div><a href="?page=home"><img src="images/starsneakers/logo-star-sneakers.png?v=2" alt="Star Sneakers" loading="lazy"></a><p>L'esprit du basket, la culture sneaker.</p></div><div><h2>Navigation</h2><a href="?page=home">Accueil</a><a href="?page=allCatalog">Catalogue</a><a href="?page=about">À propos</a></div><div><h2>Services</h2><a href="?page=expertiseRequest">Demander une expertise</a><a href="?page=expertiseTracking">Mes expertises</a><a href="?page=messagerie">Messagerie</a></div><div><h2>Informations</h2><a href="?page=contact">Contact</a><a href="?page=legalnotice">Mentions légales</a></div></div><p class="home-copyright">&copy; <?= date('Y') ?> Star Sneakers. Tous droits réservés.</p></footer>
</body>
</html>
