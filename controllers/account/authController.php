<?php

require_once __DIR__ . '/../../models/account/userModel.php';
require_once __DIR__ . '/../../models/account/roleModel.php';
require_once __DIR__ . '/../../services/mail.php';

// Traite l'inscription d'un nouvel utilisateur.
function handleRegister(PDO $db, string $appUrl): void
{
    // Vérification de la session utilisateur.
    if (isset($_SESSION['user_id'])) {
        header('Location: ?page=home', true, 303);
        exit;
    }

    // Initialisation des variables.
    $firstName = '';
    $lastName = '';
    $email = '';
    $errorMessage = '';

    // Génération du jeton CSRF.
    if (!isset($_SESSION['csrfToken'])) {
        $_SESSION['csrfToken'] = bin2hex(random_bytes(32));
    }

    $csrfToken = $_SESSION['csrfToken'];

    // Affichage du formulaire.
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        require __DIR__ . '/../../views/account/auth/register.php';
        return;
    }

    // Refus des méthodes HTTP non autorisées.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: GET, POST');
        http_response_code(405);
        return;
    }

    // Vérification du jeton CSRF.
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($csrfToken, $submittedToken)
    ) {
        http_response_code(403);
        $errorMessage = 'Requête invalide.';
        require __DIR__ . '/../../views/account/auth/register.php';
        return;
    }

    // Récupération des données du formulaire.
    $firstName = $_POST['first_name'] ?? '';
    $lastName = $_POST['last_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Vérification des types et suppression des espaces inutiles.
    $firstName = is_string($firstName) ? trim($firstName) : '';
    $lastName = is_string($lastName) ? trim($lastName) : '';
    $email = is_string($email) ? trim($email) : '';
    $password = is_string($password) ? $password : '';
    $confirmPassword = is_string($confirmPassword) ? $confirmPassword : '';

    // Validation des données.
    if (
        $firstName === '' ||
        $lastName === '' ||
        $email === '' ||
        $password === '' ||
        $confirmPassword === ''
    ) {
        $errorMessage = 'Tous les champs sont obligatoires.';
    } elseif (
        !mb_check_encoding($firstName, 'UTF-8') ||
        !mb_check_encoding($lastName, 'UTF-8') ||
        mb_strlen($firstName, 'UTF-8') > 100 ||
        mb_strlen($lastName, 'UTF-8') > 100
    ) {
        $errorMessage = 'Nom ou prénom invalide.';
    } elseif (
        strlen($email) > 254 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        $errorMessage = 'Adresse e-mail invalide.';
    } elseif (
        preg_match('/\s/u', $password) !== 0 ||
        str_contains($password, "\0")
    ) {
        $errorMessage = 'Le mot de passe contient des caractères interdits.';
    } elseif (
        mb_strlen($password, 'UTF-8') < 12 ||
        strlen($password) > 72
    ) {
        $errorMessage = 'Le mot de passe doit contenir au moins 12 caractères et ne pas dépasser 72 octets.';
    } elseif ($password !== $confirmPassword) {
        $errorMessage = 'Les mots de passe ne correspondent pas.';
    }

    // Arrêt du traitement si les données sont invalides.
    if ($errorMessage !== '') {
        require __DIR__ . '/../../views/account/auth/register.php';
        return;
    }

    try {
        // Vérification de l'existence du compte.
        $user = getUserByEmail($db, $email);

        if ($user !== false) {
            $errorMessage = 'Impossible de créer le compte avec les informations fournies.';
            require __DIR__ . '/../../views/account/auth/register.php';
            return;
        }

        // Récupération du rôle client.
        $role = getRoleByName($db, 'client');

        if ($role === false) {
            http_response_code(500);
            $errorMessage = 'Inscription momentanément indisponible.';
            require __DIR__ . '/../../views/account/auth/register.php';
            return;
        }

        $roleId = (int) $role['id'];

        // Hachage du mot de passe.
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Génération du jeton de confirmation.
        $token = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $token);

        // Définition de la date d'expiration en UTC.
        $tokenExpiration = gmdate('Y-m-d H:i:s', time() + 86400);

        // Enregistrement du nouveau compte.
        $isCreated = createUser(
            $db,
            $firstName,
            $lastName,
            $email,
            $hashedPassword,
            $roleId,
            $hashedToken,
            $tokenExpiration
        );

        if (!$isCreated) {
            $errorMessage = 'Impossible de créer le compte.';
            require __DIR__ . '/../../views/account/auth/register.php';
            return;
        }
    } catch (PDOException $exception) {
        // Gestion des doublons et des erreurs SQL.
        if (($exception->errorInfo[1] ?? null) === 1062) {
            $errorMessage = 'Impossible de créer le compte avec les informations fournies.';
        } else {
            error_log('Erreur SQL pendant l’inscription.');
            http_response_code(500);
            $errorMessage = 'Une erreur est survenue pendant l’inscription.';
        }

        require __DIR__ . '/../../views/account/auth/register.php';
        return;
    }

    // Construction du lien de confirmation.
    $verificationLink = rtrim($appUrl, '/')
        . '/?page=verifyEmail&token=' . $token;

    // Préparation et envoi de l'e-mail.
    try {
        ob_start();

        try {
            require __DIR__ . '/../../views/account/emails/verification.php';
        } finally {
            $message = ob_get_clean();
        }

        $isSent = sendEmail(
            $email,
            'Confirmation de votre inscription',
            $message
        );
    } catch (Throwable $exception) {
        error_log('Erreur pendant la préparation ou l’envoi de l’e-mail.');
        $isSent = false;
    }

    // Préparation du message à afficher après redirection.
    if ($isSent) {
        $_SESSION['authMessage'] =
            'Compte créé. Veuillez confirmer votre adresse e-mail.';
    } else {
        $_SESSION['authMessage'] =
            'Votre compte a été créé, mais l’e-mail de confirmation n’a pas pu être envoyé.';
    }

    // Redirection vers la connexion.
    header('Location: ?page=login', true, 303);
    exit;
}


