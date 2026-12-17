<!DOCTYPE html>
<html lang="fr">
<head>
    <base href="<?= htmlspecialchars(getApplicationBasePath(), ENT_QUOTES, 'UTF-8') ?>/">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $team ? 'Joueurs - ' . htmlspecialchars($team['name'], ENT_QUOTES, 'UTF-8') : 'Équipe introuvable' ?></title>
    <link rel="stylesheet" href="<?= htmlspecialchars(getApplicationBasePath(), ENT_QUOTES, 'UTF-8') ?>/style/carrousels.css?v=<?= filemtime(__DIR__ . '/../../public/style/carrousels.css') ?>">
    <script src="<?= htmlspecialchars(getApplicationBasePath(), ENT_QUOTES, 'UTF-8') ?>/js/carroussel.js?v=<?= filemtime(__DIR__ . '/../../public/js/carroussel.js') ?>" defer></script>
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="team-players-page">
    <?php if ($team === null): ?>
        <h1>Équipe introuvable</h1>
        <p><a href="?page=teams">Retour aux équipes</a></p>
    <?php else: ?>
        <header class="team-heading">
            <img src="<?= htmlspecialchars($team['image'], ENT_QUOTES, 'UTF-8') ?>"
                 alt="Logo des <?= htmlspecialchars($team['name'], ENT_QUOTES, 'UTF-8') ?>">
            <h1>Joueurs des <?= htmlspecialchars($team['name'], ENT_QUOTES, 'UTF-8') ?></h1>
        </header>

        <?php if (empty($players)): ?>
            <p>Aucun joueur n’est associé à cette équipe.</p>
        <?php else: ?>
            <div class="carousel team-players-carousel" role="region" aria-label="Joueurs de l’équipe">
                <button class="bouton-carousel" type="button" onclick="defiler('team-players', -1)" aria-label="Défiler les joueurs vers la gauche">&#10094;</button>
                <div class="carousel-track team-players-track" id="team-players" tabindex="0">
                    <?php foreach ($players as $player): ?>
                        <?php $playerName = $player['first_name'] . ' ' . $player['last_name']; ?>
                        <a class="carousel-card" href="?page=sneakersbyplayer&amp;id=<?= (int) $player['id'] ?>">
                            <img src="<?= htmlspecialchars($player['image'], ENT_QUOTES, 'UTF-8') ?>" alt="Portrait de <?= htmlspecialchars($playerName, ENT_QUOTES, 'UTF-8') ?>">
                            <h2><?= htmlspecialchars($playerName, ENT_QUOTES, 'UTF-8') ?></h2>
                            <span>Voir ses sneakers</span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <button class="bouton-carousel" type="button" onclick="defiler('team-players', 1)" aria-label="Défiler les joueurs vers la droite">&#10095;</button>
            </div>
        <?php endif; ?>

        <p><a href="?page=teams">Retour aux équipes</a></p>
    <?php endif; ?>
</main>
</body>
</html>
