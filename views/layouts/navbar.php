<?php

$isConnected = isset($_SESSION['user_id']);

?>

<nav aria-label="Navigation principale">

    <a href="<?= $sitePublicPath ?>?page=home">Accueil</a>

    <a href="<?= $sitePublicPath ?>?page=wishlist">Mes favoris</a>
    <a href="<?= $sitePublicPath ?>?page=cart">Mon panier</a>
    <a href="<?= $sitePublicPath ?>?page=commande">Mes commandes</a>
    <a href="<?= $sitePublicPath ?>?page=allCatalog">Catalogue complet</a>
    <a href="<?= $sitePublicPath ?>?page=teams">Équipes</a>
    <a href="<?= $sitePublicPath ?>?page=sneakers">Sneakers</a>  
    <a href="<?= $sitePublicPath ?>?page=players">Joueurs</a>

    <?php if (in_array($navigationRole, ['client', 'expert', 'content_creator'], true)): // Affiche la messagerie aux rôles autorisés. ?>
        <a href="<?= $sitePublicPath ?>?page=messagerie">Messagerie</a> <!-- Ouvre les demandes du client ou la boîte de réception du personnel. -->
    <?php endif; // Termine le contrôle du lien de messagerie. ?>
    
    <?php if ($isConnected): ?>

        <a href="<?= $sitePublicPath ?>?page=profile">Mon profil</a>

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

        <?php elseif ($navigationRole === 'content_creator'): ?>

            <a href="<?= $sitePublicPath ?>?page=contentcreator">
                Ajouter un produit
            </a>
            <a href="<?= $sitePublicPath ?>?page=contentcreatorEdit">
                Modifier un produit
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

         
    <?php endif; ?>

</nav>
