
<?php
// Échappe les données affichées dans le HTML.
$escape = static fn ($value): string => htmlspecialchars(
    (string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'
);
$requestAssetPath = htmlspecialchars(getApplicationBasePath() . '/', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Demande d'expertise - Star Sneakers</title>
    <link rel="stylesheet" href="<?= $requestAssetPath ?>style/expertise-request.css?v=2">
    <script src="<?= $requestAssetPath ?>js/expertise-request.js?v=2" defer></script>
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="expertise-request-page">
    <header class="request-heading">
        <nav aria-label="Fil d’Ariane"><a href="?page=home">Accueil</a><span aria-hidden="true">/</span><span aria-current="page">Expertise</span></nav>
        <div class="request-title-row"><div><h1>Faites authentifier vos sneakers</h1><p>Confiez votre paire à nos experts pour obtenir une évaluation et, si elle est authentique, son certificat.</p></div><a class="request-account-link" href="?page=expertiseTracking">Mes expertises</a></div>
    </header>
    <?php if ($errorMessage !== ''): ?><p class="request-message request-error" role="alert"><?= $escape($errorMessage) ?></p><?php endif; ?>
    <?php if ($successMessage !== ''): ?><p class="request-message" role="status"><?= $escape($successMessage) ?></p><?php endif; ?>
    <div class="request-layout">
        <section class="request-form-panel" aria-labelledby="request-form-title">
            <h2 id="request-form-title">Votre paire</h2>
            <p class="request-required-note"><span aria-hidden="true">*</span> Champs obligatoires</p>
            <form method="post" action="<?= htmlspecialchars(($siteBasePath ?? '') . '/demander-expertise', ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <div class="request-fields">
                    <p><label for="brand">Marque <span aria-hidden="true">*</span></label><input id="brand" name="brand" type="text" maxlength="100" value="<?= $escape($brand) ?>" placeholder="Ex. Nike, Adidas, Reebok" autocomplete="organization" required></p>
                    <p><label for="model">Modèle <span aria-hidden="true">*</span></label><input id="model" name="model" type="text" maxlength="150" value="<?= $escape($model) ?>" placeholder="Ex. Air Jordan 1 High" required></p>
                    <p><label for="size">Pointure <span aria-hidden="true">*</span></label><input id="size" name="size" type="text" maxlength="20" value="<?= $escape($size) ?>" placeholder="Ex. 42" required></p>
                    <p class="request-email-field"><label for="email">E-mail du compte</label><input id="email" type="email" value="<?= $escape($email) ?>" readonly aria-describedby="email-help"><small id="email-help">Adresse associée à votre compte confirmé.</small></p>
                    <p class="request-description"><label for="description">Description <span>(facultative)</span></label><textarea id="description" name="description" rows="5" maxlength="4000" placeholder="État, détails ou particularités de la paire…"><?= $escape($description) ?></textarea></p>
                </div>
                <button class="request-submit" type="submit"><span>Envoyer ma demande d’expertise</span><span aria-hidden="true">&#8594;</span></button>
            </form>
        </section>
        <aside class="request-service" aria-label="Le service d’expertise Star Sneakers">
            <img class="request-service-image" src="<?= $requestAssetPath ?>images/teams/image-authenticit%C3%A9.png" alt="Expertise d’une sneaker" loading="lazy" decoding="async">
            <div class="request-process"><h2>Comment ça marche&nbsp;?</h2><ol>
                <li><span aria-hidden="true">01</span><div><h3>Envoyez votre demande</h3><p>Décrivez la paire que vous souhaitez faire examiner.</p></div></li>
                <li><span aria-hidden="true">02</span><div><h3>Un expert analyse votre paire</h3><p>Votre demande est prise en charge par un expert.</p></div></li>
                <li><span aria-hidden="true">03</span><div><h3>Consultez le résultat</h3><p>Retrouvez le certificat dans votre espace si l’authenticité est confirmée.</p></div></li>
            </ol></div>
        </aside>
    </div>
    <p class="request-home-link"><a href="?page=home">&#8592; Retour à l’accueil</a></p>
</main>
</body>
</html>
