<?php
require_once __DIR__ . '/../../config/database.php';

$requeteJoueurs = $db->query(
    'SELECT p.id, p.last_name, p.first_name, p.image, p.image_pub, t.name AS team_name
     FROM players AS p
     INNER JOIN teams AS t ON t.id = p.team_id
     ORDER BY p.last_name, p.first_name'
);
$joueurs = $requeteJoueurs->fetchAll();
?>
<h2>Players</h2>
<div class="carousel">
    <button class="bouton-carousel" type="button" onclick="defiler('joueurs', -1)" aria-label="Défiler les joueurs vers la gauche">&#10094;</button>
    <div class="carousel-track" id="joueurs">
        <?php foreach ($joueurs as $joueur):
            $cheminImage = trim(str_replace('\\', '/', (string) ($joueur['image_pub'] ?: $joueur['image'])), '/');
            $urlImage = $cheminImage === '' ? '' : '../public/' . $cheminImage;
            $nomComplet = trim($joueur['first_name'] . ' ' . $joueur['last_name']);
            $lienJoueur = 'player.php?' . http_build_query(['id' => $joueur['id']]);
        ?>
            <a class="carousel-card" href="<?= htmlspecialchars($lienJoueur, ENT_QUOTES, 'UTF-8') ?>">
                <?php if ($urlImage !== ''): ?>
                    <img src="<?= htmlspecialchars($urlImage, ENT_QUOTES, 'UTF-8') ?>" alt="Photo de <?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>
                <h3><?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?></h3>
                <p>Équipe : <?= htmlspecialchars($joueur['team_name'], ENT_QUOTES, 'UTF-8') ?></p>
            </a>
        <?php endforeach; ?>
    </div>
    <button class="bouton-carousel" type="button" onclick="defiler('joueurs', 1)" aria-label="Défiler les joueurs vers la droite">&#10095;</button>
</div>
