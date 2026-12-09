<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>Accueil - Star Sneakers</title>


</head>

<body>

    <?php require __DIR__ . '/layouts/header.php'; ?>

    <main>

        <h1>Bienvenue sur Star Sneakers</h1>

        <?php if (isset($_SESSION['user_id'])): ?>

            <p>
                Bonjour,
                <?= htmlspecialchars(
                    (string) ($_SESSION['first_name'] ?? ''),
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                ) ?>
            </p>

        <?php else: ?>

            <p>
                Découvrez notre catalogue de sneakers
                et notre service d'expertise.
            </p>

        <?php endif; ?>

    </main>

    <?php require __DIR__ . '/layouts/footer.php'; ?>

</body>

</html>
