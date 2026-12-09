<?php
// Charge la connexion PDO utilisée pour lire les joueurs et les produits.
require_once __DIR__ . '/../config/database.php';

// Récupère l'identifiant transmis dans l'URL et prépare les données du joueur.
$playerId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$joueur = null;

if ($playerId !== false && $playerId !== null) {
    // Recherche le joueur par son id et récupère aussi le nom de son équipe.
    $requeteJoueur = $db->prepare(
        'SELECT p.id, p.last_name, p.first_name, p.image, p.image_pub, t.name AS team_name
         FROM players AS p
         INNER JOIN teams AS t ON t.id = p.team_id
         WHERE p.id = :id'
    );
    $requeteJoueur->execute(['id' => $playerId]);
    $joueur = $requeteJoueur->fetch();
} elseif (isset($_GET['nom']) && is_string($_GET['nom'])) {
    // Compatibilité avec les anciens liens du carrousel sneakers (?nom=...).
    $requeteJoueur = $db->prepare(
        "SELECT p.id, p.last_name, p.first_name, p.image, p.image_pub, t.name AS team_name
         FROM players AS p
         INNER JOIN teams AS t ON t.id = p.team_id
         WHERE CONCAT(p.first_name, ' ', p.last_name) = :nom
         LIMIT 1"
    );
    $requeteJoueur->execute(['nom' => $_GET['nom']]);
    $joueur = $requeteJoueur->fetch();
}

// Renvoie une erreur 404 si aucun joueur ne correspond aux paramètres reçus.
if (!$joueur) {
    http_response_code(404);
}

// Charge les sneakers actives associées au joueur trouvé.
$sneakers = [];
if ($joueur) {
    $requeteSneakers = $db->prepare(
        'SELECT id, name, size, color, brand, price, image, stock, description
         FROM products
         WHERE player_id = :player_id AND is_active = 1
         ORDER BY created_at DESC, id DESC'
    );
    $requeteSneakers->execute(['player_id' => $joueur['id']]);
    $sneakers = $requeteSneakers->fetchAll();
}

// Prépare les chemins d'images pour les utiliser depuis les pages du catalogue.
// Les antislashs sont convertis en slashs pour obtenir des chemins web valides.
$cheminImage = $joueur ? trim(str_replace('\\', '/', (string) ($joueur['image_pub'] ?: $joueur['image'])), '/') : '';
$urlImage = $cheminImage === '' ? '' : '../public/' . $cheminImage;
$nomComplet = $joueur ? trim($joueur['first_name'] . ' ' . $joueur['last_name']) : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $joueur ? htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') : 'Joueur introuvable' ?></title>
    <link rel="stylesheet" href="../public/style/style.css">
    <link rel="stylesheet" href="../public/style/carrousels.css">
    <style>
        /* Limite la taille de la photo principale du joueur. */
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
    <main class="fiche-joueur">
        <!-- Affiche un message dédié si l'identifiant ou le nom est introuvable. -->
        <?php if (!$joueur): ?>
            <h1>Joueur introuvable</h1>
        <?php else: ?>
            <h1><?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?></h1>
            <p>Équipe : <?= htmlspecialchars($joueur['team_name'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php if ($urlImage !== ''): ?>
                <img src="<?= htmlspecialchars($urlImage, ENT_QUOTES, 'UTF-8') ?>" alt="Photo de <?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>

            <!-- Le carrousel ne contient que les produits actifs de ce joueur. -->
            <section aria-labelledby="sneakers-joueur-titre">
                <h2 id="sneakers-joueur-titre">Sneakers de <?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?></h2>
                <div class="carousel">
                    <button class="bouton-carousel" type="button" onclick="defiler('sneakers-joueur', -1)" aria-label="Défiler les sneakers vers la gauche">&#10094;</button>
                    <div class="carousel-track" id="sneakers-joueur">
                        <?php if (!$sneakers): ?>
                            <p>Aucune sneaker active n’est associée à ce joueur.</p>
                        <?php else: foreach ($sneakers as $sneaker):
                            // Construit l'URL publique de l'image enregistrée dans products.image.
                            $cheminSneaker = trim(str_replace('\\', '/', (string) ($sneaker['image'] ?? '')), '/');
                            $urlSneaker = $cheminSneaker === '' ? '' : '../public/' . $cheminSneaker;
                        ?>
                            <article class="carousel-card">
                                <?php if ($urlSneaker !== ''): ?>
                                    <img src="<?= htmlspecialchars($urlSneaker, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($sneaker['name'], ENT_QUOTES, 'UTF-8') ?>">
                                <?php endif; ?>
                                <h3><?= htmlspecialchars($sneaker['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p><?= htmlspecialchars($sneaker['brand'], ENT_QUOTES, 'UTF-8') ?> · Taille <?= htmlspecialchars($sneaker['size'], ENT_QUOTES, 'UTF-8') ?></p>
                                <p>Couleur : <?= htmlspecialchars($sneaker['color'], ENT_QUOTES, 'UTF-8') ?></p>
                                <p><?= number_format((float) $sneaker['price'], 2, ',', ' ') ?> €</p>
                                <?php if ((int) $sneaker['stock'] < 1): ?>
                                    <p>Rupture de stock</p>
                                <?php endif; ?>
                                <?php if (!empty($sneaker['description'])): ?>
                                    <p><?= htmlspecialchars($sneaker['description'], ENT_QUOTES, 'UTF-8') ?></p>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; endif; ?>
                    </div>
                    <button class="bouton-carousel" type="button" onclick="defiler('sneakers-joueur', 1)" aria-label="Défiler les sneakers vers la droite">&#10095;</button>
                </div>
            </section>
            <button onclick="window.location.href='players.php'">Retour à la liste des joueurs</button>
        <?php endif; ?>
     
    </main>
    <?php include __DIR__ . '/../views/layouts/footer.php'; ?>
    <!-- Active le défilement horizontal du carrousel avec les flèches. -->
    <script src="../public/js/carroussel.js"></script>
</body>
</html>
