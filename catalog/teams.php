<?php
// Construit le chemin local vers le dossier qui contient les équipes et leurs joueurs.
$dossierImages = __DIR__ . '/../public/images/playersteam';
// Récupère les sous-dossiers de playersteam, chacun correspondant à une équipe.
$equipes = glob($dossierImages . '/*', GLOB_ONLYDIR);
// Ferme le bloc PHP pour écrire la structure HTML de la page.
?>
<!DOCTYPE html>
<!-- Indique que le document utilise HTML5 et que le contenu est en français. -->
<html lang="fr">
<!-- Contient les réglages de la page et ses styles CSS. -->
<head>
    <!-- Définit l'encodage UTF-8 pour afficher correctement les accents. -->
    <meta charset="UTF-8">
    <!-- Adapte l'affichage aux écrans mobiles et ordinateurs. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Définit le titre de l'onglet du navigateur. -->
    <title>Liste des équipes</title>
    <!-- Ouvre les styles propres à cette page. -->
    <style>
        /* Aligne les flèches et la rangée de cartes horizontalement. */
        .carousel {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        /* Place les équipes sur une rangée défilante. */
        .equipes {
            display: flex;
            flex: 1;
            gap: 16px;
            min-width: 0;
            overflow-x: auto;
            scroll-behavior: smooth;
        }
        /* Donne une largeur fixe à chaque carte afin qu'elles restent côte à côte. */
        .equipes .card {
            flex: 0 0 180px;
            width: 180px;
        }
        /* Affiche chaque logo à la même taille sans le déformer. */
        .card img {
            width: 130px;
            height: 130px;
            object-fit: contain;
        }
        /* Indique visuellement que les flèches sont cliquables. */
        .bouton-carousel {
            cursor: pointer;
        }
    </style>
<!-- Ferme la partie de configuration. -->
</head>
<!-- Contient les éléments visibles de la page. -->
<body>

<?php require_once __DIR__ . '/../views/layouts/navbar.php'; ?>


    <!-- Affiche le titre principal de la page. -->
    <h1>Liste des équipes</h1>
    <!-- Présente les logos des équipes trouvées dans playersteam. -->
    <p>Voici les équipes associées aux joueurs :</p>

    <!-- Conteneur du carrousel d'équipes et de ses flèches. -->
    <div class="carousel">
        <!-- Fait défiler les cartes vers la gauche. -->
        <button class="bouton-carousel" type="button" onclick="defiler('equipes', -1)" aria-label="Défiler les équipes vers la gauche">&#10094;</button>
        <!-- Rangée horizontale qui contient les cartes d'équipe. -->
        <div class="equipes" id="equipes">
        <!-- Parcourt chacun des dossiers d'équipe. -->
        <?php foreach ($equipes as $dossierEquipe): ?>
            <?php
            // Récupère le nom de l'équipe depuis le nom de son dossier.
            $equipe = basename($dossierEquipe);
            // Cherche un logo PNG dans les dossiers des joueurs de cette équipe.
            $logosEquipe = glob($dossierEquipe . '/*/*.png');
            // Passe à l'équipe suivante si aucun logo n'existe dans ses dossiers.
            if (!$logosEquipe) {
                continue;
            }
            // Garde le chemin du premier logo trouvé pour construire son URL.
            $logoEquipe = $logosEquipe[0];
            // Récupère le dossier du joueur auquel ce logo est associé.
            $dossierJoueur = dirname($logoEquipe);
            // Cherche le portrait SVG nommé de ce joueur.
            $portraitsJoueur = glob($dossierJoueur . '/*.svg');
            // Ignore ce logo si son dossier ne contient pas de portrait associé.
            if (!$portraitsJoueur) {
                continue;
            }
            // Récupère le nom du joueur à partir du nom de son portrait SVG.
            $nomJoueur = pathinfo($portraitsJoueur[0], PATHINFO_FILENAME);
            // Prépare le lien vers la fiche qui affiche pubplayer et sa chaussure.
            $lienJoueur = 'player.php?' . http_build_query(['nom' => $nomJoueur]);
            // Construit l'URL du logo en encodant les noms des dossiers et du fichier.
            $cheminLogo = '../public/images/playersteam/'
                . rawurlencode($equipe) . '/'
                . rawurlencode(basename($dossierJoueur)) . '/'
                . rawurlencode(basename($logoEquipe));
            // Ferme le bloc PHP avant le HTML de la carte.
            ?>
            <!-- Carte de l'équipe avec son logo et son nom. -->
            <div class="card">
                <!-- Affiche le logo et fournit un texte alternatif accessible. -->
                <a href="<?= htmlspecialchars($lienJoueur, ENT_QUOTES, 'UTF-8') ?>" aria-label="Voir la fiche de <?= htmlspecialchars($nomJoueur, ENT_QUOTES, 'UTF-8') ?>">
                    <img
                        src="<?= htmlspecialchars($cheminLogo, ENT_QUOTES, 'UTF-8') ?>"
                        alt="Logo des <?= htmlspecialchars($equipe, ENT_QUOTES, 'UTF-8') ?>"
                    >
                </a>
                <!-- Affiche le nom de l'équipe sous son logo. -->
                <h2><?= htmlspecialchars($equipe, ENT_QUOTES, 'UTF-8') ?></h2>
            <!-- Ferme la carte de l'équipe. -->
            </div>
        <!-- Termine le parcours des équipes. -->
        <?php endforeach; ?>
        <!-- Ferme la rangée des cartes d'équipe. -->
        </div>
        <!-- Fait défiler les cartes vers la droite. -->
        <button class="bouton-carousel" type="button" onclick="defiler('equipes', 1)" aria-label="Défiler les équipes vers la droite">&#10095;</button>
    <!-- Ferme le carrousel. -->
    </div>
<!-- Charge la fonction JavaScript qui fait défiler le carrousel. -->
<script src="../public/js/carroussel.js"></script>
<!-- Ferme le contenu visible de la page. -->
</body>
<!-- Ferme le document HTML. -->
</html>