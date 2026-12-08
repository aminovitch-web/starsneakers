<?php
// Construit le chemin local vers le dossier qui contient les équipes et leurs joueurs.
$dossierImages = __DIR__ . '/../public/images/playersteam';
// Récupère les sous-dossiers de ce chemin : chacun correspond au nom d'une équipe.
$equipes = glob($dossierImages . '/*', GLOB_ONLYDIR);
// Ferme le bloc PHP pour écrire la structure HTML de la page.
?>
<!DOCTYPE html>
<!-- Indique que le document utilise la structure HTML5 et que son contenu est en français. -->
<html lang="fr">
<!-- Contient les informations de configuration et les styles de la page. -->
<head>
    <!-- Définit l'encodage UTF-8 afin d'afficher correctement les accents. -->
    <meta charset="UTF-8">
    <!-- Adapte la largeur de la page à la taille de l'écran utilisé. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Définit le titre affiché dans l'onglet du navigateur. -->
    <title>Liste des joueurs</title>
    <!-- Ouvre la feuille de style de cette page. -->
    <style>
      .carousel {
    display: flex;
    align-items: center;
    gap: 12px;
}

.joueurs {
    display: flex;
    flex: 1;
    gap: 16px;
    min-width: 0;
    overflow-x: auto;
    scroll-behavior: smooth;
}

.card-link {
    flex: 0 0 240px;
    width: 240px;
}
    /* Ferme la feuille de style. */
    </style>

    
<!-- Ferme la partie de configuration de la page. -->
</head>
<!-- Contient le contenu visible dans la fenêtre du navigateur. -->
<body>
<nav>
    <a href="players.php">Joueurs</a>
    <a href="teams.php">Équipes</a>
</nav>

<!-- Affiche le titre principal de la page. -->
    <h1>Liste des joueurs</h1>
    <!-- Présente brièvement le contenu de la liste. -->
    <p>Voici la liste des joueurs disponibles :</p>

    <!-- Regroupe toutes les cartes dans une grille. -->
    <div class="carousel">
    <button type="button" onclick="defiler('joueurs', -1)" aria-label="Défiler vers la gauche">
        &#10094;
    </button>

    <div class="joueurs" id="joueurs">

        <?php // Parcourt tous les dossiers d'équipe trouvés plus haut.
        foreach ($equipes as $dossierEquipe): ?>
            <?php
            // Extrait le nom de l'équipe à partir du nom de son dossier.
            $equipe = basename($dossierEquipe);
            // Récupère les sous-dossiers de l'équipe ; chacun correspond à un joueur.
            $dossiersJoueurs = glob($dossierEquipe . '/*', GLOB_ONLYDIR);
            // Parcourt chaque dossier joueur de l'équipe actuelle.
            foreach ($dossiersJoueurs as $dossierJoueur):
                // Cherche le fichier SVG du portrait, qui porte le nom du joueur.
                $portraitsNommés = glob($dossierJoueur . '/*.svg');
                // Ignore le dossier joueur s'il ne contient pas de portrait SVG nommé.
                if (!$portraitsNommés) {
                    continue;
                }
                // Garde le chemin du portrait SVG trouvé pour l'afficher dans la carte.
                $imageJoueur = $portraitsNommés[0];
                // Récupère le nom du joueur à partir du nom du fichier SVG, sans son extension.
                $nom = pathinfo($imageJoueur, PATHINFO_FILENAME);
                // Construit le lien vers la fiche du joueur à partir de son nom.
                $lienJoueur = 'player.php?' . http_build_query(['nom' => $nom]);
                // Construit l'adresse web du portrait en encodant les noms des dossiers et du fichier.
                $cheminImage = '../public/images/playersteam/'
                    . rawurlencode($equipe) . '/'
                    . rawurlencode(basename($dossierJoueur)) . '/'
                    . rawurlencode(basename($imageJoueur));
            // Ferme le bloc PHP pour afficher la carte du joueur courant.
            ?>
                <!-- Crée une carte contenant le portrait, le nom et l'équipe du joueur. -->
                <a class="card-link" href="<?= htmlspecialchars($lienJoueur, ENT_QUOTES, 'UTF-8') ?>">
                <div class="card">
                    <!-- Affiche le portrait ; htmlspecialchars protège le texte inséré dans l'attribut HTML. -->
                    <img
                        src="<?= htmlspecialchars($cheminImage, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars($nom, ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <!-- Affiche le nom du joueur comme titre de sa carte. -->
                    <h2><?= htmlspecialchars($nom, ENT_QUOTES, 'UTF-8') ?></h2>
                    <!-- Affiche le nom de l'équipe associé au dossier parent. -->
                    <p>Équipe : <?= htmlspecialchars($equipe, ENT_QUOTES, 'UTF-8') ?></p>
                <!-- Ferme la carte de ce joueur. -->
                </div>
                </a>
              
            <!-- Termine la boucle qui parcourt les joueurs de l'équipe. -->
            <?php endforeach; ?>
        <!-- Termine la boucle qui parcourt les équipes. -->
        <?php endforeach; ?>
    <!-- Ferme le conteneur de la grille de joueurs. -->
    </div>

<a href="teams.php">Voir la liste des équipes</a>
    </div>

    <button type="button" onclick="defiler('joueurs', 1)" aria-label="Défiler vers la droite">
        &#10095;
    </button>
</div>
    <!-- Charge le script JavaScript qui gère le défilement du carrousel. -->
    <script src="../public/js/carroussel.js"></script>
    <!-- Ferme le conteneur principal de la page. -->   
<!-- Ferme le contenu principal de la page. -->
</body>
<!-- Ferme le document HTML. -->
</html>