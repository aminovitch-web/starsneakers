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

    $registrationMessage = '';
    $resendEmail = '';
    $isPending = false;

    // Génération du jeton CSRF.
    if (!isset($_SESSION['csrfToken'])) {
        $_SESSION['csrfToken'] = bin2hex(random_bytes(32));
    }

    $csrfToken = $_SESSION['csrfToken'];

    // Affichage de la page d'inscription.
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        // Détermination de l'état de la page.
        $isPending = ($_GET['pending'] ?? '') === '1';

        // Récupération du message temporaire.
        $registrationMessage =
            $_SESSION['registrationMessage'] ?? '';

        // Récupération de l'adresse e-mail.
        $resendEmail =
            $_SESSION['registrationEmail'] ?? '';

        // Suppression du message après récupération.
        unset($_SESSION['registrationMessage']);

        require __DIR__
            . '/../../views/account/auth/register.php';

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

        require __DIR__
            . '/../../views/account/auth/register.php';

        return;
    }

    // Récupération des données du formulaire.
    $firstName = $_POST['first_name'] ?? '';
    $lastName = $_POST['last_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Vérification des types et suppression des espaces.
    $firstName = is_string($firstName) ? trim($firstName) : '';
    $lastName = is_string($lastName) ? trim($lastName) : '';
    $email = is_string($email) ? trim($email) : '';
    $password = is_string($password) ? $password : '';
    $confirmPassword = is_string($confirmPassword)
        ? $confirmPassword
        : '';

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
        $errorMessage =
            'Le mot de passe contient des caractères interdits.';

    } elseif (
        mb_strlen($password, 'UTF-8') < 12 ||
        strlen($password) > 72
    ) {
        $errorMessage =
            'Le mot de passe doit contenir au moins 12 caractères et ne pas dépasser 72 octets.';

    } elseif ($password !== $confirmPassword) {

        $errorMessage =
            'Les mots de passe ne correspondent pas.';
    }

    // Arrêt du traitement si les données sont invalides.
    if ($errorMessage !== '') {

        require __DIR__
            . '/../../views/account/auth/register.php';

        return;
    }

    try {

        // Vérification de l'existence du compte.
        $user = getUserByEmail($db, $email);

        if ($user !== false) {

            $errorMessage =
                'Impossible de créer le compte avec les informations fournies.';

            require __DIR__
                . '/../../views/account/auth/register.php';

            return;
        }

        // Récupération du rôle client.
        $role = getRoleByName($db, 'client');

        if ($role === false) {

            http_response_code(500);

            $errorMessage =
                'Inscription momentanément indisponible.';

            require __DIR__
                . '/../../views/account/auth/register.php';

            return;
        }

        $roleId = (int) $role['id'];

        // Hachage du mot de passe.
        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        // Génération du jeton de confirmation.
        $token = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $token);

        // Définition de la date d'expiration en UTC.
        $tokenExpiration = gmdate(
            'Y-m-d H:i:s',
            time() + 86400
        );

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

            $errorMessage =
                'Impossible de créer le compte.';

            require __DIR__
                . '/../../views/account/auth/register.php';

            return;
        }

    } catch (PDOException $exception) {

        // Gestion des doublons et des erreurs SQL.
        if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {

            $errorMessage =
                'Impossible de créer le compte avec les informations fournies.';

        } else {

            error_log(
                'Erreur SQL pendant l’inscription.'
            );

            http_response_code(500);

            $errorMessage =
                'Une erreur est survenue pendant l’inscription.';
        }

        require __DIR__
            . '/../../views/account/auth/register.php';

        return;
    }

    // Construction du lien de confirmation.
    $verificationLink = rtrim($appUrl, '/')
        . '/?page=verifyEmail&token=' . $token;

    // Préparation et envoi de l'e-mail.
    try {

        ob_start();

        try {

            require __DIR__
                . '/../../views/account/emails/verification.php';

        } finally {

            $message = ob_get_clean();
        }

        $isSent = sendEmail(
            $email,
            'Confirmation de votre inscription',
            $message
        );

    } catch (Throwable $exception) {

        error_log(
            'Erreur pendant la préparation ou l’envoi de l’e-mail.'
        );

        $isSent = false;
    }

    // Conservation de l'adresse e-mail dans la session.
    $_SESSION['registrationEmail'] = $email;

    // Préparation du message après inscription.
    if ($isSent) {

        $_SESSION['registrationMessage'] =
            'Votre compte a été créé. Veuillez confirmer votre adresse e-mail.';

    } else {

        $_SESSION['registrationMessage'] =
            'Votre compte a été créé, mais l’e-mail de confirmation n’a pas pu être envoyé.';
    }

    // Redirection vers l'étape de confirmation.
    header(
        'Location: ?page=register&pending=1',
        true,
        303
    );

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

        require __DIR__
            . '/../../views/account/auth/login.php';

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

        require __DIR__
            . '/../../views/account/auth/login.php';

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

        require __DIR__
            . '/../../views/account/auth/login.php';

        return;
    }

    try {

        // Recherche de l'utilisateur.
        $user = getUserByEmail($db, $email);

    } catch (PDOException $exception) {

        error_log('Erreur SQL pendant la connexion.');

        http_response_code(500);

        $errorMessage = 'Connexion momentanément indisponible.';

        require __DIR__
            . '/../../views/account/auth/login.php';

        return;
    }

    // Vérification des identifiants.
    if (
        $user === false ||
        !password_verify($password, $user['password'])
    ) {
        $errorMessage = 'Identifiants incorrects.';

        require __DIR__
            . '/../../views/account/auth/login.php';

        return;
    }

    // Vérification de la confirmation de l'adresse e-mail.
    if ($user['email_verification_date'] === null) {

        $errorMessage = 'Veuillez confirmer votre adresse e-mail.';

        require __DIR__
            . '/../../views/account/auth/login.php';

        return;
    }

    // Renouvellement de l'identifiant de session.
    if (!session_regenerate_id(true)) {

        http_response_code(500);

        $errorMessage = 'Impossible de démarrer votre session.';

        require __DIR__
            . '/../../views/account/auth/login.php';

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



// Traite la confirmation de l'adresse e-mail.
function handleEmailVerification(PDO $db): void
{
    $errorMessage = '';

    // Protection du lien de confirmation.
    header('Referrer-Policy: no-referrer');
    header('Cache-Control: no-store');

    // Génération du jeton CSRF.
    if (!isset($_SESSION['csrfToken'])) {
        $_SESSION['csrfToken'] = bin2hex(random_bytes(32));
    }

    $csrfToken = $_SESSION['csrfToken'];

    // Vérification de la méthode HTTP.
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method !== 'GET' && $method !== 'POST') {
        header('Allow: GET, POST');
        http_response_code(405);
        return;
    }

    // Récupération du jeton de confirmation.
    if ($method === 'GET') {
        $token = $_GET['token'] ?? '';
    } else {
        $token = $_POST['token'] ?? '';

        // Vérification du jeton CSRF.
        $submittedToken = $_POST['csrf_token'] ?? '';

        if (
            !is_string($submittedToken) ||
            !hash_equals($csrfToken, $submittedToken)
        ) {
            http_response_code(403);
            $errorMessage = 'Requête invalide.';

            require __DIR__
                . '/../../views/account/auth/verify_email.php';
            return;
        }
    }

    // Vérification du format du jeton.
    if (
        !is_string($token) ||
        !preg_match('/^[a-f0-9]{64}$/D', $token)
    ) {
        $errorMessage = 'Lien de confirmation invalide.';

        require __DIR__
            . '/../../views/account/auth/verify_email.php';
        return;
    }

    // Hachage du jeton reçu.
    $hashedToken = hash('sha256', $token);

    try {
        // Recherche de l'utilisateur.
        $user = getUserByToken($db, $hashedToken);

        // Vérification de la validité du lien.
        if (
            $user === false ||
            $user['email_verification_date'] !== null
        ) {
            $errorMessage = 'Lien invalide ou déjà utilisé.';
        } elseif (
            $user['token_expiration'] === null ||
            $user['token_expiration'] <= gmdate('Y-m-d H:i:s')
        ) {
            $errorMessage = 'Le lien de confirmation a expiré.';
        } elseif ($method === 'POST') {

            // Confirmation de l'adresse e-mail.
            $isVerified = verifyUserEmail(
                $db,
                (int) $user['id'],
                $hashedToken
            );

            if ($isVerified) {
                $_SESSION['authMessage'] =
                    'Votre adresse e-mail a été confirmée.';

                header('Location: ?page=login', true, 303);
                exit;
            }

            $errorMessage = 'Impossible de confirmer ce lien.';
        }
    } catch (PDOException $exception) {
        error_log('Erreur SQL pendant la confirmation.');

        http_response_code(500);
        $errorMessage = 'Une erreur est survenue.';
    }

    // Affichage de la vue.
    require __DIR__
        . '/../../views/account/auth/verify_email.php';
}




