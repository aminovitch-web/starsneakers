<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Joueurs</title>
    <link
        rel="stylesheet"
        href="style/carrousels.css?v=<?= filemtime(__DIR__ . '/../../public/style/carrousels.css') ?>"
    >
    <script src="js/carroussel.js" defer></script>
    <script src="js/catalogSearch.js" defer></script>
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="teams-page">
    <h1>Joueurs</h1>
    <?php require __DIR__ . '/../layouts/searchbarPlayer.php'; ?>
    <?php require __DIR__ . '/../components/carousels/players.php'; ?>
</main>
</body>
</html>
