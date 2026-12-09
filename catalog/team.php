<?php
require_once __DIR__ . '/../config/database.php';

$teamId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$equipe = null;
$joueurs = [];

if ($teamId !== false && $teamId !== null) {
    $requeteEquipe = $db->prepare('SELECT id, name, image FROM teams WHERE id = :id');
    $requeteEquipe->execute(['id' => $teamId]);
    $equipe = $requeteEquipe->fetch();

    if ($equipe) {
        $requeteJoueurs = $db->prepare(
            'SELECT id, last_name, first_name, image, image_pub
             FROM players
             WHERE team_id = :team_id
             ORDER BY last_name, first_name'
        );
        $requeteJoueurs->execute(['team_id' => $teamId]);
        $joueurs = $requeteJoueurs->fetchAll();
    }
}

if (!$equipe) {
    http_response_code(404);
}

function cheminImagePublique(?string $chemin): string
{
    $chemin = trim(str_replace('\\', '/', (string) $chemin), '/');
    return $chemin === '' ? '' : '../public/' . $chemin;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $equipe ? htmlspecialchars($equipe['name'], ENT_QUOTES, 'UTF-8') : 'Équipe introuvable' ?></title>
    <link rel="stylesheet" href="../public/style/carrousels.css">
    <link rel="stylesheet" href="../public/style/style.css">
</head>
<body>
    <?php require_once __DIR__ . '/../views/layouts/header.php'; ?>
    <?php require_once __DIR__ . '/../views/layouts/navbar.php'; ?>
    <main>
        <?php if (!$equipe): ?>
            <h1>Équipe introuvable</h1>
        <?php else: ?>
            <h1><?= htmlspecialchars($equipe['name'], ENT_QUOTES, 'UTF-8') ?></h1>
            <?php $logo = cheminImagePublique($equipe['image']); ?>
            <?php if ($logo !== ''): ?>
                <img src="<?= htmlspecialchars($logo, ENT_QUOTES, 'UTF-8') ?>" alt="Logo des <?= htmlspecialchars($equipe['name'], ENT_QUOTES, 'UTF-8') ?>" style="width: 160px; height: 160px; object-fit: contain;">
            <?php endif; ?>

            <h2>Joueurs</h2>
            <?php if (!$joueurs): ?>
                <p>Aucun joueur n’est associé à cette équipe.</p>
            <?php else: ?>
                <div class="carousel-track">
                    <?php foreach ($joueurs as $joueur):
                        $nomComplet = trim($joueur['first_name'] . ' ' . $joueur['last_name']);
                        $image = cheminImagePublique($joueur['image_pub'] ?: $joueur['image']);
                    ?>
                        <a class="carousel-card" href="<?= htmlspecialchars('player.php?' . http_build_query(['id' => $joueur['id']]), ENT_QUOTES, 'UTF-8') ?>">
                            <?php if ($image !== ''): ?>
                                <img src="<?= htmlspecialchars($image, ENT_QUOTES, 'UTF-8') ?>" alt="Photo de <?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?>">
                            <?php endif; ?>
                            <h3><?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?></h3>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        <p><a href="teams.php">Retour aux équipes</a></p>
    </main>
    <?php include __DIR__ . '/../views/layouts/footer.php'; ?>
</body>
</html>
