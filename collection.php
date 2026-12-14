<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Collection - StarSneakers</title>

    <link rel="stylesheet" href="style/collection.css">
</head>

<body>

<?php require __DIR__ . '/layouts/header.php'; ?>

<main class="page-collection">

    <section class="titre-collection">

        <h1>La collection</h1>

        <p>Des paires uniques. Des signatures légendaires.</p>

    </section>

    <!-- Barre de filtres -->

    <div class="filtres">

        <button class="filtre actif" data-filtre="tous">
            Tous
        </button>

        <button class="filtre" data-filtre="nba">
            NBA
        </button>

        <button class="filtre" data-filtre="legendes">
            Légendes
        </button>

        <select id="tri">

            <option value="defaut">Trier par</option>

            <option value="croissant">
                Prix croissant
            </option>

            <option value="decroissant">
                Prix décroissant
            </option>

        </select>

    </div>

    <!-- Collection de sneakers -->

    <section class="collection" id="collection">

        <article class="produit" data-categorie="nba" data-prix="850">

            <img src="public/images/sneakers/victor-wembanyama.webp"
                 alt="Sneakers Victor Wembanyama">

            <div class="infos-produit">

                <h2>Victor Wembanyama</h2>

                <p>Sneakers dédicacées</p>

                <span class="prix">850 €</span>

                <button>Découvrir</button>

            </div>

        </article>

        <article class="produit" data-categorie="legendes" data-prix="650">

            <img src="public/images/sneakers/joakim-noah.webp"
                 alt="Sneakers Joakim Noah">

            <div class="infos-produit">

                <h2>Joakim Noah</h2>

                <p>Sneakers dédicacées</p>

                <span class="prix">650 €</span>

                <button>Découvrir</button>

            </div>

        </article>

        <article class="produit" data-categorie="nba" data-prix="750">

            <img src="public/images/sneakers/alexandre-sarr.webp"
                 alt="Sneakers Alexandre Sarr">

            <div class="infos-produit">

                <h2>Alexandre Sarr</h2>

                <p>Sneakers dédicacées</p>

                <span class="prix">750 €</span>

                <button>Découvrir</button>

            </div>

        </article>

        <article class="produit" data-categorie="legendes" data-prix="450">

            <img src="public/images/sneakers/alexis-ajinca.webp"
                 alt="Sneakers Alexis Ajinça">

            <div class="infos-produit">

                <h2>Alexis Ajinça</h2>

                <p>Sneakers dédicacées</p>

                <span class="prix">450 €</span>

                <button>Découvrir</button>

            </div>

        </article>

        <article class="produit" data-categorie="legendes" data-prix="550">

            <img src="public/images/sneakers/rodrigue-beaubois.webp"
                 alt="Sneakers Rodrigue Beaubois">

            <div class="infos-produit">

                <h2>Rodrigue Beaubois</h2>

                <p>Sneakers dédicacées</p>

                <span class="prix">550 €</span>

                <button>Découvrir</button>

            </div>

        </article>

        <article class="produit" data-categorie="legendes" data-prix="950">

            <img src="public/images/sneakers/tony-parker.webp"
                 alt="Sneakers Tony Parker">

            <div class="infos-produit">

                <h2>Tony Parker</h2>

                <p>Sneakers dédicacées</p>

                <span class="prix">950 €</span>

                <button>Découvrir</button>

            </div>

        </article>

    </section>

</main>

<?php require __DIR__ . '/layouts/footer.php'; ?>

<script>

    const filtres = document.querySelectorAll('.filtre');
    const produits = document.querySelectorAll('.produit');
    const collection = document.getElementById('collection');

    filtres.forEach(filtre => {

        filtre.addEventListener('click', () => {

            filtres.forEach(b => b.classList.remove('actif'));

            filtre.classList.add('actif');

            const categorie = filtre.dataset.filtre;

            produits.forEach(produit => {

                produit.hidden = !(
                    categorie === 'tous' ||
                    produit.dataset.categorie === categorie
                );

            });

        });

    });

    document.getElementById('tri').addEventListener('change', function () {

        const liste = Array.from(produits);

        if (this.value === 'croissant') {

            liste.sort((a, b) => a.dataset.prix - b.dataset.prix);

        } else if (this.value === 'decroissant') {

            liste.sort((a, b) => b.dataset.prix - a.dataset.prix);

        }

        liste.forEach(produit => collection.appendChild(produit));

    });

</script>

</body>

</html>