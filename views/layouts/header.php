<?php

$sitePublicPath = (string) ($sitePublicPath ?? '');
$scriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
$scriptDirectory = strrpos($scriptPath, '/') === false ? '' : substr($scriptPath, 0, strrpos($scriptPath, '/'));
if (str_ends_with($scriptDirectory, '/public')) {
    $siteBasePath = substr($scriptDirectory, 0, -7);
} elseif (str_starts_with($sitePublicPath, '../public/')) {
    $siteBasePath = strrpos($scriptDirectory, '/') === false ? '' : substr($scriptDirectory, 0, strrpos($scriptDirectory, '/'));
} else {
    $siteBasePath = $scriptDirectory;
}
$siteBasePath = rtrim(str_replace('\\', '/', $siteBasePath), '/');
if ($siteBasePath === '.' || $siteBasePath === '/') {
    $siteBasePath = '';
}
$sitePublicPath = htmlspecialchars($sitePublicPath === '' ? $siteBasePath . '/' : $sitePublicPath, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$navigationRole = $actor['role_name'] ?? null;
$navigationUserId = $_SESSION['user_id'] ?? null;

if ($navigationRole === null && is_int($navigationUserId) && $navigationUserId > 0) {
    try {
        if (!isset($db)) {
            require __DIR__ . '/../../config/database.php';
        }
        require_once __DIR__ . '/../../models/admin/expertise/expertiseModel.php';

        $navigationAccount = getExpertiseAccountById($db, $navigationUserId);
        if ($navigationAccount !== false && (int) $navigationAccount['role_id'] === ($_SESSION['role_id'] ?? null)) {
            $navigationRole = $navigationAccount['role_name'];
        }
    } catch (Throwable $exception) {
        error_log('Erreur pendant la récupération du rôle utilisateur.');
    }
}

?>
<?php if (empty($skipSiteStylesheet)): ?>
    <link rel="stylesheet" href="<?= $sitePublicPath ?>style/style.css?v=2">
<?php endif; ?>
<link rel="stylesheet" href="<?= $sitePublicPath ?>style/star-sneakers-theme.css?v=6">
<link rel="stylesheet" href="<?= $sitePublicPath ?>style/site-background.css?v=<?= filemtime(__DIR__ . '/../../public/style/site-background.css') ?>">
<header class="site-header">

    <a href="<?= htmlspecialchars($siteBasePath . '/accueil', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" aria-label="Accueil Star Sneakers">

        <img
            src="<?= $sitePublicPath ?>images/starsneakers/logo-star-sneakers.png?v=2"
            alt="Star Sneakers"
            class="site-logo"
        >

    </a>

    <?php require __DIR__ . '/navbar.php'; ?>
</header>
