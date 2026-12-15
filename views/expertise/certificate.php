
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
    <title>Certificat d'authenticité - Star Sneakers</title>
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<link rel="stylesheet" href="<?= $sitePublicPath ?>style/expertise-dashboard.css?v=2">
<main class="certificate-page">
    <p class="certificate-kicker">Star Sneakers · Expertise</p>
    <h1>Certificat d'authenticité</h1>
    <p class="certificate-intro">Retrouvez les informations de votre certificat et téléchargez-le au format PDF.</p>

    <?php if ($successMessage !== ''): ?>
        <p class="certificate-notice" role="status"><?= $escape($successMessage) ?></p>
    <?php endif; ?>

    <section class="certificate-card" aria-labelledby="certificate-details-title">
    <div class="certificate-card-heading">
        <h2 id="certificate-details-title">Détails du certificat</h2>
        <span class="certificate-badge">Authentique</span>
    </div>
    <dl class="certificate-details">
        <div>
        <dt>Numéro du certificat</dt>
        <dd><?= $escape($certificate['certificate_number']) ?></dd>
        </div><div>
        <dt>Marque</dt>
        <dd><?= $escape($expertise['brand']) ?></dd>
        </div><div>
        <dt>Modèle</dt>
        <dd><?= $escape($expertise['model']) ?></dd>
        </div><div>
        <dt>Pointure</dt>
        <dd><?= $escape($expertise['size']) ?></dd>
        </div><div>
        <dt>Conclusion</dt>
        <dd>Authentique</dd>
        </div><div>
        <dt>Date du certificat</dt>
        <dd><?= $escape($certificate['date']) ?></dd>
        </div>
    </dl>

    <!-- Le PDF est servi uniquement par le contrôleur sécurisé. -->
    <div class="certificate-actions">
    <a class="dashboard-primary" href="?page=expertiseDownload&amp;id=<?= (int) $expertiseId ?>">Télécharger le certificat PDF</a>

    <?php if ($role === 'expert'): ?>
        <a class="certificate-secondary" href="?page=expertiseNotification&amp;id=<?= (int) $expertiseId ?>">Notifier le client</a>
    <?php endif; ?>
    </div>
    </section>

    <nav class="certificate-back" aria-label="Navigation du certificat">
        <a href="?page=expertiseTracking">← Retour au suivi des expertises</a>
        <a href="?page=home">Retour à l'accueil</a>
    </nav>
</main>
</body>
</html>
