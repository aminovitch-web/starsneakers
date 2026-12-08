<?php session_start(); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des joueurs</title>
    <link rel="stylesheet" href="../public/style/carrousels.css">
    <link rel="stylesheet" href="../public/style/style.css">
</head>
<body>
    <?php require_once __DIR__ . '/../views/layouts/header.php'; ?>
    <?php require_once __DIR__ . '/../views/layouts/navbar.php'; ?>
    <h1>Liste des joueurs</h1>
    <p>Voici la liste des joueurs disponibles :</p>
    <?php include __DIR__ . '/../views/layouts/carrousel-players.php'; ?>
    <p><a href="teams.php">Voir la liste des équipes</a></p>
    <script src="../public/js/carroussel.js"></script>

    <?php include __DIR__ . '/../views/layouts/footer.php'; ?>
</body>
</html>