// Traite la connexion d'un utilisateur.
function handleLogin(PDO $db): void
{
    // Vérification de la session utilisateur.
    if (isset($_SESSION['user_id'])) {
        header('Location: ?page=home', true, 303);
        exit;
    }

    // Initialisation des variables.
    $email = '';
    $errorMessage = '';
    $successMessage = '';

    // Génération du jeton CSRF.
    if (!isset($_SESSION['csrfToken'])) {
        $_SESSION['csrfToken'] = bin2hex(random_bytes(32));
    }

    $csrfToken = $_SESSION['csrfToken'];

    // Affichage du formulaire.
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $successMessage = $_SESSION['authMessage'] ?? '';
        unset($_SESSION['authMessage']);

        require __DIR__ . '/../../views/account/auth/login.php';
        return;
    }

    // Refus des méthodes HTTP non autorisées.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: GET, POST');
        http_response_code(405);
        return;
    }

    // Vérification du jeton CSRF.
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($csrfToken, $submittedToken)
    ) {
        http_response_code(403);
        $errorMessage = 'Requête invalide.';
        require __DIR__ . '/../../views/account/auth/login.php';
        return;
    }

    // Récupération des données.
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    $email = is_string($email) ? trim($email) : '';
    $password = is_string($password) ? $password : '';

    // Validation des données.
    if ($email === '' || $password === '') {
        $errorMessage = 'Tous les champs sont obligatoires.';
    } elseif (
        strlen($email) > 254 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($password) > 72
    ) {
        $errorMessage = 'Identifiants incorrects.';
    }

    // Arrêt du traitement en cas d'erreur.
    if ($errorMessage !== '') {
        require __DIR__ . '/../../views/account/auth/login.php';
        return;
    }

    try {
        // Recherche de l'utilisateur.
        $user = getUserByEmail($db, $email);
    } catch (PDOException $exception) {
        error_log('Erreur SQL pendant la connexion.');
        http_response_code(500);
        $errorMessage = 'Connexion momentanément indisponible.';
        require __DIR__ . '/../../views/account/auth/login.php';
        return;
    }

    // Vérification des identifiants.
    if (
        $user === false ||
        !password_verify($password, $user['password'])
    ) {
        $errorMessage = 'Identifiants incorrects.';
        require __DIR__ . '/../../views/account/auth/login.php';
        return;
    }

    // Vérification de la confirmation de l'adresse e-mail.
    if ($user['email_verification_date'] === null) {
        $errorMessage = 'Veuillez confirmer votre adresse e-mail.';
        require __DIR__ . '/../../views/account/auth/login.php';
        return;
    }

    // Renouvellement de l'identifiant de session.
    if (!session_regenerate_id(true)) {
        http_response_code(500);
        $errorMessage = 'Impossible de démarrer votre session.';
        require __DIR__ . '/../../views/account/auth/login.php';
        return;
    }

    // Enregistrement des informations de session.
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['role_id'] = (int) $user['role_id'];

    // Renouvellement du jeton CSRF.
    $_SESSION['csrfToken'] = bin2hex(random_bytes(32));

    // Redirection vers l'accueil.
    header('Location: ?page=home', true, 303);
    exit;
}
