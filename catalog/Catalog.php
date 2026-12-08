<?php session_start(); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catalogue Star Sneakers</title>
    <link rel="stylesheet" href="../public/style/style.css">
    <link rel="stylesheet" href="../public/style/carrousels.css">
</head>
<body>
    <?php require_once __DIR__ . '/../views/layouts/header.php'; ?>
    <?php require_once __DIR__ . '/../views/layouts/navbar.php'; ?>
    <h1>Catalogue Star Sneakers</h1>
    <?php include __DIR__ . '/../views/layouts/carrousel-teams.php'; ?>
    <?php include __DIR__ . '/../views/layouts/carrousel-players.php'; ?>
    <?php include __DIR__ . '/../views/layouts/carrousel-sneakers.php'; ?>
    <?php include __DIR__ . '/../views/layouts/footer.php'; ?>
    <script src="../public/js/carroussel.js"></script>
</body>
</html>
