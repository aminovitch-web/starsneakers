<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Confirmation de votre inscription</title>
</head>
<body>

    <h1>Bienvenue sur Star Sneakers !</h1>

    <p>Bonjour <?= htmlspecialchars($firstName) ?>,</p>

    <p>Merci pour votre inscription.</p>

    <p>Ouvrez le lien ci-dessous, puis confirmez votre adresse sur la page qui s’affiche.</p>

    <p>
        <a href="<?= htmlspecialchars($verificationLink, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            Ouvrir la confirmation
        </a>
    </p>

    <p>Ce lien est valable pendant 24 heures.</p>

    <p>Si vous n'êtes pas à l'origine de cette inscription,
       vous pouvez ignorer cet e-mail.</p>

    <p>L'équipe Star Sneakers</p>

</body>
</html>
