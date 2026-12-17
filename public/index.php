
<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/appUrl.php';
require_once __DIR__ . '/../controllers/account/authController.php';
require_once __DIR__ . '/../controllers/account/profileController.php';
require_once __DIR__ . '/../controllers/admin/expertise/expertiseController.php';
require_once __DIR__ . '/../controllers/admin/contentcreator/contentcreatorController.php';
require_once __DIR__ . '/../controllers/messagerie/messagerieController.php';
require_once __DIR__ . '/../controllers/cart/cartController.php';
require_once __DIR__ . '/../controllers/whishlist/whislistController.php';
require_once __DIR__ . '/../controllers/catalog/catalogController.php';
require_once __DIR__ . '/../controllers/review/reviewController.php';

$sessionUserId = $_SESSION['user_id'] ?? null;
$signedInUser = null;

if ($sessionUserId !== null) {
    try {
        $signedInUser = is_int($sessionUserId)
            ? getActiveUserById($db, $sessionUserId)
            : false;
    } catch (PDOException $exception) {
        error_log('Erreur pendant la vérification de la session.');
        http_response_code(500);
        exit('Service momentanément indisponible.');
    }

    if ($signedInUser === false) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
}

// Adresse de l'application utilisée dans les liens envoyés par e-mail.
$appUrl = getPublicAppUrl($env);


// ========================================
// RÉCUPÉRATION DE LA PAGE DEMANDÉE
// ========================================

$page = $_GET['page'] ?? 'home';

if (!is_string($page)) {
    http_response_code(400);
    exit('Requête invalide.');
}


// ========================================
// CORRESPONDANCE DES URL PROPRES
// ========================================

$cleanPagePaths = [
    'home' => '/accueil',
    'allCatalog' => '/catalogue',
    'catalog' => '/catalogue-classique',
    'about' => '/a-propos',
    'contact' => '/contact',
    'legalnotice' => '/mentions-legales',
    'login' => '/connexion',
    'register' => '/inscription',
    'verifyEmail' => '/verification-email',
    'resendVerification' => '/renvoyer-verification',
    'logout' => '/deconnexion',
    'profile' => '/mon-compte',
    'wishlist' => '/favoris',
    'cart' => '/panier',
    'commande' => '/mes-commandes',
    'messagerie' => '/messagerie',
    'expertiseRequest' => '/demander-expertise',
    'expertiseTracking' => '/mes-expertises',
    'expertiseAssignment' => '/expertises/affecter',
    'expertiseCompletion' => '/expertises/terminer',
    'expertiseNotification' => '/expertises/notifier',
    'expertiseCertificate' => '/expertises',
    'expertiseDownload' => '/expertises',
    'contentcreator' => '/ajouter-produit',
    'contentcreatorEdit' => '/modifier-produit',
    'creatorOrders' => '/valider-commandes',
    'sneakers' => '/sneakers',
    'sneakerDetail' => '/sneakers',
    'players' => '/joueurs',
    'teams' => '/equipes',
    'teamPlayers' => '/equipes',
    'sneakersbyplayer' => '/joueurs',
    'review' => '/commandes',
];


// ========================================
// GESTION DES URL PROPRES DU CATALOGUE
// ========================================

