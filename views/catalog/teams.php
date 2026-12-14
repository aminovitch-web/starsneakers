<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Équipes NBA</title>
    <script src="js/catalogSearch.js" defer></script>
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="teams-page">
    <h1>Équipes NBA</h1>
    <p>Sélectionnez un logo pour découvrir les joueurs de l’équipe.</p>
    <?php require __DIR__ . '/../layouts/searchbarTeam.php'; ?>

    <?php if (empty($teams)): ?>
        <p>Aucune équipe disponible.</p>
    <?php else: ?>
        <section class="team-grid" aria-label="Liste des équipes">
            <?php foreach ($teams as $team): ?>
                <a class="team-card" href="?page=teamPlayers&amp;id=<?= (int) $team['id'] ?>">
                    <img src="<?= htmlspecialchars($team['image'], ENT_QUOTES, 'UTF-8') ?>"
                         alt="Logo des <?= htmlspecialchars($team['name'], ENT_QUOTES, 'UTF-8') ?>">
                    <h2><?= htmlspecialchars($team['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                </a>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