// Traite le renvoi du lien de confirmation.
function handleResendVerification(PDO $db, string $appUrl): void
{
    // Vérification de la méthode HTTP.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        return;
    }

    // Vérification du jeton CSRF.
    $csrfToken = $_SESSION['csrfToken'] ?? '';
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        $csrfToken === '' ||
        !is_string($submittedToken) ||
        !hash_equals($csrfToken, $submittedToken)
    ) {
        http_response_code(403);
        return;
    }

    // Récupération de l'adresse e-mail.
    $email = $_POST['email'] ?? '';
    $email = is_string($email) ? trim($email) : '';

    // Message générique pour protéger les comptes.
    $_SESSION['registrationMessage'] =
        'Si un compte non confirmé correspond à cette adresse, un nouveau lien pourra vous être envoyé.';

    // Validation de l'adresse e-mail.
    if (
        strlen($email) > 254 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        header(
            'Location: ?page=register&pending=1',
            true,
            303
        );

        exit;
    }

    // Conservation de l'adresse pour préremplir le formulaire.
    $_SESSION['registrationEmail'] = $email;

    // Vérification du délai entre deux demandes.
    $lastRequest = $_SESSION['lastVerificationRequest'] ?? 0;

    if (time() - $lastRequest < 60) {

        header(
            'Location: ?page=register&pending=1',
            true,
            303
        );

        exit;
    }

    // Enregistrement de la date de la demande.
    $_SESSION['lastVerificationRequest'] = time();

    try {

        // Recherche de l'utilisateur.
        $user = getUserByEmail($db, $email);

        // Vérification de l'existence et de l'état du compte.
        if (
            $user !== false &&
            $user['email_verification_date'] === null
        ) {

            // Génération d'un nouveau jeton.
            $token = bin2hex(random_bytes(32));
            $hashedToken = hash('sha256', $token);

            // Définition de la date d'expiration.
            $tokenExpiration = gmdate(
                'Y-m-d H:i:s',
                time() + 86400
            );

            // Mise à jour du jeton dans la base de données.
            $isUpdated = updateVerificationToken(
                $db,
                (int) $user['id'],
                $hashedToken,
                $tokenExpiration,
                true
            );

            if ($isUpdated) {

                // Récupération du prénom de l'utilisateur.
                $firstName = $user['first_name'];

                // Construction du nouveau lien.
                $verificationLink = rtrim($appUrl, '/')
                    . '/?page=verifyEmail&token=' . $token;

                // Préparation du contenu HTML de l'e-mail.
                ob_start();

                try {

                    require __DIR__
                        . '/../../views/account/emails/verification.php';

                } finally {

                    $message = ob_get_clean();
                }

                // Envoi de l'e-mail via Brevo.
                $isSent = sendEmail(
                    $user['email'],
                    'Confirmation de votre inscription',
                    $message
                );

                // Journalisation en cas d'échec.
                if (!$isSent) {

                    error_log(
                        'Echec du renvoi du lien de confirmation.'
                    );
                }
            }
        }

    } catch (Throwable $exception) {

        error_log(
            'Erreur pendant le renvoi du lien de confirmation.'
        );
    }

    // Redirection vers l'étape de confirmation.
    header(
        'Location: ?page=register&pending=1',
        true,
        303
    );

    exit;
}




// Traite la déconnexion de l'utilisateur.
function handleLogout(): void
{
    // Vérification de la méthode HTTP.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        return;
    }

    // Vérification du jeton CSRF.
    $csrfToken = $_SESSION['csrfToken'] ?? '';
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        $csrfToken === '' ||
        !is_string($submittedToken) ||
        !hash_equals($csrfToken, $submittedToken)
    ) {
        http_response_code(403);
        return;
    }

    // Suppression des données de session.
    $_SESSION = [];

    // Suppression du cookie de session.
    if (ini_get('session.use_cookies')) {

        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    // Destruction de la session.
    session_destroy();

    // Redirection vers la page d'accueil.
    header('Location: ?page=home', true, 303);
    exit;
}

