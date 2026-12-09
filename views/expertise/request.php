
<?php
// Échappe les données affichées dans le HTML.
$escape = static fn ($value): string => htmlspecialchars(
    (string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'
);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Demande d'expertise - Star Sneakers</title>
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<main>
    <h1>Demande d'expertise</h1>
    <p>Faites vérifier l'authenticité de votre paire de sneakers.</p>

    <?php if ($errorMessage !== ''): ?>
        <p role="alert"><?= $escape($errorMessage) ?></p>
    <?php endif; ?>
    <?php if ($successMessage !== ''): ?>
        <p role="status"><?= $escape($successMessage) ?></p>
    <?php endif; ?>

    <form method="post" action="?page=expertiseRequest">
        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">

        <p>
            <label for="brand">Marque</label><br>
            <input id="brand" name="brand" type="text" maxlength="100"
                   value="<?= $escape($brand) ?>" required>
        </p>
        <p>
            <label for="model">Modèle</label><br>
            <input id="model" name="model" type="text" maxlength="150"
                   value="<?= $escape($model) ?>" required>
        </p>
        <p>
            <label for="size">Pointure</label><br>
            <input id="size" name="size" type="text" maxlength="20"
                   value="<?= $escape($size) ?>" required>
        </p>
        <p>
            <label for="description">Description (facultative)</label><br>
            <textarea id="description" name="description" rows="5"
                      maxlength="4000"><?= $escape($description) ?></textarea>
        </p>
        <p>
            <label for="email">Adresse e-mail de votre compte</label><br>
            <input id="email" type="email" value="<?= $escape($email) ?>" readonly>
        </p>
        <button type="submit">Envoyer ma demande d'expertise</button>
    </form>

    <p><a href="?page=expertiseTracking">Consulter mes demandes</a></p>
    <p><a href="?page=home">Retour à l'accueil</a></p>
</main>
</body>
</html>
