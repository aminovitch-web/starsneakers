<!DOCTYPE html>
<html lang="fr">
<head>
    <base href="<?= htmlspecialchars(getApplicationBasePath(), ENT_QUOTES, 'UTF-8') ?>/">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $player ? 'Sneakers de ' . htmlspecialchars($player['first_name'] . ' ' . $player['last_name'], ENT_QUOTES, 'UTF-8') : 'Joueur introuvable' ?></title>
    <link rel="stylesheet" href="<?= htmlspecialchars(getApplicationBasePath(), ENT_QUOTES, 'UTF-8') ?>/style/carrousels.css?v=<?= filemtime(__DIR__ . '/../../public/style/carrousels.css') ?>">
    <style>
        .player-page { margin: 2rem auto; }
        .player-heading { display: flex; align-items: center; gap: 1.25rem; margin-bottom: 2rem; }
        .player-heading img { width: 110px; height: 110px; object-fit: cover; border-radius: 50%; }
        .sneaker-card { color: inherit; }
        .sneaker-card a { color: inherit; text-decoration: none; }
        .sneaker-card img { height: 180px; }
        .sneaker-card h2 { margin: .5rem 0; font-size: 1.1rem; }
        .sneaker-price { font-weight: 700; margin: .5rem 0; }
    </style>
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<div class="player-hoops" aria-hidden="true">
    <svg class="player-court" viewBox="0 0 280 520" focusable="false">
        <rect x="10" y="10" width="260" height="500" />
        <path d="M10 260h260" />
        <circle cx="140" cy="260" r="17" />
        <path d="M25 10v30C25 200 255 200 255 40V10M94 10v105h92V10M94 115C94 158 186 158 186 115M120 55C120 75 160 75 160 55" />
        <path d="M87 28h7M87 49h7M87 70h7M87 91h7M186 28h7M186 49h7M186 70h7M186 91h7" />
        <g transform="translate(0 520) scale(1 -1)">
            <path d="M25 10v30C25 200 255 200 255 40V10M94 10v105h92V10M94 115C94 158 186 158 186 115M120 55C120 75 160 75 160 55" />
            <path d="M87 28h7M87 49h7M87 70h7M87 91h7M186 28h7M186 49h7M186 70h7M186 91h7" />
        </g>
    </svg>
    <svg class="player-court player-court-right" viewBox="0 0 280 520" focusable="false">
        <rect x="10" y="10" width="260" height="500" />
        <path d="M10 260h260" />
        <circle cx="140" cy="260" r="17" />
        <path d="M25 10v30C25 200 255 200 255 40V10M94 10v105h92V10M94 115C94 158 186 158 186 115M120 55C120 75 160 75 160 55" />
        <path d="M87 28h7M87 49h7M87 70h7M87 91h7M186 28h7M186 49h7M186 70h7M186 91h7" />
        <g transform="translate(0 520) scale(1 -1)">
            <path d="M25 10v30C25 200 255 200 255 40V10M94 10v105h92V10M94 115C94 158 186 158 186 115M120 55C120 75 160 75 160 55" />
            <path d="M87 28h7M87 49h7M87 70h7M87 91h7M186 28h7M186 49h7M186 70h7M186 91h7" />
        </g>
    </svg>
</div>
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
            <section class="player-sneakers-grid" aria-label="Sneakers du joueur">
                <?php foreach ($sneakers as $sneaker): ?>
                    <article class="carousel-card sneaker-card">
                        <a href="?page=sneakerDetail&amp;id=<?= (int) $sneaker['id'] ?>">
                            <span class="sneaker-image-frame">
                                <img src="<?= htmlspecialchars($sneaker['image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($sneaker['name'], ENT_QUOTES, 'UTF-8') ?>">
                            </span>
                            <h2><?= htmlspecialchars($sneaker['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                        </a>
                        <p class="sneaker-price">Prix : <?= htmlspecialchars((string) $sneaker['price'], ENT_QUOTES, 'UTF-8') ?> &euro;</p>
                        <p><?= nl2br(htmlspecialchars($sneaker['description'] ?? '', ENT_QUOTES, 'UTF-8')) ?></p>
                        <?php $productId = (int) $sneaker['id']; require __DIR__ . '/../components/catalog/productActions.php'; ?>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</main>
</body>
</html>
