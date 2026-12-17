<!DOCTYPE html>
<html lang="fr">

<head>

    <?php
    $homeScriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/public/index.php'));
    $homeScriptDirectory = strrpos($homeScriptPath, '/') === false ? '' : substr($homeScriptPath, 0, strrpos($homeScriptPath, '/'));
    $homeProjectPath = str_ends_with($homeScriptDirectory, '/public') ? substr($homeScriptDirectory, 0, -7) : $homeScriptDirectory;
    $homeProjectPath = rtrim($homeProjectPath, '/');
    ?>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>Accueil - Star Sneakers</title>
    <link rel="stylesheet" href="style/style.css?v=2">
    <link rel="stylesheet" href="<?= htmlspecialchars($homeProjectPath . '/style/home.css', ENT_QUOTES, 'UTF-8') ?>">
    <script src="js/home-teams.js?v=3" defer></script>

</head>
<body>

    <?php
    $skipSiteStylesheet = true;
    require __DIR__ . '/layouts/header.php';
    ?>
    <link rel="stylesheet" href="style/home-sections.css?v=5">
    <link rel="stylesheet" href="style/home-background.css?v=<?= filemtime(__DIR__ . '/../public/style/home-background.css') ?>">

    <section class="hero-accueil" aria-labelledby="titre-accueil">
        <div class="contenu-hero">
            <p class="hero-kicker">L'esprit du basket <span aria-hidden="true">/</span> La culture sneaker</p>
            <h1 id="titre-accueil">Bienvenue dans<br><span>l'univers Star Sneakers</span></h1>
            <p class="hero-intro">
                Découvre les paires, les joueurs et les histoires qui inspirent notre collection.
            </p>

            <?php if (isset($_SESSION['user_id'])): ?>
                <p class="hero-greeting">
                    Bonjour,
                    <?= htmlspecialchars(
                        (string) ($_SESSION['first_name'] ?? ''),
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    ) ?>
                </p>
            <?php endif; ?>

            <a class="hero-cta" href="?page=allCatalog">
                Explorer la collection <span aria-hidden="true">&#8594;</span>
            </a>
        </div>
    </section>

    <?php $homeEscape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
    <main class="home-discover">
        <section class="home-section" aria-labelledby="home-teams-title">
            <div class="home-section-heading"><div><h2 id="home-teams-title">Explorez par équipe</h2><p>Retrouvez les sneakers de collection de vos équipes préférées.</p></div>
                <?php if (count($teams) > 1): ?><div class="home-carousel-controls"><button type="button" data-team-prev aria-label="Équipes précédentes" aria-controls="home-teams">&#8592;</button><button type="button" data-team-next aria-label="Équipes suivantes" aria-controls="home-teams">&#8594;</button></div><?php endif; ?>
            </div>
            <?php if ($teams === []): ?><p>Aucune équipe disponible pour le moment.</p><?php else: ?>
            <div class="home-teams" id="home-teams" tabindex="0" aria-label="Équipes disponibles">
                <?php foreach ($teams as $team): ?><a class="home-team" href="?page=allCatalog&amp;category=sneakers&amp;search=<?= rawurlencode($team['name']) ?>">
                    <?php if (!empty($team['image'])): ?><img src="<?= $homeEscape($team['image']) ?>" alt="" loading="lazy" decoding="async"><?php endif; ?><span><?= $homeEscape($team['name']) ?></span></a><?php endforeach; ?>
            </div><?php endif; ?>
        </section>
        <section class="home-section" aria-labelledby="home-featured-title">
            <div class="home-section-heading"><div><h2 id="home-featured-title">Sneakers à la une</h2></div><a class="home-text-link" href="?page=allCatalog">Voir toute la collection &#8594;</a></div>
            <?php if ($featuredSneakers === []): ?><p>Aucune sneaker disponible pour le moment.</p><?php else: ?><div class="home-product-grid">
            <?php foreach ($featuredSneakers as $product):
                $favorite = (bool) $product['favorite'];
                $playerName = trim(($product['first_name'] ?? '') . ' ' . ($product['last_name'] ?? ''));
            ?>
                <article class="home-product">
                    <a class="home-product-link" href="?page=sneakerDetail&amp;id=<?= (int) $product['id'] ?>">
                        <div class="home-product-photo">
                            <?php if ($product['image']): ?>
                                <img src="<?= $homeEscape($product['image']) ?>" alt="" loading="lazy" decoding="async">
                            <?php endif; ?>
                        </div>
                        <h3><?= $homeEscape($product['name']) ?></h3>
                        <p><?= $homeEscape(implode(' · ', array_filter([$playerName, $product['team_name']]))) ?></p>
                        <strong><?= number_format((float) $product['price'], 2, ',', ' ') ?> €</strong>
                        <?php if ((int) $product['stock'] < 1): ?><small>Indisponible</small><?php endif; ?>
                    </a>
                    <form class="home-favorite" method="post" action="<?= htmlspecialchars(($siteBasePath ?? '') . '/favoris', ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="csrf_token" value="<?= $homeEscape($csrfToken) ?>">
                        <input type="hidden" name="action" value="<?= $favorite ? 'remove' : 'add' ?>">
                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                        <button type="submit" aria-label="Favori pour <?= $homeEscape($product['name']) ?>" aria-pressed="<?= $favorite ? 'true' : 'false' ?>"><?= $favorite ? '♥' : '♡' ?></button>
                    </form>
                    <p class="home-feedback" role="status"></p>
                </article>
            <?php endforeach; ?>
            </div><?php endif; ?>
        </section>
        <section class="home-section home-players" aria-labelledby="home-players-title">
            <div class="home-section-heading"><h2 id="home-players-title">Les joueurs</h2></div>
            <?php if ($featuredPlayers === []): ?><p>Aucun joueur associé à une sneaker disponible pour le moment.</p><?php else: ?><div class="home-player-grid"><?php foreach ($featuredPlayers as $player): $playerName = trim($player['first_name'] . ' ' . $player['last_name']); $playerImage = $player['image_pub'] ?: $player['image']; ?><a class="home-player" href="?page=sneakersbyplayer&amp;id=<?= (int) $player['id'] ?>"><?php if ($playerImage): ?><img src="<?= $homeEscape($playerImage) ?>" alt="" loading="lazy" decoding="async"><?php endif; ?><span><small><?= $homeEscape($player['team_name'] ?? 'Star Sneakers') ?></small><strong><?= $homeEscape($playerName) ?></strong><span>Voir ses sneakers &#8594;</span></span></a><?php endforeach; ?></div><?php endif; ?>
        </section>
        <section class="home-section home-auth" aria-labelledby="home-auth-title">
            <img src="images/teams/image-authenticit%C3%A9.png" alt="" loading="lazy" decoding="async">
            <div>
                <h2 id="home-auth-title">Faites authentifier vos sneakers</h2>
                <p>Un expert examine votre paire. Si son authenticité est confirmée, retrouvez son certificat dans votre espace client.</p>
                <a class="home-primary" href="?page=expertiseRequest">Demander une expertise</a>
            </div>
        </section>
        <section class="home-reassurance" aria-label="Nos services"><div><span aria-hidden="true">&#10022;</span> Expertise des sneakers</div><div><span aria-hidden="true">&#10022;</span> Certificats d'authenticité</div><div><span aria-hidden="true">&#10022;</span> Sneakers de collection</div><div><span aria-hidden="true">&#10022;</span> Service client</div></section>
        <section class="home-section home-reviews" aria-labelledby="home-reviews-title">
            <div class="home-section-heading">
                <div>
                    <h2 id="home-reviews-title">Les avis de nos clients</h2>
                    <p>Des retours laissés après une commande validée.</p>
                </div>
            </div>
            <?php if ($customerReviews === []): ?>
                <p class="home-reviews-empty">Les avis clients apparaîtront ici après validation de leur commande.</p>
            <?php else: ?>
                <div class="home-review-grid">
                    <?php foreach ($customerReviews as $review): ?>
                        <?php
                        $reviewRating = (int) $review['rating'];
                        $reviewTimestamp = strtotime((string) $review['date']);
                        $reviewDate = $reviewTimestamp === false ? '' : date('Y-m-d', $reviewTimestamp);
                        $reviewDateLabel = $reviewTimestamp === false ? '' : date('d/m/Y', $reviewTimestamp);
                        ?>
                        <article class="home-review-card">
                            <p class="home-review-stars" aria-label="Note <?= $reviewRating ?> sur 5" title="Note <?= $reviewRating ?> sur 5"><?= str_repeat('★', $reviewRating) . str_repeat('☆', 5 - $reviewRating) ?></p>
                            <p class="home-review-comment"><?= nl2br($homeEscape($review['comment']), false) ?></p>
                            <footer class="home-review-meta">
                                <span>Client vérifié</span>
                                <?php if ($reviewDate !== ''): ?><time datetime="<?= $homeEscape($reviewDate) ?>"><?= $homeEscape($reviewDateLabel) ?></time><?php endif; ?>
                            </footer>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
    <footer class="home-footer"><div class="home-footer-grid"><div><a href="?page=home"><img src="images/starsneakers/logo-star-sneakers.png?v=2" alt="Star Sneakers" loading="lazy"></a><p>L'esprit du basket, la culture sneaker.</p></div><div><h2>Navigation</h2><a href="?page=home">Accueil</a><a href="?page=allCatalog">Catalogue</a><a href="?page=about">À propos</a></div><div><h2>Services</h2><a href="?page=expertiseRequest">Demander une expertise</a><a href="?page=expertiseTracking">Mes expertises</a><a href="?page=messagerie">Messagerie</a></div><div><h2>Informations</h2><a href="?page=contact">Contact</a><a href="?page=legalnotice">Mentions légales</a></div></div><p class="home-copyright">&copy; <?= date('Y') ?> Star Sneakers. Tous droits réservés.</p></footer>

</body>

</html>

