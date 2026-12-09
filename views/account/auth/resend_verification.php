<?php require __DIR__ . '/../../layouts/header.php'; ?>

<main>
    <h1>Renvoyer le lien de confirmation</h1>
    <p role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>

    <?php if (isset($_SESSION['pendingRegistrationUserId'], $_SESSION['registrationEmail'])): ?>
        <a href="?page=register&amp;pending=1">Retour à la confirmation de l’inscription</a>
    <?php else: ?>
        <a href="?page=login">Se connecter pour reprendre mon inscription</a>
    <?php endif; ?>
</main>
