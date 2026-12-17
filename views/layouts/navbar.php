<?php

$isConnected = isset($_SESSION['user_id']);
$primaryLinks = [
    ['Accueil', '/accueil'],
    ['Catalogue', '/catalogue'],
    ['À propos', '/a-propos'],
    ['Contact', '/contact'],
];
$quickLinks = [
    ['Favoris', '/favoris'],
    ['Panier', '/panier'],
    [$isConnected ? 'Mon compte' : 'Connexion', $isConnected ? '/mon-compte' : '/connexion'],
];
$serviceLinks = [
    ['Mes commandes', '/mes-commandes'],
    ['Équipes', '/equipes'],
    ['Sneakers', '/sneakers'],
    ['Joueurs', '/joueurs'],
];

if (in_array($navigationRole, ['client', 'expert', 'content_creator'], true)) {
    $serviceLinks[] = ['Messagerie', '/messagerie'];
}
if ($isConnected && $navigationRole === 'client') {
    $serviceLinks[] = ['Demander une expertise', '/demander-expertise'];
    $serviceLinks[] = ['Mes expertises', '/mes-expertises'];
} elseif ($isConnected && $navigationRole === 'expert') {
    $serviceLinks[] = ['Gestion des expertises', '/gestion-expertises'];
} elseif ($isConnected && $navigationRole === 'content_creator') {
    $serviceLinks[] = ['Ajouter un produit', '/ajouter-produit'];
    $serviceLinks[] = ['Modifier un produit', '/modifier-produit'];
    $serviceLinks[] = ['Valider les commandes', '/valider-commandes'];
}
if (!$isConnected) {
    $serviceLinks[] = ['Créer un compte', '/inscription'];
}

$renderNavLinks = static function (array $links) use ($siteBasePath): void {
    foreach ($links as [$label, $href]): ?>
        <a href="<?= htmlspecialchars($siteBasePath . $href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
        </a>
    <?php endforeach;
};

$renderLogoutForm = static function () use ($siteBasePath): void {
    if (isset($_SESSION['csrfToken'])): ?>
        <form method="POST" action="<?= htmlspecialchars($siteBasePath . '/deconnexion', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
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
