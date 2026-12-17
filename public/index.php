<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/appUrl.php';
require_once __DIR__ . '/../controllers/account/authController.php';
require_once __DIR__ . '/../controllers/account/profileController.php';
require_once __DIR__ . '/../controllers/admin/expertise/expertiseController.php';
require_once __DIR__ . '/../controllers/admin/contentcreator/contentcreatorController.php';
require_once __DIR__ . '/../controllers/messagerie/messagerieController.php'; // Charge le contrôleur MVC de la messagerie.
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


// Récupération de la page demandée.
$page = $_GET['page'] ?? 'home';


// Vérification du paramètre de routage.
if (!is_string($page)) {
    http_response_code(400);
    exit('Requête invalide.');
}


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

    case 'messagerie': // Route la page et les formulaires de messagerie.
        handleMessagerie($db, $appUrl); // Confie le traitement et l’adresse du site au contrôleur.
        break; // Termine la route de messagerie.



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
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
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
        $playerId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        handleAllSneakersbyPlayerId($db, $playerId);
        break;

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
