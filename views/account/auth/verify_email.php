<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation de l’adresse e-mail — Star Sneakers</title>
    <link rel="stylesheet" href="style/email-verification.css">
</head>
<body>
<?php require __DIR__ . '/../../layouts/header.php'; ?>

<main class="email-verification-page">
    <p class="verification-eyebrow">Star Sneakers · Sécurité du compte</p>
    <h1>Confirmer mon adresse e-mail</h1>

    <?php if ($errorMessage !== ''): ?>
        <p class="verification-error" role="alert">
            <?= htmlspecialchars($errorMessage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
        </p>
        <p>Tu peux demander un nouveau lien depuis l’écran d’inscription en attente.</p>
        <a class="verification-link" href="?page=login">Retour à la connexion</a>
    <?php else: ?>
        <p>Ton lien est valide. Confirme ton adresse pour activer ton compte.</p>
        <form method="POST" action="<?= htmlspecialchars(($siteBasePath ?? '') . '/verification-email', ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <button type="submit">Confirmer mon adresse e-mail</button>
        </form>
        <p class="verification-note">Cette confirmation manuelle évite qu’un aperçu automatique de ta messagerie active le compte à ta place.</p>
    <?php endif; ?>
</main>
</body>
</html>
