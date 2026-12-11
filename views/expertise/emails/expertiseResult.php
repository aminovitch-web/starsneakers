<?php
$escape = static fn ($value): string => htmlspecialchars(
    (string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'
);
$expertise = $data['expertise'];
$certificate = $data['certificate'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Résultat de votre expertise</title>
</head>
<body>
    <h1>Résultat de votre expertise</h1>
    <p>Bonjour <?= $escape($data['first_name']) ?>,</p>
    <p>L’expertise a confirmé l’authenticité de votre paire de sneakers.</p>

    <dl>
        <dt>Marque et modèle</dt>
        <dd><?= $escape($expertise['brand']) ?> <?= $escape($expertise['model']) ?></dd>
        <dt>Pointure</dt>
        <dd><?= $escape($expertise['size']) ?></dd>
        <dt>Numéro du certificat</dt>
        <dd><?= $escape($certificate['certificate_number']) ?></dd>
    </dl>

    <p>Retrouvez votre certificat dans la rubrique <strong>Mes expertises</strong> de votre compte.</p>
    <p>L’équipe Star Sneakers</p>
</body>
</html>
