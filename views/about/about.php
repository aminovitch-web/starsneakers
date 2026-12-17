
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>À propos - StarSneakers</title>

    <link rel="stylesheet" href="style/commun.css">
    <link rel="stylesheet" href="style/a-propos.css?v=2">
</head>

<body class="page-a-propos">

    <?php require __DIR__ . '/../layouts/header.php'; ?>

    <main class="a-propos">

        <!-- PRÉSENTATION -->

        <section class="presentation">

            <div class="titre-presentation">

                <span class="surtitre">À propos</span>

                <h1>L'univers<br>StarSneakers</h1>

            </div>

            <p class="slogan">
                Bien plus qu'une paire,<br>
                une histoire.
            </p>

        </section>


        <!-- NOTRE HISTOIRE -->

        <section class="histoire">

            <img src="images/teams/image-client.png"
                 alt="Collectionneur de sneakers">

            <div class="texte-histoire">

                <h2>Notre histoire</h2>

                <div class="trait-blanc"></div>

                <p>
                    Star Sneakers est née d'une passion pour le basketball,
                    la NBA et les histoires qui accompagnent les sneakers.
                    Le parcours des joueurs français, de leurs premiers terrains
                    jusqu'aux plus grandes salles, nourrit notre regard sur cette culture.
                </p>

                <p>
                    Notre boutique imagine un espace de collection où chaque paire
                    exprime la rencontre entre performance, identité et culture urbaine.
                    Les associations de joueurs et les signatures présentées relèvent
                    de l'univers éditorial fictif de Star Sneakers : elles ne constituent
                    pas des collaborations officielles avec des joueurs ou des marques.
                </p>

            </div>

        </section>


        <!-- NOTRE EXPERTISE -->

        <section class="expertise">

            <div class="texte-expertise">

                <h2>Notre expertise</h2>

                <div class="trait-blanc"></div>

                <p>
                    L'authenticité est au cœur de la culture sneaker. Notre parcours
                    d'expertise met en scène les étapes de contrôle et de traçabilité
                    qui aident les collectionneurs à mieux comprendre une pièce.
                </p>

                <p>
                    Les sélections en quantité limitée célèbrent la rareté et
                    l'histoire des modèles. Star Sneakers est un projet pédagogique :
                    les fiches et récits illustrent un concept de marque et ne revendiquent
                    aucun partenariat réel non annoncé.
                </p>

            </div>

            <img src="images/teams/image-authenticité.png"
                 alt="Expertise et authentification de sneakers">

        </section>


        <!-- NOTRE ADN -->

        <section class="adn-starsneakers">

            <div class="titre-adn">

                <span>Notre ADN</span>

                <h2>Plus qu'un jeu.</h2>

                <div class="trait-adn"></div>

            </div>


            <!-- TERRAIN DE BASKETBALL -->

            <div class="terrain-basket">

                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    class="dessin-terrain"
                    viewBox="0 0 1000 420"
                    preserveAspectRatio="none"
                    fill="none"
                    stroke="#666666"
                    stroke-width="1.5"
                    aria-hidden="true">

                    <!-- Contour -->

                    <rect x="10" y="10"
                          width="980" height="400"
                          rx="4"/>

                    <!-- Ligne centrale -->

                    <line x1="500" y1="10"
                          x2="500" y2="410"/>

                    <!-- Cercle central -->

                    <circle cx="500" cy="210" r="75"/>

                    <!-- Raquette gauche -->

                    <rect x="10" y="140"
                          width="160" height="140"/>

                    <!-- Raquette droite -->

                    <rect x="830" y="140"
                          width="160" height="140"/>

                    <!-- Cercles des lancers francs -->

                    <circle cx="170" cy="210" r="65"/>

                    <circle cx="830" cy="210" r="65"/>

                    <!-- Lignes à trois points -->

                    <path d="M10 40 H70
                             A170 170 0 0 1 70 380 H10"/>

                    <path d="M990 40 H930
                             A170 170 0 0 0 930 380 H990"/>

                    <!-- Paniers -->

                    <line x1="35" y1="180"
                          x2="35" y2="240"/>

                    <circle cx="48" cy="210" r="12"/>

                    <line x1="965" y1="180"
                          x2="965" y2="240"/>

                    <circle cx="952" cy="210" r="12"/>

                </svg>


                <!-- LES TROIS VALEURS -->

                <div class="valeurs-terrain">

                    <article class="valeur-adn">

                        <span class="numero-adn">01</span>

                        <h3>Authenticité</h3>

                        <div class="ligne-adn"></div>

                        <p>
                            Des pièces authentiques.<br>
                            Une confiance essentielle.
                        </p>

                    </article>


                    <article class="valeur-adn">

                        <span class="numero-adn">02</span>

                        <h3>Passion</h3>

                        <div class="ligne-adn"></div>

                        <p>
                            L'amour du basketball<br>
                            et de la culture sneakers.
                        </p>

                    </article>


                    <article class="valeur-adn">

                        <span class="numero-adn">03</span>

                        <h3>Exclusivité</h3>

                        <div class="ligne-adn"></div>

                        <p>
                            Des pièces rares.<br>
                            Des histoires uniques.
                        </p>

                    </article>

                </div>

            </div>


            <p class="slogan-adn">
                Une passion commune.
                Des valeurs fortes.
                Une collection unique.
            </p>

        </section>


        <!-- BANNIÈRE FINALE -->

        <section class="banniere">

            <img src="images/teams/signature.png"
                 alt="Signature d'une sneaker"
                 class="image-banniere">

            <div class="texte-banniere">

                <div class="trait-blanc"></div>

                <h2>
                    Collectionnez plus qu'une paire,
                    collectionnez une histoire.
                </h2>

                <a href="?page=allCatalog" class="bouton">
                    Découvrir la collection →
                </a>

            </div>

        </section>

    </main>

    <?php require __DIR__ . '/../layouts/footer.php'; ?>

</body>

</html>

