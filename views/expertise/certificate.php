
<?php
$escape = static fn ($value): string => htmlspecialchars(
    (string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'
);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Certificat d'authenticité - Star Sneakers</title>
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main>
    <h1>Certificat d'authenticité</h1>

    <?php if ($successMessage !== ''): ?>
        <p role="status"><?= $escape($successMessage) ?></p>
    <?php endif; ?>

    <dl>
        <dt>Numéro du certificat</dt>
        <dd><?= $escape($certificate['certificate_number']) ?></dd>
        <dt>Marque</dt>
        <dd><?= $escape($expertise['brand']) ?></dd>
        <dt>Modèle</dt>
        <dd><?= $escape($expertise['model']) ?></dd>
        <dt>Pointure</dt>
        <dd><?= $escape($expertise['size']) ?></dd>
        <dt>Conclusion</dt>
        <dd>Authentique</dd>
        <dt>Date du certificat</dt>
        <dd><?= $escape($certificate['date']) ?></dd>
    </dl>

    <!-- Le PDF est servi uniquement par le contrôleur sécurisé. -->
    <p><a href="?page=expertiseDownload&amp;id=<?= (int) $expertiseId ?>">Télécharger le certificat PDF</a></p>

    <?php if ($role === 'expert'): ?>
        <p><a href="?page=expertiseNotification&amp;id=<?= (int) $expertiseId ?>">Notifier le client</a></p>
    <?php endif; ?>

    <p><a href="?page=expertiseTracking">Retour au suivi des expertises</a></p>
    <p><a href="?page=home">Retour à l'accueil</a></p>
</main>
</body>
</html>
