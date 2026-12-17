<?php

$isConnected = isset($_SESSION['user_id']);
$primaryLinks = [
    ['Accueil', '?page=home'],
    ['Catalogue', '?page=allCatalog'],
    ['À propos', '?page=about'],
    ['Contact', '?page=contact'],
];
$quickLinks = [
    ['Favoris', '?page=wishlist'],
    ['Panier', '?page=cart'],
    [$isConnected ? 'Mon compte' : 'Connexion', $isConnected ? '?page=profile' : '?page=login'],
];
$serviceLinks = [
    ['Mes commandes', '?page=commande'],
    ['Équipes', '?page=teams'],
    ['Sneakers', '?page=sneakers'],
    ['Joueurs', '?page=players'],
];

if (in_array($navigationRole, ['client', 'expert', 'content_creator'], true)) {
    $serviceLinks[] = ['Messagerie', '?page=messagerie'];
}
if ($isConnected && $navigationRole === 'client') {
    $serviceLinks[] = ['Demander une expertise', '?page=expertiseRequest'];
    $serviceLinks[] = ['Mes expertises', '?page=expertiseTracking'];
} elseif ($isConnected && $navigationRole === 'expert') {
    $serviceLinks[] = ['Gestion des expertises', '?page=expertiseTracking'];
} elseif ($isConnected && $navigationRole === 'content_creator') {
    $serviceLinks[] = ['Ajouter un produit', '?page=contentcreator'];
    $serviceLinks[] = ['Modifier un produit', '?page=contentcreatorEdit'];
    $serviceLinks[] = ['Valider les commandes', '?page=creatorOrders'];
}
if (!$isConnected) {
    $serviceLinks[] = ['Créer un compte', '?page=register'];
}

$renderNavLinks = static function (array $links) use ($sitePublicPath): void {
    foreach ($links as [$label, $href]): ?>
        <a href="<?= $sitePublicPath . htmlspecialchars($href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
        </a>
    <?php endforeach;
};

$renderLogoutForm = static function () use ($sitePublicPath): void {
    if (isset($_SESSION['csrfToken'])): ?>
        <form method="POST" action="<?= $sitePublicPath ?>?page=logout">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrfToken'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <button type="submit">Se déconnecter</button>
        </form>
    <?php endif;
};

?>

<nav class="site-navigation" aria-label="Navigation principale">
    <div class="nav-primary">
        <?php $renderNavLinks($primaryLinks); ?>
    </div>

    <div class="nav-actions">
        <?php $renderNavLinks($quickLinks); ?>
    </div>

    <details class="nav-more">
        <summary>Plus</summary>
        <div class="nav-more-panel">
            <?php $renderNavLinks($serviceLinks); ?>
            <?php if ($isConnected) { $renderLogoutForm(); } ?>
        </div>
    </details>

    <details class="nav-mobile-menu">
        <summary>Menu</summary>
        <div class="nav-mobile-panel">
            <span class="nav-panel-heading">Navigation</span>
            <?php $renderNavLinks($primaryLinks); ?>
            <span class="nav-panel-heading">Mon espace</span>
            <?php $renderNavLinks($quickLinks); ?>
            <span class="nav-panel-heading">Services</span>
            <?php $renderNavLinks($serviceLinks); ?>
            <?php if ($isConnected) { $renderLogoutForm(); } ?>
        </div>
    </details>
</nav>
