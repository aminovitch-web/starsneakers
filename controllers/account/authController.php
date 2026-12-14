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

        // Vérification du contexte de l'inscription en attente.
        if ($isPending) {

            $pendingUserId =
                $_SESSION['pendingRegistrationUserId'] ?? null;

            $pendingEmail =
                $_SESSION['registrationEmail'] ?? '';

            // Vérification de l'existence du contexte dans la session.
            $isValidPending = false;

            if (
                is_int($pendingUserId) &&
                $pendingUserId > 0 &&
                is_string($pendingEmail) &&
                $pendingEmail !== ''
            ) {

                try {

                    // Vérification de l'état actuel du compte.
                    $user = getUserByEmail($db, $pendingEmail);

                    $role = getRoleByName($db, 'client');

                    $isValidPending =
                        $user !== false &&
                        $role !== false &&
                        (int) $user['id'] === $pendingUserId &&
                        (int) $user['role_id'] === (int) $role['id'] &&
                        $user['email_verification_date'] === null &&
                        (
                            $user['token_expiration'] === null ||
                            $user['token_expiration'] > gmdate(
                                'Y-m-d H:i:s',
                                time() - 86400
                            )
                        );

                } catch (PDOException $exception) {

                    error_log(
                        'Erreur SQL pendant la verification de l inscription.'
                    );

                    http_response_code(500);

                    $isPending = false;

                    $errorMessage =
                        'Une erreur est survenue. Veuillez réessayer.';

                    require __DIR__
                        . '/../../views/account/auth/register.php';

                    return;
                }
            }

            // Refus de l'accès si l'inscription n'est plus récupérable.
            if (!$isValidPending) {

                // Suppression du contexte de confirmation obsolète.
                unset(
                    $_SESSION['pendingRegistrationUserId'],
                    $_SESSION['registrationEmail'],
                    $_SESSION['registrationMessage']
                );

                $_SESSION['authMessage'] =
                    'Connectez-vous pour reprendre votre inscription ou créez un nouveau compte si elle a expiré.';

                header('Location: ?page=login', true, 303);

                exit;
            }
        }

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

    } else {
        $errorMessage = validateNewAccountPassword($password, $confirmPassword);
    }

    // Arrêt du traitement si les données sont invalides.
    if ($errorMessage !== '') {

        require __DIR__
            . '/../../views/account/auth/register.php';

        return;
    }

    try {

        // Récupération du rôle client avant toute suppression.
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

        // Démarrage de la transaction pour sécuriser
        // la suppression et la création du compte.
        $db->beginTransaction();

        // Suppression de l'ancienne inscription si son
        // délai de conservation est dépassé.
        deleteExpiredUnverifiedUserByEmail($db, $email);

        // Vérification de l'existence du compte
        // après le nettoyage ciblé.
        $user = getUserByEmail($db, $email);

        if ($user !== false) {

            $db->rollBack();

            // Autorisation de reprendre une inscription
            // uniquement avec les identifiants corrects.
            if (
                (int) $user['role_id'] === $roleId &&
                $user['email_verification_date'] === null &&
                password_verify($password, $user['password'])
            ) {

                // Conservation du contexte de confirmation.
                $_SESSION['pendingRegistrationUserId'] =
                    (int) $user['id'];

                $_SESSION['registrationEmail'] =
                    $user['email'];

                $_SESSION['registrationMessage'] =
                    'Veuillez confirmer votre adresse e-mail. Vous pouvez demander un nouveau lien.';

                // Redirection vers l'inscription en attente.
                header(
                    'Location: ?page=register&pending=1',
                    true,
                    303
                );

                exit;
            }

            // Ne révèle pas l'état du compte
            // sans identifiants corrects.
            $errorMessage =
                'Impossible de créer le compte avec les informations fournies.';

            require __DIR__
                . '/../../views/account/auth/register.php';

            return;
        }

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

            // Annulation de la transaction.
            $db->rollBack();

            $errorMessage =
                'Impossible de créer le compte.';

            require __DIR__
                . '/../../views/account/auth/register.php';

            return;
        }

        // Récupération de l'identifiant du compte créé.
        $createdUser = getUserByEmail($db, $email);

        if ($createdUser === false) {
            throw new RuntimeException(
                'Compte créé introuvable.'
            );
        }

        // Validation de la transaction avant l'envoi de l'e-mail.
        $db->commit();

    } catch (Throwable $exception) {

        // Annulation de la transaction en cas d'erreur.
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        // Gestion des doublons et des erreurs SQL.
        if (
            $exception instanceof PDOException &&
            (int) ($exception->errorInfo[1] ?? 0) === 1062
        ) {

            $errorMessage =
                'Impossible de créer le compte avec les informations fournies.';

        } else {

            error_log(
                'Erreur pendant l’inscription.'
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

    // Conservation du contexte de confirmation dans la session.
    $_SESSION['pendingRegistrationUserId'] =
        (int) $createdUser['id'];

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

        $errorMessage =
            'Connexion momentanément indisponible.';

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

        try {

            // Récupération du rôle client.
            $role = getRoleByName($db, 'client');

        } catch (PDOException $exception) {

            error_log(
                'Erreur SQL pendant la vérification du rôle.'
            );

            http_response_code(500);

            $errorMessage =
                'Connexion momentanément indisponible.';

            require __DIR__
                . '/../../views/account/auth/login.php';

            return;
        }

        // Gestion des inscriptions clients non confirmées.
        if (
            $role !== false &&
            (int) $user['role_id'] === (int) $role['id']
        ) {

            // Vérification du délai de conservation.
            if (
                $user['token_expiration'] !== null &&
                $user['token_expiration'] <= gmdate(
                    'Y-m-d H:i:s',
                    time() - 86400
                )
            ) {
                $errorMessage =
                    'Votre inscription a expiré. Veuillez créer un nouveau compte.';

                require __DIR__
                    . '/../../views/account/auth/login.php';

                return;
            }

            // Conservation du contexte de confirmation
            // sans ouvrir de session authentifiée.
            $_SESSION['pendingRegistrationUserId'] =
                (int) $user['id'];

            $_SESSION['registrationEmail'] =
                $user['email'];

            $_SESSION['registrationMessage'] =
                'Veuillez confirmer votre adresse e-mail. Vous pouvez demander un nouveau lien.';

            // Redirection vers l'étape de confirmation.
            header(
                'Location: ?page=register&pending=1',
                true,
                303
            );

            exit;
        }

        // Conservation du comportement existant
        // pour les autres rôles.
        $errorMessage =
            'Veuillez confirmer votre adresse e-mail.';

        require __DIR__
            . '/../../views/account/auth/login.php';

        return;
    }

    // Renouvellement de l'identifiant de session.
    if (!session_regenerate_id(true)) {

        http_response_code(500);

        $errorMessage =
            'Impossible de démarrer votre session.';

        require __DIR__
            . '/../../views/account/auth/login.php';

        return;
    }

    // Enregistrement des informations de session.
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['role_id'] = (int) $user['role_id'];

    // Suppression du contexte de confirmation devenu inutile.
    unset(
        $_SESSION['pendingRegistrationUserId'],
        $_SESSION['registrationEmail'],
        $_SESSION['registrationMessage']
    );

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
            $errorMessage =
                'Lien invalide ou déjà utilisé. Connectez-vous ou recommencez votre inscription si nécessaire.';

        } elseif (
            $user['token_expiration'] === null ||
            $user['token_expiration'] <= gmdate('Y-m-d H:i:s')
        ) {
            $errorMessage =
                'Le lien de confirmation a expiré. Connectez-vous pour demander un nouveau lien ou recommencez votre inscription si nécessaire.';

        } elseif ($method === 'POST') {

            // Confirmation de l'adresse e-mail.
            $isVerified = verifyUserEmail(
                $db,
                (int) $user['id'],
                $hashedToken
            );

            if ($isVerified) {

                // Suppression du contexte de confirmation
                // s'il correspond au compte confirmé.
                if (
                    ($_SESSION['pendingRegistrationUserId'] ?? null)
                    === (int) $user['id']
                ) {
                    unset(
                        $_SESSION['pendingRegistrationUserId'],
                        $_SESSION['registrationEmail'],
                        $_SESSION['registrationMessage']
                    );
                }

                $_SESSION['authMessage'] =
                    'Votre adresse e-mail a été confirmée.';

                header('Location: ?page=login', true, 303);

                exit;
            }

            $errorMessage =
                'Impossible de confirmer ce lien.';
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
        $errorMessage = 'Utilisez le bouton de renvoi sur l’écran de confirmation de votre inscription.';
        require __DIR__ . '/../../views/account/auth/resend_verification.php';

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
        $errorMessage = 'La demande de renvoi est invalide. Rouvrez l’écran de confirmation puis réessayez.';
        require __DIR__ . '/../../views/account/auth/resend_verification.php';

        return;
    }

    // Récupération de l'adresse e-mail transmise.
    $email = $_POST['email'] ?? '';
    $email = is_string($email) ? trim($email) : '';

    // Message générique pour protéger les comptes.
    $_SESSION['registrationMessage'] =
        'Si votre inscription est toujours en cours, un nouveau lien pourra vous être envoyé. Si elle a expiré, veuillez vous réinscrire.';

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

    // L'adresse de l'inscription conservée dans la session
    // ne doit jamais être remplacée par une donnée du formulaire.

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

        // Initialisation de l'autorisation de renvoi.
        $canResend = false;

        // Vérification de l'existence et de l'état du compte.
        if (
            $user !== false &&
            $user['email_verification_date'] === null
        ) {

            // Récupération du rôle client.
            $role = getRoleByName($db, 'client');

            if ($role !== false) {

                $isClient =
                    (int) $user['role_id'] === (int) $role['id'];

                // Pour un client, vérification que la session
                // correspond bien à l'inscription en cours.
                $canResend = !$isClient ||
                    ($_SESSION['pendingRegistrationUserId'] ?? null)
                    === (int) $user['id'];
            }
        }

        // Traitement du renvoi uniquement s'il est autorisé.
        if ($canResend) {

            // Génération d'un nouveau jeton.
            $token = bin2hex(random_bytes(32));
            $hashedToken = hash('sha256', $token);

            // Définition de la nouvelle date d'expiration.
            $tokenExpiration = gmdate(
                'Y-m-d H:i:s',
                time() + 86400
            );

            // Le modèle contrôle le délai de conservation
            // et la limitation des renvois.
            // Aucun e-mail n'est envoyé si le renouvellement
            // est refusé.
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

    endAccountSession();

    // Redirection vers la page d'accueil.
    header('Location: ?page=home', true, 303);

    exit;
}


// Ferme la session et retire son cookie.
function endAccountSession(): void
{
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
}


function validateNewAccountPassword(string $password, string $confirmPassword): string
{
    if (preg_match('/\s/u', $password) !== 0 || str_contains($password, "\0")) {
        return 'Le mot de passe contient des caractères interdits.';
    }

    if (mb_strlen($password, 'UTF-8') < 12 || strlen($password) > 72) {
        return 'Le mot de passe doit contenir au moins 12 caractères et ne pas dépasser 72 octets.';
    }

    if ($password !== $confirmPassword) {
        return 'Les mots de passe ne correspondent pas.';
    }

    return '';
}
