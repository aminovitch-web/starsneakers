<?php
session_start();





?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../public/style/style.css">
    <title>Document</title>
</head>
<body>
    <?php require_once __DIR__ . '/../views/layouts/header.php'; ?>
    <?php require_once __DIR__ . '/../views/layouts/navbar.php'; ?>
    <h1>Ajouter une paire de chaussures</h1>

<form action="addsneakers.php" method="POST" enctype="multipart/form-data">
    <label for="joueur">Joueur</label>
    <select id="joueur" name="joueur" required>
        <!-- Options générées à partir des dossiers de joueurs -->
    </select>

    <label for="image">Image de la chaussure (WebP)</label>
    <input
        id="image"
        type="file"
        name="image"
        accept="image/webp"
        required
    >

    <button type="submit">Ajouter la chaussure</button>
</form>

</body>
</html>