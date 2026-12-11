<?php

$isConnected = isset($_SESSION['user_id']);

?>

<nav aria-label="Navigation principale">

    <a href="<?= $sitePublicPath ?>?page=home">Accueil</a>

    <?php if ($isConnected): ?>

        <?php if ($navigationRole === 'client'): ?>

            <a href="<?= $sitePublicPath ?>?page=expertiseRequest">
                Demander une expertise
            </a>

            <a href="<?= $sitePublicPath ?>?page=expertiseTracking">
                Mes expertises
            </a>
           
        <?php elseif ($navigationRole === 'expert'): ?>

            <a href="<?= $sitePublicPath ?>?page=expertiseTracking">
                Gestion des expertises
            </a>

        <?php endif; ?>

        <?php if (isset($_SESSION['csrfToken'])): ?>

            <form method="POST" action="<?= $sitePublicPath ?>?page=logout">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(
                        $_SESSION['csrfToken'],
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    ) ?>"
                >

                <button type="submit">
                    Se déconnecter
                </button>

            </form>

        <?php endif; ?>

    <?php else: ?>

        <a href="<?= $sitePublicPath ?>?page=login">Se connecter</a>

        <a href="<?= $sitePublicPath ?>?page=register">S'inscrire</a>

         
        <a href="<?= $sitePublicPath ?>?page=catalog">Catalogue</a>    

        <a href="<?= $sitePublicPath ?>?page=sneakerDetail&id=1">Détail du sneaker</a>


        <a href="<?= $sitePublicPath ?>?page=players">Joueurs</a>

        <a href="<?= $sitePublicPath ?>?page=teams">Équipes</a>

        <a href="<?= $sitePublicPath ?>?page=playerModel&id=1">sneakers du joueur</a>



    <?php endif; ?>

</nav>
