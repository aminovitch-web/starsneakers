<?php
// Pointe vers le dossier qui contient les photos et chaussures associées aux joueurs.
$dossierImages = __DIR__ . '/../public/images/playersteam';
// Récupère les dossiers des équipes.
$equipes = glob($dossierImages . '/*', GLOB_ONLYDIR);
// Prépare la liste des chaussures à afficher dans le carrousel.
$sneakers = [];

// Parcourt chaque équipe.
foreach ($equipes as $dossierEquipe) {
    // Parcourt les dossiers des joueurs de cette équipe.
    foreach (glob($dossierEquipe . '/*', GLOB_ONLYDIR) as $dossierJoueur) {
        // Vérifie que le dossier contient la chaussure et un SVG portant le nom du joueur.
        $portraits = glob($dossierJoueur . '/*.svg');
        $imageChaussure = $dossierJoueur . '/chaussure.webp';
        if (!$portraits || !is_file($imageChaussure)) {
            continue;
        }

        // Extrait le nom du joueur du nom de son fichier SVG.
        $nomJoueur = pathinfo($portraits[0], PATHINFO_FILENAME);
        // Récupère le nom de l'équipe depuis le dossier parent.
        $nomEquipe = basename($dossierEquipe);
        // Construit l'adresse web de l'image de la chaussure.
        $urlChaussure = '../public/images/playersteam/'
            . rawurlencode($nomEquipe) . '/'
            . rawurlencode(basename($dossierJoueur)) . '/chaussure.webp';

        // Ajoute cette chaussure et ses informations à la liste.
        $sneakers[] = [
            'image' => $urlChaussure,
            'joueur' => $nomJoueur,
            'equipe' => $nomEquipe,
            'lien' => 'player.php?' . http_build_query(['nom' => $nomJoueur]),
        ];
    }
}
?>
<!DOCTYPE html>
<!-- Déclare le document HTML5 en français. -->
<html lang="fr">
<head>
    <!-- Définit l'encodage pour afficher correctement les accents. -->
    <meta charset="UTF-8">
    <!-- Adapte la page aux écrans mobiles. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Définit le titre de l'onglet. -->
    <title>Sneakers des joueurs</title>
    <!-- Styles du carrousel et de ses cartes. -->
    <style>
        /* Aligne les flèches et le carrousel horizontalement. */
        .carousel {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        /* Place les cartes sur une rangée qui peut défiler horizontalement. */
        .sneakers-track {
            display: flex;
            flex: 1;
            gap: 16px;
            min-width: 0;
            overflow-x: auto;
            scroll-behavior: smooth;
        }
        /* Donne une largeur fixe à chaque carte. */
        .card-sneaker {
            flex: 0 0 240px;
            padding: 16px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-family: Arial, sans-serif;
        }
        /* Affiche chaque chaussure entière dans une zone uniforme. */
        .card-sneaker img {
            width: 100%;
            height: 190px;
            object-fit: contain;
        }
        /* Rend les flèches cliquables. */
        .bouton-carousel {
            cursor: pointer;
        }
    </style>
</head>
<body>
    <!-- Insère la navigation commune du catalogue. -->
    <?php require_once __DIR__ . '/../views/layouts/navbar.php'; ?>

    <!-- Titre principal de la page. -->
    <h1>Sneakers des joueurs</h1>
    <!-- Explique les informations présentes sur chaque carte. -->
    <p>Chaque chaussure est associée à son joueur et à son équipe.</p>

    <!-- Contient les flèches et la rangée de chaussures. -->
    <div class="carousel">
        <!-- Fait défiler les cartes vers la gauche. -->
        <button class="bouton-carousel" type="button" onclick="defiler('sneakers', -1)" aria-label="Défiler vers la gauche">&#10094;</button>

        <!-- Rangée horizontale des cartes de chaussures. -->
        <div class="sneakers-track" id="sneakers">
            <?php if (!$sneakers): ?>
                <!-- Informe si aucune chaussure n'a été trouvée. -->
                <p>Aucune chaussure n'est disponible.</p>
            <?php else: ?>
                <!-- Affiche une carte pour chaque chaussure trouvée. -->
                <?php foreach ($sneakers as $sneaker): ?>
                    <article class="card-sneaker">
                        <!-- Affiche la chaussure associée au joueur. -->
                        <a
                            href="<?= htmlspecialchars($sneaker['lien'], ENT_QUOTES, 'UTF-8') ?>"
                            aria-label="Voir la photo et la sneaker de <?= htmlspecialchars($sneaker['joueur'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                            <img
                                src="<?= htmlspecialchars($sneaker['image'], ENT_QUOTES, 'UTF-8') ?>"
                                alt="Chaussure associée à <?= htmlspecialchars($sneaker['joueur'], ENT_QUOTES, 'UTF-8') ?>"
                            >
                        </a>
                        <!-- Affiche le nom du joueur. -->
                        <h2><?= htmlspecialchars($sneaker['joueur'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <!-- Affiche l'équipe associée. -->
                        <p>Équipe : <?= htmlspecialchars($sneaker['equipe'], ENT_QUOTES, 'UTF-8') ?></p>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Fait défiler les cartes vers la droite. -->
        <button class="bouton-carousel" type="button" onclick="defiler('sneakers', 1)" aria-label="Défiler vers la droite">&#10095;</button>
    </div>

    <!-- Charge la fonction JavaScript de défilement. -->
    <script src="../public/js/carroussel.js"></script>
</body>
</html>