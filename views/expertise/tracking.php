
<?php
$escape = static fn ($value): string => htmlspecialchars(
    (string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'
);

// Libellés correspondant aux trois statuts SQL.
$statusLabels = [
    'pending' => 'En attente',
    'in_progress' => 'En cours',
    'completed' => 'Terminée'
];

$resultLabels = [
    'authentic' => 'Authentique',
    'not_authentic' => 'Non authentique'
];

// Indexe les certificats du client par identifiant d'expertise.
$certificatesByExpertise = array_column($certificates, null, 'expertise_id');

if ($role === 'client') {
    require __DIR__ . '/client-tracking.php';
    return;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Suivi des expertises - Star Sneakers</title>
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="expertise-tracking">
    <h1><?= $role === 'expert' ? 'Gestion des expertises' : 'Mes expertises' ?></h1>

    <?php if ($successMessage !== ''): ?>
        <p role="status"><?= $escape($successMessage) ?></p>
    <?php endif; ?>

    <?php if ($role === 'client'): ?>
        <p class="expertise-tracking-action"><a href="?page=expertiseRequest">Créer une demande</a></p>
    <?php elseif ($role === 'expert'): ?>
        <section>
            <h2>Demandes disponibles</h2>
            <?php if ($pendingExpertises === []): ?>
                <p>Aucune demande disponible.</p>
            <?php endif; ?>

            <?php foreach ($pendingExpertises as $pending): ?>
                <article class="expertise-ticket">
                    <h3>Demande n° <?= (int) $pending['id'] ?></h3>
                    <p><?= $escape($pending['brand']) ?> <?= $escape($pending['model']) ?></p>
                    <p>Pointure : <?= $escape($pending['size']) ?></p>
                    <p>Description : <?= nl2br($escape($pending['description'])) ?></p>

                    <form method="post" action="<?= htmlspecialchars(($siteBasePath ?? '') . '/expertises/affecter', ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= (int) $pending['id'] ?>">
                        <button type="submit">Prendre en charge</button>
                    </form>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <section>
        <h2><?= $role === 'expert' ? 'Demandes attribuées' : 'Mes demandes' ?></h2>
        <?php if ($expertises === []): ?>
            <p>Aucune expertise à afficher.</p>
        <?php endif; ?>

        <?php foreach ($expertises as $item): ?>
            <?php
            $id = (int) $item['id'];
            $result = $item['result'] ?? null;
            ?>
            <article class="expertise-ticket">
                <h3>Demande n° <?= $id ?></h3>
                <p><?= $escape($item['brand']) ?> <?= $escape($item['model']) ?></p>
                <p>Pointure : <?= $escape($item['size']) ?></p>
                <p>Description : <?= nl2br($escape($item['description'])) ?></p>
                <p class="expertise-ticket-status">Statut : <strong><?= $escape($statusLabels[$item['status']] ?? 'Inconnu') ?></strong></p>

                <?php if ($item['status'] === 'completed' && isset($resultLabels[$result])): ?>
                    <p>Résultat <strong><?= $resultLabels[$result] ?></strong></p>
                    <?php if (($item['observations'] ?? '') !== ''): ?>
                        <p>Observations : <?= nl2br($escape($item['observations'])) ?></p>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($role === 'expert' && $item['status'] === 'in_progress'): ?>
                    <form method="post" action="<?= htmlspecialchars(($siteBasePath ?? '') . '/expertises/terminer', ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <fieldset>
                            <legend>Résultat de l'expertise</legend>
                            <label>
                                <input type="radio" name="result" value="authentic" required>
                                Authentique
                            </label><br>
                            <label>
                                <input type="radio" name="result" value="not_authentic">
                                Non authentique
                            </label>
                            <p>
                                <label for="observations-<?= $id ?>">Observations (350 caractères maximum)</label><br>
                                <textarea id="observations-<?= $id ?>" name="observations"
                                          rows="4" maxlength="350" required></textarea>
                            </p>
                            <button type="submit">Finaliser l’expertise</button>
                        </fieldset>
                    </form>
                <?php elseif ($item['status'] === 'completed' && $result !== 'not_authentic'): ?>
                    <?php if ($role === 'expert' || isset($certificatesByExpertise[$id])): ?>
                        <p><a href="?page=expertiseCertificate&amp;id=<?= $id ?>">Consulter le certificat</a></p>
                    <?php else: ?>
                        <p>Aucun certificat disponible.</p>
                    <?php endif; ?>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>

    <p><a href="?page=home">Retour à l'accueil</a></p>
</main>
</body>
</html>
