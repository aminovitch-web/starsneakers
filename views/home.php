
<h1>Star Sneakers</h1>

<?php if (isset($_SESSION['user_id'])): ?>

    <p>
        Bienvenue,
        <?= htmlspecialchars(
            $_SESSION['first_name'],
            ENT_QUOTES,
            'UTF-8'
        ) ?>
    </p>

    <form method="POST" action="?page=logout">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(
                $_SESSION['csrfToken'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
        >

        <button type="submit">
            Se déconnecter
        </button>

    </form>

<?php else: ?>

    <a href="?page=login">Se connecter</a>
    <a href="?page=register">S'inscrire</a>

<?php endif; ?>
