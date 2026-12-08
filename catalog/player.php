<?php
// Récupère le nom demandé dans l'URL, ou une chaîne vide s'il manque.
$nomRecherche = isset($_GET['nom']) && is_string($_GET['nom']) ? $_GET['nom'] : '';
// Construit le chemin local vers les dossiers des équipes et des joueurs.
$dossierImages = __DIR__ . '/../public/images/playersteam';
// Récupère la liste des dossiers d'équipe.
$equipes = glob($dossierImages . '/*', GLOB_ONLYDIR);
// Initialise les informations du joueur trouvé.
$joueur = null;

// Parcourt chaque dossier d'équipe afin de retrouver le SVG dont le nom correspond.
foreach ($equipes as $dossierEquipe) {
    // Récupère les dossiers des joueurs de l'équipe actuelle.
    $dossiersJoueurs = glob($dossierEquipe . '/*', GLOB_ONLYDIR);
    // Parcourt les joueurs de cette équipe.
    foreach ($dossiersJoueurs as $dossierJoueur) {
        // Cherche le fichier SVG nommé d'après le joueur.
        $portraits = glob($dossierJoueur . '/*.svg');
        // Passe au dossier suivant si aucun portrait nommé n'existe.
        if (!$portraits) {
            continue;
        }
        // Extrait le nom du joueur du nom du fichier SVG.
        $nomJoueur = pathinfo($portraits[0], PATHINFO_FILENAME);
        // Ignore ce dossier si son nom ne correspond pas au nom demandé.
        if ($nomJoueur !== $nomRecherche) {
            continue;
        }
        // Récupère le nom de l'équipe depuis le dossier parent du joueur.
        $nomEquipe = basename($dossierEquipe);
        // Encode les noms des dossiers pour construire le chemin web des images.
        $urlDossierJoueur = '../public/images/playersteam/'
            . rawurlencode($nomEquipe) . '/'
            . rawurlencode(basename($dossierJoueur)) . '/';
        // Conserve les informations nécessaires pour afficher la fiche.
        $joueur = [
            'nom' => $nomJoueur,
            'equipe' => $nomEquipe,
            'photo' => $urlDossierJoueur . 'pubplayer.webp',
            'chaussure' => $urlDossierJoueur . 'chaussure.webp',
        ];
        // Arrête la recherche dès que le joueur est retrouvé.
        break 2;
    }
}
// Renvoie une erreur HTTP 404 si le nom demandé ne correspond à aucun joueur.
if ($joueur === null) {
    http_response_code(404);
}
?>
<!DOCTYPE html>
<!-- Déclare le document HTML5 et la langue française. -->
<html lang="fr">
<!-- Contient le titre, l'encodage et les styles de la page. -->
<head>
    <!-- Définit l'encodage UTF-8 pour les noms avec accents. -->
    <meta charset="UTF-8">
    <!-- Rend la page lisible sur mobile et ordinateur. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Affiche le nom du joueur dans le titre de l'onglet si le joueur existe. -->
    <title><?= $joueur ? htmlspecialchars($joueur['nom'], ENT_QUOTES, 'UTF-8') : 'Joueur introuvable' ?></title>
    <!-- Définit les styles des photos sur la fiche. -->
    <style>
       .carousel {
    display: flex;
    align-items: center;
    gap: 12px;
}

.carousel-contenu {
    display: flex;
    flex: 1;
    gap: 16px;
    min-width: 0;
    overflow-x: auto;
    scroll-behavior: smooth;
}

.bouton-carousel {
    cursor: pointer;
}

.card-link {
    flex: 0 0 220px;
}
    </style>
<!-- Termine la configuration du document. -->
</head>
<!-- Contient les informations visibles de la fiche. -->
<body>

<?php require_once __DIR__ . '/../views/layouts/navbar.php'; ?>


    <?php if ($joueur === null): ?>
        <!-- Indique que le joueur demandé n'a pas été trouvé. -->
        <h1>Joueur introuvable</h1>
        <!-- Permet de revenir à la liste des joueurs. -->
        <p><a href="players.php">Retour à la liste des joueurs</a></p>
    <?php else: ?>
        <!-- Regroupe les images et les informations du joueur trouvé. -->
        <main class="fiche-joueur">
            <!-- Affiche le nom du joueur en titre principal. -->
            <h1><?= htmlspecialchars($joueur['nom'], ENT_QUOTES, 'UTF-8') ?></h1>
            <!-- Affiche le nom de son équipe. -->
            <p>Équipe : <?= htmlspecialchars($joueur['equipe'], ENT_QUOTES, 'UTF-8') ?></p>
            <!-- Affiche la photo promotionnelle du joueur. -->
            <h2>Photo du joueur</h2>
            <img class="photo-joueur" src="<?= htmlspecialchars($joueur['photo'], ENT_QUOTES, 'UTF-8') ?>" alt="Photo de <?= htmlspecialchars($joueur['nom'], ENT_QUOTES, 'UTF-8') ?>">
            <!-- Affiche la chaussure associée sous la photo du joueur. -->
            <h2>Chaussure associée</h2>
            <img class="chaussure-joueur" src="<?= htmlspecialchars($joueur['chaussure'], ENT_QUOTES, 'UTF-8') ?>" alt="Chaussure associée à <?= htmlspecialchars($joueur['nom'], ENT_QUOTES, 'UTF-8') ?>">
            <!-- Fournit un lien pour revenir à la liste des joueurs. -->
            <p><a href="players.php">Retour à la liste des joueurs</a></p>
        <!-- Ferme le contenu principal de la fiche. -->
        </main>
    <?php endif; ?>
<!-- Ferme le contenu visible de la page. -->
</body>
<!-- Ferme le document HTML. -->
</html>