<?php require __DIR__ . '/../../layouts/header.php'; ?>
<link
    rel="stylesheet"
    href="<?= $sitePublicPath ?>style/login.css?v=<?= filemtime(__DIR__ . '/../../../public/style/login.css') ?>"
>

<main class="login-page">
    <section class="login-intro" aria-label="Bienvenue chez Star Sneakers">
        <p class="login-eyebrow">NBA · SNEAKERS · AUTHENTICITÉ</p>
        <h1>Rejoignez<br>StarSneakers</h1>
        <span class="login-gold-rule" aria-hidden="true"></span>
        <p>Gérez vos commandes, suivez vos coups de cœur et accédez à des pièces exclusives.</p>
    </section>

    <section class="login-panel" aria-labelledby="login-title">
        <div class="login-panel-heading">
            <h2 id="login-title">Connexion</h2>
            <span class="login-gold-rule" aria-hidden="true"></span>
            <p>Accédez à votre compte StarSneakers</p>
        </div>

        <?php if ($successMessage !== ''): ?>
            <p class="login-message login-success" role="status"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if ($errorMessage !== ''): ?>
            <p class="login-message login-error" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="POST" action="?page=login">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <label for="email"><span aria-hidden="true">✉</span> Adresse e-mail</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" autocomplete="email" required>

            <label for="password"><span aria-hidden="true">♙</span> Mot de passe</label>
            <input type="password" id="password" name="password" autocomplete="current-password" required>

            <button type="submit">Se connecter <span aria-hidden="true">→</span></button>
        </form>

        <p class="login-register">Vous n’avez pas de compte ? <a href="?page=register">S’inscrire</a></p>
    </section>

    <aside class="login-benefits" aria-label="Les avantages Star Sneakers">
        <div class="login-benefit"><span aria-hidden="true">♧</span><strong>Collections<br>exclusives</strong></div>
        <div class="login-benefit"><span aria-hidden="true">✓</span><strong>Authenticité<br>garantie</strong></div>
        <div class="login-benefit"><span aria-hidden="true">➜</span><strong>Livraison<br>sécurisée</strong></div>
    </aside>
</main>
