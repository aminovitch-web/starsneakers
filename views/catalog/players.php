<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Joueurs</title>
    <link rel="stylesheet" href="style/carrousels.css">
    <script src="js/carroussel.js" defer></script>
    <script src="js/catalogSearch.js" defer></script>
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="teams-page">
    <h1>Joueurs</h1>
    <?php require __DIR__ . '/../layouts/searchbarPlayer.php'; ?>

    <div class="carousel">
        <button class="bouton-carousel" type="button" onclick="defiler('allplayers', -1)" aria-label="Défiler vers la gauche">&#10094;</button>
        <div class="carousel-track" id="allplayers">
            <?php if (empty($players)): ?>
                <p>Aucun joueur disponible.</p>
            <?php else: ?>
                <?php foreach ($players as $player): ?>
                    <?php $playerName = $player['first_name'] . ' ' . $player['last_name']; ?>
                    <article class="carousel-card">
                        <a href="?page=sneakersbyplayer&amp;id=<?= (int) $player['id'] ?>">
                            <img src="<?= htmlspecialchars($player['image_pub'], ENT_QUOTES, 'UTF-8') ?>"
                                 alt="Portrait de <?= htmlspecialchars($playerName, ENT_QUOTES, 'UTF-8') ?>">
                            <h2><?= htmlspecialchars($playerName, ENT_QUOTES, 'UTF-8') ?></h2>
                            <p>Équipe : <?= htmlspecialchars($player['team_name'] ?? 'Non renseignée', ENT_QUOTES, 'UTF-8') ?></p>
                        </a>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <button class="bouton-carousel" type="button" onclick="defiler('allplayers', 1)" aria-label="Défiler vers la droite">&#10095;</button>
    </div>
</main>
</body>
</html>