if (
    ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
    && $page === 'allCatalog'
) {

    // Détermination automatique du dossier de l'application.
    $scriptPath = str_replace(
        '\\',
        '/',
        (string) ($_SERVER['SCRIPT_NAME'] ?? '/public/index.php')
    );

    $scriptDirectory = strrpos($scriptPath, '/') === false
        ? ''
        : substr($scriptPath, 0, strrpos($scriptPath, '/'));

    if (str_ends_with($scriptDirectory, '/public')) {
        $projectBasePath = substr($scriptDirectory, 0, -7);
    } else {
        $projectBasePath = $scriptDirectory;
    }

    $projectBasePath = rtrim($projectBasePath, '/');

    if ($projectBasePath === '.') {
        $projectBasePath = '';
    }

    $cataloguePath = $projectBasePath . '/catalogue';

    // URL actuellement demandée.
    $currentPath = parse_url(
        $_SERVER['REQUEST_URI'] ?? '/',
        PHP_URL_PATH
    );

    // Récupération des paramètres.
    $search = $_GET['search'] ?? '';
    $category = $_GET['category'] ?? 'all';

    if (!is_string($search) || !is_string($category)) {
        http_response_code(400);
        exit('Paramètres de recherche invalides.');
    }

    $search = trim($search);
    $category = trim($category);

    // Construction de la nouvelle URL.
    $targetPath = $cataloguePath;

    if ($search !== '') {

        $targetPath .= '/' . rawurlencode($search);

        if ($category !== '' && $category !== 'all') {
            $targetPath .= '/' . rawurlencode($category);
        }
    }

    // Récupération des paramètres présents dans l'URL initiale.
    $requestQuery = [];

    parse_str(
        (string) (parse_url(
            $_SERVER['REQUEST_URI'] ?? '/',
            PHP_URL_QUERY
        ) ?? ''),
        $requestQuery
    );

    // Conservation des éventuels autres paramètres.
    $query = $_GET;

    unset($query['page']);

    if ($search !== '') {
        unset($query['search'], $query['category']);
    }

    // Redirection uniquement si nécessaire.
    $needsRedirect = (
        $currentPath !== $targetPath
        || array_key_exists('page', $requestQuery)
    );

    if ($needsRedirect) {

        $queryString = http_build_query($query);

        $redirectUrl = $targetPath;

        if ($queryString !== '') {
            $redirectUrl .= '?' . $queryString;
        }

        header('Location: ' . $redirectUrl, true, 302);
        exit;
    }
}


// ========================================
// GESTION GÉNÉRALE DES AUTRES URL PROPRES
// ========================================

