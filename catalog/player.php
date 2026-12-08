<?php
$nomRecherche = isset($_GET['nom']) && is_string($_GET['nom']) ? $_GET['nom'] : '';
$dossierImages = __DIR__ . '/../public/images/playersteam';
$equipes = glob($dossierImages . '/*', GLOB_ONLYDIR) ?: [];
$joueur = null;

foreach ($equipes as $dossierEquipe) {
    $dossiersJoueurs = glob($dossierEquipe . '/*', GLOB_ONLYDIR) ?: [];
    foreach ($dossiersJoueurs as $dossierJoueur) {
        $portraits = glob($dossierJoueur . '/*.svg') ?: [];
        if (!$portraits) {
            continue;
        }

        $nomJoueur = pathinfo($portraits[0], PATHINFO_FILENAME);
        if ($nomJoueur !== $nomRecherche) {
            continue;
        }

        $nomEquipe = basename($dossierEquipe);
        $urlDossierJoueur = '../public/images/playersteam/'
            . rawurlencode($nomEquipe) . '/'
            . rawurlencode(basename($dossierJoueur)) . '/';
        $joueur = [
            'nom' => $nomJoueur,
            'equipe' => $nomEquipe,
            'photo' => $urlDossierJoueur . 'pubplayer.webp',
            'chaussure' => $urlDossierJoueur . 'chaussure.webp',
        ];
        break 2;
    }
}

if ($joueur === null) {
    http_response_code(404);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $joueur ? htmlspecialchars($joueur['nom'], ENT_QUOTES, 'UTF-8') : 'Joueur introuvable' ?></title>
    <link rel="stylesheet" href="../public/style/style.css">
    <style>
        .fiche-joueur img {
            display: block;
            max-width: 100%;
            max-height: 420px;
            object-fit: contain;
            margin-bottom: 24px;
        }
    </style>
</head>
<body>
    <?php require_once __DIR__ . '/../views/layouts/header.php'; ?>
    <?php require_once __DIR__ . '/../views/layouts/navbar.php'; ?>

    <?php if ($joueur === null): ?>
        <main>
            <h1>Joueur introuvable</h1>
            <p><a href="players.php">Retour à la liste des joueurs</a></p>
        </main>
    <?php else: ?>
        <main class="fiche-joueur">
            <h1><?= htmlspecialchars($joueur['nom'], ENT_QUOTES, 'UTF-8') ?></h1>
            <p>Équipe : <?= htmlspecialchars($joueur['equipe'], ENT_QUOTES, 'UTF-8') ?></p>

            <h2>Photo du joueur</h2>
            <img src="<?= htmlspecialchars($joueur['photo'], ENT_QUOTES, 'UTF-8') ?>" alt="Photo de <?= htmlspecialchars($joueur['nom'], ENT_QUOTES, 'UTF-8') ?>">

            <h2>Chaussure associée</h2>
            <img src="<?= htmlspecialchars($joueur['chaussure'], ENT_QUOTES, 'UTF-8') ?>" alt="Chaussure associée à <?= htmlspecialchars($joueur['nom'], ENT_QUOTES, 'UTF-8') ?>">

            <p><a href="players.php">Retour à la liste des joueurs</a></p>
        </main>
    <?php require_once __DIR__ . '/../views/layouts/footer.php'; ?> 
    <?php endif; ?>
</body>
</html>
