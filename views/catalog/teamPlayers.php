<?php require __DIR__ . '/../layouts/header.php'; ?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $team ? 'Joueurs - ' . htmlspecialchars($team['name'], ENT_QUOTES, 'UTF-8') : 'Équipe introuvable' ?></title>
    <style>
        .team-players-page { width: min(1100px, 92%); margin: 2rem auto; }
        .team-heading { display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem; }
        .team-heading img { width: 90px; height: 90px; object-fit: contain; }
        .player-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 1rem; }
        .player-card { overflow: hidden; border: 1px solid #ddd; border-radius: 12px; }
        .player-card a { display: block; padding: 1rem; color: inherit; text-align: center; text-decoration: none; }
        .player-card a:hover, .player-card a:focus-visible { background: #f5f5f5; }
        .player-card img { width: 100%; height: 210px; object-fit: cover; border-radius: 8px; }
        .player-card h2 { margin: .75rem 0 0; font-size: 1.1rem; }
    </style>
</head>
<body>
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
            <section class="player-grid" aria-label="Joueurs de l’équipe">
                <?php foreach ($players as $player): ?>
                    <?php $playerName = $player['first_name'] . ' ' . $player['last_name']; ?>
                    <article class="player-card">
                        <a href="?page=sneakersbyplayer&amp;id=<?= (int) $player['id'] ?>">
                            <img src="<?= htmlspecialchars($player['image'], ENT_QUOTES, 'UTF-8') ?>"
                                 alt="Portrait de <?= htmlspecialchars($playerName, ENT_QUOTES, 'UTF-8') ?>">
                            <h2><?= htmlspecialchars($playerName, ENT_QUOTES, 'UTF-8') ?></h2>
                            <span>Voir ses sneakers</span>
                        </a>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <p><a href="?page=teams">Retour aux équipes</a></p>
    <?php endif; ?>
</main>
</body>
</html>
