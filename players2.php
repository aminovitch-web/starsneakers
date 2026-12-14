 <?php require __DIR__ . '/../layouts/header.php'; ?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>StarSneakers - Nos joueurs</title>

    <script src="js/carroussel.js" defer></script>

    <link rel="stylesheet" href="style/carrousels.css">
    <link rel="stylesheet" href="style/players2.css">

</head>

<body class="page-players">

    <!-- Banderole -->

    <section class="banderole-players">

        <img
            src="images/playersteam/Collection%20de%20baskets%20premium%20sous%20projecteurs.png"
            alt="Collection de sneakers StarSneakers"
        >

    </section>

    <!-- Nouveautés -->

    <section class="nouveautes">

        <h1>Nouveautés</h1>

        <div class="ligne-doree"></div>

        <p>
            Découvrez notre collection de sneakers dédicacées
            par les plus grands joueurs de basketball.
            Des pièces uniques pour les passionnés
            et les collectionneurs.
        </p>

    </section>

    <!-- Nos joueurs -->

    <section class="presentation-players">

        <h2>Nos joueurs</h2>

        <div class="ligne-doree"></div>

        <p>
            Retrouvez vos joueurs préférés et découvrez
            leurs sneakers de collection.
        </p>

    </section>

    <!-- Carrousel de ton collègue -->

    <div class="carousel">

        <button class="bouton-carousel" type="button"
                onclick="defiler('allplayers', -1)"
                aria-label="Défiler vers la gauche">
            &#10094;
        </button>

        <div class="carousel-track" id="allplayers">

            <?php if (empty($players)): ?>

                <p>Aucun joueur disponible.</p>

            <?php else: ?>

                <?php foreach ($players as $player): ?>

                    <?php $playerName = $player['first_name'] . ' ' . $player['last_name']; ?>

                    <article class="carousel-card">

                        <a href="?page=sneakersbyplayer&amp;id=<?= (int) $player['id'] ?>">

                            <img
                                src="<?= htmlspecialchars($player['image_pub'], ENT_QUOTES, 'UTF-8') ?>"
                                alt="Portrait de <?= htmlspecialchars($playerName, ENT_QUOTES, 'UTF-8') ?>"
                            >

                            <h2>
                                <?= htmlspecialchars($playerName, ENT_QUOTES, 'UTF-8') ?>
                            </h2>

                            <p>
                                Équipe : <?= htmlspecialchars($player['team_name'] ?? 'Non renseignée', ENT_QUOTES, 'UTF-8') ?>
                            </p>

                        </a>

                    </article>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

        <button class="bouton-carousel" type="button"
                onclick="defiler('allplayers', 1)"
                aria-label="Défiler vers la droite">
            &#10095;
        </button>

    </div>

</body>

</html>