<?php require __DIR__ . '/../layouts/header.php'; ?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>players</title>

    <script src="js/carroussel.js" defer></script>
<link rel="stylesheet" href="style/carrousels.css">

</head>
<body>
<div class="carousel">
    <button class="bouton-carousel" type="button" onclick="defiler('allplayers', -1)" aria-label="Défiler vers la gauche">&#10094;</button>
    <div class="carousel-track" id="allplayers">
        <?php if (empty($players)): ?>
            <p>Aucun joueur disponible.</p>
        <?php else: ?>
            <?php foreach ($players as $player): ?>
    <article class="carousel-card">
      <a href="?page=sneakersbyplayer&amp;id=<?= (int) $player['id'] ?>">
            <img
                src="<?= htmlspecialchars($player['image'], ENT_QUOTES, 'UTF-8') ?>"
                alt="<?= htmlspecialchars($player['first_name'], ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars($player['last_name'], ENT_QUOTES, 'UTF-8') ?>"
                 >

        </a>
        </article>
        <?php endforeach; ?>
         <?php endif; ?>
     
    </div>
    
    <button class="bouton-carousel" type="button" onclick="defiler('allplayers', 1)"
     aria-label="Défiler vers la droite">&#10095;</button>
</div>


</body>
</html>
