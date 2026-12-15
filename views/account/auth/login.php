<?php require __DIR__ . '/../../layouts/header.php'; ?>
<link
    rel="stylesheet"
    href="<?= $sitePublicPath ?>style/login.css?v=<?= filemtime(__DIR__ . '/../../../public/style/login.css') ?>"
>

<h1>Connexion</h1>

<?php if ($successMessage !== ''): ?>

    <p>
        <?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?>
    </p>

<?php endif; ?>

<?php if ($errorMessage !== ''): ?>

    <p>
        <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
    </p>

<?php endif; ?>

<form method="POST" action="?page=login">

    <input
        type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
    >

    <label for="email">Adresse e-mail</label>

    <input
        type="email"
        id="email"
        name="email"
        value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
        required
    >

    <label for="password">Mot de passe</label>

    <input
        type="password"
        id="password"
        name="password"
        required
    >

    <button type="submit">
        Se connecter
    </button>

</form>

<p>
    Vous n'avez pas de compte ?
    <a href="?page=register">S'inscrire</a>
</p>
