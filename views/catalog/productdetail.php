<?php
$conditionLabels = [
    'excellent' => 'Excellent',
    'good' => 'Bon état',
    'used' => 'État d’usage',
];
$productCondition = $conditionLabels[$sneaker['condition'] ?? ''] ?? 'Non renseigné';
$playerName = trim(($sneaker['player_first_name'] ?? '') . ' ' . ($sneaker['player_last_name'] ?? ''));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <base href="<?= htmlspecialchars(getApplicationBasePath(), ENT_QUOTES, 'UTF-8') ?>/">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $sneaker !== null ? htmlspecialchars($sneaker['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ' — Star Sneakers' : 'Sneaker introuvable — Star Sneakers' ?></title>
    <link rel="stylesheet" href="<?= htmlspecialchars(getApplicationBasePath(), ENT_QUOTES, 'UTF-8') ?>/style/productdetail.css">
</head>
<body class="product-detail-body">
<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="product-detail-page">
    <nav class="product-breadcrumb" aria-label="Fil d’Ariane">
        <a href="?page=allCatalog">Catalogue</a>
        <span aria-hidden="true">/</span>
        <a href="?page=sneakers">Sneakers</a>
        <?php if ($sneaker !== null): ?>
            <span aria-hidden="true">/</span>
            <span aria-current="page"><?= htmlspecialchars($sneaker['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
        <?php endif; ?>
    </nav>

    <?php if ($sneaker === null): ?>
        <section class="product-not-found" role="status">
            <p class="product-eyebrow">Star Sneakers · Catalogue</p>
            <h1>Sneaker introuvable</h1>
            <p>Cette paire n’est pas disponible dans le catalogue.</p>
            <a class="product-back-link" href="?page=allCatalog">Retour au catalogue</a>
        </section>
    <?php else: ?>
        <section class="product-hero" aria-labelledby="product-title">
            <figure class="product-image-panel">
                <img
                    src="<?= htmlspecialchars($sneaker['image'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                    alt="<?= htmlspecialchars($sneaker['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                >
                <figcaption>Collection Star Sneakers</figcaption>
            </figure>

            <div class="product-summary">
                <p class="product-eyebrow">
                    <?= htmlspecialchars($sneaker['brand'] ?? 'Collection Star Sneakers', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                </p>
                <h1 id="product-title"><?= htmlspecialchars($sneaker['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>

                <p class="product-price">
                    <?= number_format((float) ($sneaker['price'] ?? 0), 2, ',', ' ') ?> <span>€</span>
                </p>

                <?php if ($playerName !== ''): ?>
                    <a class="product-player" href="?page=sneakersbyplayer&amp;id=<?= (int) $sneaker['player_id'] ?>">
                        <?php if (!empty($sneaker['player_image'])): ?>
                            <img src="<?= htmlspecialchars($sneaker['player_image'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="" loading="lazy">
                        <?php endif; ?>
                        <span>
                            <small>Associée à</small>
                            <strong><?= htmlspecialchars($playerName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
                            <?php if (!empty($sneaker['team_name'])): ?>
                                <small><?= htmlspecialchars($sneaker['team_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></small>
                            <?php endif; ?>
                        </span>
                        <span class="player-link-arrow" aria-hidden="true">&#8594;</span>
                    </a>
                <?php endif; ?>

                <p class="product-stock <?= (int) ($sneaker['stock'] ?? 0) > 0 ? 'is-available' : 'is-unavailable' ?>">
                    <span aria-hidden="true"></span>
                    <?= (int) ($sneaker['stock'] ?? 0) > 0 ? 'Disponible' : 'Indisponible' ?>
                </p>

                <div class="product-actions-wrap">
                    <?php $productId = (int) $sneaker['id']; require __DIR__ . '/../components/catalog/productActions.php'; ?>
                </div>

                <p class="product-trust-note">Une pièce de collection, présentée dans l’univers éditorial Star Sneakers.</p>
            </div>
        </section>

        <section class="product-details" aria-labelledby="product-details-title">
            <div class="product-details-heading">
                <p class="product-eyebrow">En savoir plus</p>
                <h2 id="product-details-title">Détails du produit</h2>
            </div>

            <div class="product-information">
                <details open>
                    <summary>Description</summary>
                    <div class="product-detail-copy">
                        <p><?= nl2br(htmlspecialchars($sneaker['description'] ?? 'Aucune description n’est disponible pour cette paire.', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?></p>
                    </div>
                </details>

                <details>
                    <summary>Authenticité</summary>
                    <div class="product-detail-copy">
                        <p>Star Sneakers propose un service d’expertise pour accompagner les collectionneurs dans leurs démarches de vérification.</p>
                        <a href="?page=expertiseRequest">En savoir plus sur l’expertise</a>
                    </div>
                </details>

                <details>
                    <summary>Livraison</summary>
                    <div class="product-detail-copy">
                        <p>Les modalités liées à votre commande sont précisées lors de l’étape de commande.</p>
                    </div>
                </details>
            </div>

            <dl class="product-specifications" aria-label="Caractéristiques de la sneaker">
                <div><dt>Marque</dt><dd><?= htmlspecialchars($sneaker['brand'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd></div>
                <div><dt>Pointure</dt><dd><?= htmlspecialchars($sneaker['size'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd></div>
                <div><dt>Couleur</dt><dd><?= htmlspecialchars($sneaker['color'] ?? '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd></div>
                <div><dt>État</dt><dd><?= htmlspecialchars($productCondition, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd></div>
            </dl>
        </section>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
</body>
</html>
