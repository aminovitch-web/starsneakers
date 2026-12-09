<?php require __DIR__ . '/../../layouts/header.php'; ?>

<h1>Confirmation de votre adresse e-mail</h1>

<?php if ($errorMessage !== ''): ?>

    <p>
        <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
    </p>

<?php else: ?>

    <p>Cliquez sur le bouton pour confirmer votre adresse e-mail.</p>

    <form method="POST" action="?page=verifyEmail">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
        >

        <input
            type="hidden"
            name="token"
            value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>"
        >

        <button type="submit">
            Confirmer mon adresse e-mail
        </button>

    </form>

<?php endif; ?>

<a href="?page=login">Retour à la connexion</a>
