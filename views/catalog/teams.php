<?php require __DIR__ . '/../layouts/header.php'; ?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Équipes NBA</title>
    <style>
        .teams-page { width: min(1100px, 92%); margin: 2rem auto; }
        .team-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 1rem; }
        .team-card { display: grid; place-items: center; gap: .75rem; min-height: 190px; padding: 1rem; border: 1px solid #ddd; border-radius: 12px; text-align: center; text-decoration: none; color: inherit; }
        .team-card:hover, .team-card:focus-visible { border-color: #222; transform: translateY(-2px); }
        .team-card img { width: 110px; height: 110px; object-fit: contain; }
        .team-card h2 { margin: 0; font-size: 1rem; }
    </style>
</head>
<body>
<main class="teams-page">
    <h1>Équipes NBA</h1>
    <p>Sélectionnez un logo pour découvrir les joueurs de l’équipe.</p>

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
