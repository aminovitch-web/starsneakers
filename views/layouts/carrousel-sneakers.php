<?php
require_once __DIR__ . '/../../config/database.php';

$requeteSneakers = $db->query(
    'SELECT p.id, p.name, p.size, p.color, p.brand, p.price, p.image, p.stock,
            pl.id AS player_id, pl.first_name, pl.last_name
     FROM products AS p
     INNER JOIN players AS pl ON pl.id = p.player_id
     WHERE p.is_active = 1
     ORDER BY p.created_at DESC, p.id DESC'
);
$sneakers = $requeteSneakers->fetchAll();
?>
<h2>Sneakers</h2>
<div class="carousel">
    <button class="bouton-carousel" type="button" onclick="defiler('sneakers', -1)" aria-label="Défiler les sneakers vers la gauche">&#10094;</button>
    <div class="carousel-track" id="sneakers">
        <?php if (!$sneakers): ?>
            <p>Aucune sneaker n’est disponible.</p>
        <?php else: foreach ($sneakers as $sneaker):
            $cheminImage = trim(str_replace('\\', '/', (string) ($sneaker['image'] ?? '')), '/');
            $urlImage = $cheminImage === '' ? '' : '../public/' . $cheminImage;
            $nomJoueur = trim($sneaker['first_name'] . ' ' . $sneaker['last_name']);
            $lienJoueur = 'player.php?' . http_build_query(['id' => $sneaker['player_id']]);
        ?>
            <article class="carousel-card">
                <a href="<?= htmlspecialchars($lienJoueur, ENT_QUOTES, 'UTF-8') ?>" aria-label="Voir le profil de <?= htmlspecialchars($nomJoueur, ENT_QUOTES, 'UTF-8') ?>">
                    <?php if ($urlImage !== ''): ?>
                        <img src="<?= htmlspecialchars($urlImage, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($sneaker['name'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                </a>
                <h3><?= htmlspecialchars($sneaker['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p><?= htmlspecialchars($sneaker['brand'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($sneaker['size'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($sneaker['color'], ENT_QUOTES, 'UTF-8') ?></p>
                <p><?= number_format((float) $sneaker['price'], 2, ',', ' ') ?> €</p>
                <p>Joueur : <?= htmlspecialchars($nomJoueur, ENT_QUOTES, 'UTF-8') ?></p>
                <?php if ((int) $sneaker['stock'] < 1): ?>
                    <p>Rupture de stock</p>
                <?php endif; ?>
            </article>
        <?php endforeach; endif; ?>
    </div>
    <button class="bouton-carousel" type="button" onclick="defiler('sneakers', 1)" aria-label="Défiler les sneakers vers la droite">&#10095;</button>
</div>
