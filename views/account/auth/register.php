<h1>Inscription</h1>

<?php if ($errorMessage !== ''): ?>
    <p><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<form method="POST" action="?page=register">

    <input
        type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
    >

    <input type="text" name="first_name" placeholder="Prénom">

    <input type="text" name="last_name" placeholder="Nom">

    <input type="email" name="email" placeholder="E-mail">

    <input type="password" name="password" placeholder="Mot de passe">

    <input type="password" name="confirm_password" placeholder="Confirmation">

    <button type="submit">S'inscrire</button>

</form>