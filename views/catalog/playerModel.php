<?php

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sneakers Player</title>
</head>
<body>

  <?php if (empty($players)): ?>
    <p>Aucun joueur disponible.</p>
    <?php else: ?>
    <?php foreach ($players as $player): ?>
        <h1>Joueur: <?= htmlspecialchars($player['first_name'], ENT_QUOTES, 'UTF-8') ?> 
                    <?= htmlspecialchars($player['last_name'], ENT_QUOTES, 'UTF-8') ?></h1>
        <img src="<?= htmlspecialchars($player['image'], ENT_QUOTES, 'UTF-8') ?>" alt="Joueur">
<?php endforeach; ?>
<?php endif; ?>
    
</body>
</html>