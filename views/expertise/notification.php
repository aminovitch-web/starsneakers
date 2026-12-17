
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
    <title>Notification du résultat - Star Sneakers</title>
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main>
    <h1>Notifier le client</h1>

    <?php if ($successMessage !== ''): ?>
        <p role="status"><?= $escape($successMessage) ?></p>
    <?php endif; ?>

    <p>Expertise n° <?= (int) $expertiseId ?></p>
    <p>Certificat : <?= $escape($certificate['certificate_number']) ?></p>

    <form method="post" action="<?= htmlspecialchars(($siteBasePath ?? '') . '/expertises/' . (int) $expertiseId . '/notifier', ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
        <input type="hidden" name="id" value="<?= (int) $expertiseId ?>">
        <p>
            <label for="recipient">Destinataire</label><br>
            <input id="recipient" type="email" value="<?= $escape($email) ?>" readonly>
        </p>
        <p><strong>Objet :</strong> Votre paire a été authentifiée — Star Sneakers</p>

        <h2>Aperçu du message</h2>
        <!-- Le contenu HTML du template est isolé dans une iframe sans scripts. -->
        <iframe title="Aperçu de l'e-mail" sandbox
                srcdoc="<?= $escape($emailBody) ?>" style="width: 100%; height: 320px;"></iframe>

        <p><button type="submit">Envoyer le message au client</button></p>
    </form>

    <p><a href="?page=expertiseCertificate&amp;id=<?= (int) $expertiseId ?>">Retour au certificat</a></p>
    <p><a href="?page=expertiseTracking">Retour au suivi des expertises</a></p>
</main>
</body>
</html>