if (
    ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
    && isset($cleanPagePaths[$page])
    && $page !== 'allCatalog'
) {

    $cleanPath = $cleanPagePaths[$page];

    $routeId = filter_var(
        $_GET['id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    $idPages = [
        'messagerie',
        'sneakerDetail',
        'teamPlayers',
        'sneakersbyplayer',
        'expertiseCertificate',
        'expertiseDownload',
        'expertiseNotification',
        'review'
    ];

    if ($routeId !== false && $routeId !== null) {

        $cleanPath = match ($page) {
            'messagerie' => '/messagerie/' . $routeId,
            'sneakerDetail' => '/sneakers/' . $routeId,
            'teamPlayers' => '/equipes/' . $routeId . '/joueurs',
            'sneakersbyplayer' => '/joueurs/' . $routeId . '/sneakers',
            'expertiseCertificate' => '/expertises/' . $routeId . '/certificat',
            'expertiseDownload' => '/expertises/' . $routeId . '/certificat/pdf',
            'expertiseNotification' => '/expertises/' . $routeId . '/notifier',
            'review' => '/commandes/' . $routeId . '/avis',
            'commande' => '/commande/' . $routeId,
            default => $cleanPath,
        };
    }

    $scriptPath = str_replace(
        '\\',
        '/',
        (string) ($_SERVER['SCRIPT_NAME'] ?? '/public/index.php')
    );

    $scriptDirectory = strrpos($scriptPath, '/') === false
        ? ''
        : substr($scriptPath, 0, strrpos($scriptPath, '/'));

    if (str_ends_with($scriptDirectory, '/public')) {
        $projectBasePath = substr($scriptDirectory, 0, -7);
    } else {
        $projectBasePath = $scriptDirectory;
    }

    $projectBasePath = rtrim($projectBasePath, '/');

    if ($projectBasePath === '.') {
        $projectBasePath = '';
    }

    $targetPath = $projectBasePath . $cleanPath;

    $currentPath = parse_url(
        $_SERVER['REQUEST_URI'] ?? '/',
        PHP_URL_PATH
    );

    $requestQuery = [];

    parse_str(
        (string) (parse_url(
            $_SERVER['REQUEST_URI'] ?? '/',
            PHP_URL_QUERY
        ) ?? ''),
        $requestQuery
    );

    $query = $_GET;

    unset($query['page']);

    if (
        $routeId !== false
        && $routeId !== null
        && (
            in_array($page, $idPages, true)
            || $page === 'commande'
        )
    ) {
        unset($query['id']);
    }

    if (
        $currentPath !== $targetPath
        || array_key_exists('page', $requestQuery)
    ) {

        $queryString = http_build_query($query);

        header(
            'Location: ' . $targetPath
            . ($queryString === '' ? '' : '?' . $queryString),
            true,
            302
        );

        exit;
    }
}


// ========================================
// ROUTAGE DES PAGES
// ========================================

switch ($page) {

    // ========================================
    // AUTHENTIFICATION ET GESTION DU COMPTE
    // ========================================

    case 'register':
        handleRegister($db, $appUrl);
        break;

    case 'login':
        handleLogin($db);
        break;

    case 'verifyEmail':
        handleEmailVerification($db);
        break;

    case 'resendVerification':
        handleResendVerification($db, $appUrl);
        break;

    case 'logout':
        handleLogout();
        break;

    case 'profile':
        handleProfile($db, $signedInUser, $appUrl);
        break;


    // ========================================
    // GESTION DES EXPERTISES
    // ========================================

    case 'expertiseRequest':
        handleExpertiseRequest($db);
        break;

    case 'expertiseTracking':
        handleExpertiseTracking($db);
        break;

    case 'expertiseAssignment':
        handleExpertiseAssignment($db);
        break;

    case 'expertiseCompletion':
        handleExpertiseCompletion($db);
        break;

    case 'expertiseCertificate':
        handleExpertiseCertificate($db);
        break;

    case 'expertiseNotification':
        handleExpertiseNotification($db, $appUrl);
        break;

    case 'expertiseDownload':
        handleExpertiseDownload($db);
        break;

    case 'contentcreator':
        handleContentCreator($db);
        break;

    case 'contentcreatorEdit':
        handleContentCreatorEdit($db);
        break;

    case 'creatorOrders':
        handleCreatorOrders($db);
        break;

    case 'messagerie':
        handleMessagerie($db, $appUrl);
        break;


    // ========================================
    // GESTION DU CATALOGUE DE PRODUITS
    // ========================================

    case 'catalog':
    case 'allCatalog':
        handleCatalog($db);
        break;

    case 'sneakers':
        handleSneakers($db);
        break;

    case 'sneakerDetail':
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        handleSneakerDetail($db, $id);
        break;

    case 'players':
        handlePlayers($db);
        break;

    case 'teams':
        handleTeams($db);
        break;

    case 'teamPlayers':
        $teamId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        handleTeamPlayers($db, $teamId);
        break;

    case 'sneakersbyplayer':
        $playerId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        handleAllSneakersbyPlayerId($db, $playerId);
        break;


    // ========================================
    // FAVORIS, PANIER ET COMMANDES
    // ========================================

    case 'wishlist':
        handleWishlist($db);
        break;

    case 'cart':
        handleCart($db);
        break;

    case 'commande':
        handleCommande($db);
        break;

    case 'review':
        handleReview($db);
        break;


    // ========================================
    // PAGE D'ACCUEIL
    // ========================================

    case 'home':
        handleHome($db);
        break;

    case 'about':
        require __DIR__ . '/../views/about/about.php';
        break;

    case 'contact':
        handleContact($db);
        break;

    case 'legalnotice':
        require __DIR__ . '/../views/mentions-legales/mentions-legales.php';
        break;


    // ========================================
    // GESTION DES PAGES INEXISTANTES
    // ========================================

    default:
        http_response_code(404);
        echo 'Page introuvable.';
        break;
}
