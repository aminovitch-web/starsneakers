<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title>Accueil - Star Sneakers</title>
    <link rel="stylesheet" href="style/style.css">
    <link rel="stylesheet" href="../home.css">

</head>
<body>

    <?php
    $skipSiteStylesheet = true;
    require __DIR__ . '/layouts/header.php';
    ?>

    <section class="hero-accueil" aria-labelledby="titre-accueil">
        <div class="contenu-hero">
            <p class="hero-kicker">L'esprit du basket <span aria-hidden="true">/</span> La culture sneaker</p>
            <h1 id="titre-accueil">Bienvenue dans<br><span>l'univers Star Sneakers</span></h1>
            <p class="hero-intro">
                Découvre les paires, les joueurs et les histoires qui inspirent notre collection.
            </p>

            <?php if (isset($_SESSION['user_id'])): ?>
                <p class="hero-greeting">
                    Bonjour,
                    <?= htmlspecialchars(
                        (string) ($_SESSION['first_name'] ?? ''),
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    ) ?>
                </p>
            <?php endif; ?>

            <a class="hero-cta" href="?page=allCatalog">
                Explorer la collection <span aria-hidden="true">&#8594;</span>
            </a>
        </div>
    </section>

    <main>
        <section class="catalogue-accueil">
            <h2>Découvrez notre catalogue</h2>
            <a class="bouton-catalogue" href="?page=allCatalog">
                Voir le catalogue complet
            </a>
        </section>

        <section class="pages-infos-accueil" aria-labelledby="pages-infos-titre">
            <h2 id="pages-infos-titre">En savoir plus</h2>
            <div class="grille-pages-infos">
                <a class="carte-page-info" href="../a-propos.php">
                    <h3>À propos</h3>
                    <p>Découvre l’histoire et les valeurs de StarSneakers.</p>
                    <span>Découvrir</span>
                </a>
                <a class="carte-page-info" href="../contact.php">
                    <h3>Contact</h3>
                    <p>Une question ? Notre équipe est à ton écoute.</p>
                    <span>Nous contacter</span>
                </a>
                <a class="carte-page-info" href="../mentions-legales.php">
                    <h3>Mentions légales</h3>
                    <p>Consulte les informations légales du site.</p>
                    <span>Lire les mentions</span>
                </a>
            </div>
        </section>

    </main>

    <?php require __DIR__ . '/layouts/footer.php'; ?>

</body>

</html>

