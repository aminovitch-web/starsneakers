<?php require __DIR__ . '/../../layouts/header.php'; ?>
<link
    rel="stylesheet"
    href="<?= $sitePublicPath ?>style/register.css?v=<?= filemtime(__DIR__ . '/../../../public/style/register.css') ?>"
>
<?php if (!$isPending): ?>

    <h1>Inscription</h1>

<?php else: ?>

    <h1>Confirmez votre inscription</h1>

<?php endif; ?>


<!-- Affichage des messages d'erreur. -->

<?php if ($errorMessage !== ''): ?>

    <p>
        <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
    </p>

<?php endif; ?>


<!-- Affichage du message après inscription ou renvoi. -->

<?php if ($registrationMessage !== ''): ?>

    <p>
        <?= htmlspecialchars($registrationMessage, ENT_QUOTES, 'UTF-8') ?>
    </p>

<?php endif; ?>


<?php if (!$isPending): ?>

    <!-- Formulaire d'inscription. -->

    <form class="register-form" method="POST" action="<?= htmlspecialchars(($siteBasePath ?? '') . '/inscription', ENT_QUOTES, 'UTF-8') ?>">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="first_name">Prénom</label>

        <input
            type="text"
            id="first_name"
            name="first_name"
            value="<?= htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <label for="last_name">Nom</label>

        <input
            type="text"
            id="last_name"
            name="last_name"
            value="<?= htmlspecialchars($lastName, ENT_QUOTES, 'UTF-8') ?>"
            required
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

        <label for="confirm_password">
            Confirmation du mot de passe
        </label>

        <input
            type="password"
            id="confirm_password"
            name="confirm_password"
            required
        >

        <button type="submit">
            S'inscrire
        </button>

    </form>

    <!-- Accès à la page de connexion. -->

    <p>
        Vous avez déjà un compte ?
        <a href="<?= htmlspecialchars(($siteBasePath ?? '') . '/connexion', ENT_QUOTES, 'UTF-8') ?>">Se connecter</a>
    </p>

<?php else: ?>

    <!-- Étape de confirmation après inscription. -->

    <p>
        Consultez votre boîte e-mail pour confirmer votre compte.
    </p>

    <p>
        Le lien de confirmation est valable pendant 24 heures.
    </p>

    <!-- Information sur la conservation de l'inscription. -->

    <p>
        Sans confirmation ni demande de renvoi,
        votre inscription sera supprimée 48 heures
        après l'envoi du dernier lien.
    </p>

    <h2>Vous n'avez pas reçu votre e-mail ?</h2>

    <p>
        Pensez à vérifier vos courriers indésirables
        avant de demander un nouveau lien.
    </p>

    <!-- Formulaire de renvoi du lien. -->

    <form class="resend-verification-form" method="POST" action="<?= htmlspecialchars(($siteBasePath ?? '') . '/renvoyer-verification', ENT_QUOTES, 'UTF-8') ?>">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="resend_email">Adresse e-mail</label>

        <!-- L'adresse correspond à l'inscription en cours. -->

        <input
            type="email"
            id="resend_email"
            name="email"
            value="<?= htmlspecialchars($resendEmail, ENT_QUOTES, 'UTF-8') ?>"
            readonly
            required
        >

        <button type="submit">
            Renvoyer le lien de confirmation
        </button>

    </form>

    <!-- Retour vers la connexion. -->

    <p>
        Vous avez déjà confirmé votre adresse e-mail ?
        <a href="<?= htmlspecialchars(($siteBasePath ?? '') . '/connexion', ENT_QUOTES, 'UTF-8') ?>">Se connecter</a>
    </p>

    <!-- Retour vers une nouvelle inscription. -->

    <p>
        <a href="<?= htmlspecialchars(($siteBasePath ?? '') . '/inscription', ENT_QUOTES, 'UTF-8') ?>">
            Retour à l'inscription
        </a>
    </p>

<?php endif; ?>
