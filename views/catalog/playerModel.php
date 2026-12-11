<?php require __DIR__ . '/../layouts/header.php'; ?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $player ? 'Sneakers de ' . htmlspecialchars($player['first_name'] . ' ' . $player['last_name'], ENT_QUOTES, 'UTF-8') : 'Joueur introuvable' ?></title>
    <style>
        .player-page, .sneaker-list { width: min(1100px, 92%); margin: 2rem auto; }
        .player-heading { display: flex; align-items: center; gap: 1.25rem; margin-bottom: 2rem; }
        .player-heading img { width: 110px; height: 110px; object-fit: cover; border-radius: 50%; }
        .sneaker-list { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.25rem; }
        .sneaker-card { padding: 1rem; border: 1px solid #ddd; border-radius: 12px; }
        .sneaker-card img { width: 100%; height: 220px; object-fit: contain; }
        .sneaker-card h2 { margin: .5rem 0; }
        .sneaker-price { font-weight: 700; }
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
            <section class="sneaker-list" aria-label="Sneakers du joueur">
                <?php foreach ($sneakers as $sneaker): ?>
                    <article class="sneaker-card">
                        <a href="?page=sneakerDetail&amp;id=<?= (int) $sneaker['id'] ?>">
                            <img src="<?= htmlspecialchars($sneaker['image'], ENT_QUOTES, 'UTF-8') ?>"
                                 alt="<?= htmlspecialchars($sneaker['name'], ENT_QUOTES, 'UTF-8') ?>">
                        </a>
                        <h2><a href="?page=sneakerDetail&amp;id=<?= (int) $sneaker['id'] ?>"><?= htmlspecialchars($sneaker['name'], ENT_QUOTES, 'UTF-8') ?></a></h2>
                        <p class="sneaker-price">Prix : <?= htmlspecialchars((string) $sneaker['price'], ENT_QUOTES, 'UTF-8') ?> €</p>
                        <p><?= nl2br(htmlspecialchars($sneaker['description'] ?? '', ENT_QUOTES, 'UTF-8')) ?></p>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</main>
</body>
</html>
