<?php

require_once __DIR__ . '/authController.php';

function handleProfile(PDO $db, array|false|null $user, string $appUrl): void
{
    if (!$user) {
        header('Location: ' . getApplicationBasePath() . '/connexion', true, 303);
        return;
    }

    $method = $_SERVER['REQUEST_METHOD'];
    if (!in_array($method, ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        http_response_code(405);
        return;
    }

    $csrfToken = $_SESSION['csrfToken'] ??= bin2hex(random_bytes(32));
    $firstName = $user['first_name'];
    $lastName = $user['last_name'];
    $email = $user['email'];
    $errorMessage = '';
    $successMessage = $_SESSION['profileMessage'] ?? '';
    unset($_SESSION['profileMessage']);

    $pendingEmail = $_SESSION['pendingProfileEmail'] ?? null;
    if ($pendingEmail !== null && (
        $pendingEmail['user_id'] !== (int) $user['id'] ||
        $pendingEmail['current_email'] !== $user['email'] ||
        $pendingEmail['expires_at'] <= time()
    )) {
        unset($_SESSION['pendingProfileEmail']);
        $pendingEmail = null;
    }

    $confirmationToken = $method === 'GET' ? ($_GET['email_token'] ?? null) : null;
    if ($confirmationToken !== null && !isProfileEmailTokenValid($pendingEmail, $confirmationToken)) {
        $errorMessage = 'Lien invalide ou expiré. Demandez un nouveau lien depuis votre profil.';
        $confirmationToken = null;
    }

    if ($method === 'POST') {
        $submittedToken = $_POST['csrf_token'] ?? '';
        if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
            http_response_code(403);
            $errorMessage = 'Requête invalide. Rechargez la page et réessayez.';
        } else {
            $action = $_POST['action'] ?? '';
            try {
                if ($action === 'update') {
                    $firstName = is_string($_POST['first_name'] ?? null) ? trim($_POST['first_name']) : '';
                    $lastName = is_string($_POST['last_name'] ?? null) ? trim($_POST['last_name']) : '';
                    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
                    $errorMessage = validateProfile($firstName, $lastName, $email);
                    $newPassword = $_POST['new_password'] ?? '';
                    $confirmPassword = $_POST['confirm_password'] ?? '';
                    $passwordChanged = $newPassword !== '' || $confirmPassword !== '';

                    if ($errorMessage === '' && !isProfilePasswordValid($user)) {
                        $errorMessage = 'Le mot de passe actuel est incorrect.';
                    }

                    if ($errorMessage === '' && $passwordChanged) {
                        $errorMessage = is_string($newPassword) && is_string($confirmPassword)
                            ? validateNewAccountPassword($newPassword, $confirmPassword)
                            : 'Renseignez le nouveau mot de passe et sa confirmation.';
                    }

                    $emailChanged = $email !== $user['email'];
                    if ($errorMessage === '' && $emailChanged) {
                        $existingUser = getUserByEmail($db, $email);
                        if ($existingUser !== false && (int) $existingUser['id'] !== (int) $user['id']) {
                            $errorMessage = 'Cette adresse e-mail est déjà utilisée.';
                        } elseif (!sendProfileEmailConfirmation($user, $email, $appUrl)) {
                            $errorMessage = 'Impossible d’envoyer le lien de confirmation. Réessayez dans quelques instants.';
                        }
                    }

                    $profileChanged = $firstName !== $user['first_name'] || $lastName !== $user['last_name'];
                    if ($errorMessage === '' && ($profileChanged || $passwordChanged)) {
                        $newHash = $passwordChanged ? password_hash($newPassword, PASSWORD_DEFAULT) : null;
                        if (!updateUserProfile($db, (int) $user['id'], $firstName, $lastName, $user['password'], $newHash)) {
                            $errorMessage = 'Le compte a été modifié. Rechargez la page et réessayez.';
                            if ($emailChanged) {
                                $_SESSION['pendingProfileEmail'] = $pendingEmail;
                            }
                        }
                    }

                    if ($errorMessage === '') {
                        if ($passwordChanged) {
                            session_regenerate_id(true);
                            $_SESSION['csrfToken'] = bin2hex(random_bytes(32));
                            if (!$emailChanged) {
                                unset($_SESSION['pendingProfileEmail']);
                            }
                        }

                        $_SESSION['first_name'] = $firstName;
                        $_SESSION['profileMessage'] = $emailChanged
                            ? 'Un lien de confirmation a été envoyé à votre nouvelle adresse e-mail.'
                            : 'Vos modifications ont été enregistrées.';
                        header('Location: ?page=profile', true, 303);
                        return;
                    }
                } elseif ($action === 'confirm_email') {
                    if (!isProfileEmailTokenValid($pendingEmail, $_POST['email_token'] ?? null)) {
                        $errorMessage = 'Lien invalide ou expiré. Demandez un nouveau lien depuis votre profil.';
                    } elseif (updateVerifiedProfileEmail(
                        $db,
                        (int) $user['id'],
                        $pendingEmail['current_email'],
                        $pendingEmail['new_email']
                    )) {
                        unset($_SESSION['pendingProfileEmail']);
                        $_SESSION['profileMessage'] = 'Votre nouvelle adresse e-mail a été confirmée.';
                        header('Location: ?page=profile', true, 303);
                        return;
                    } else {
                        unset($_SESSION['pendingProfileEmail']);
                        $errorMessage = 'Votre adresse e-mail a changé. Demandez un nouveau lien depuis votre profil.';
                    }
                } elseif ($action === 'delete') {
                    if (($_POST['confirm_delete'] ?? '') !== '1' || !isProfilePasswordValid($user)) {
                        $errorMessage = 'Confirmez la suppression et saisissez votre mot de passe actuel.';
                    } else {
                        deleteUserAccount($db, (int) $user['id']);
                        endAccountSession();
                        header('Location: ?page=home', true, 303);
                        return;
                    }
                } else {
                    http_response_code(400);
                    $errorMessage = 'Action invalide.';
                }
            } catch (PDOException $exception) {
                if ($action === 'update') {
                    $_SESSION['pendingProfileEmail'] = $pendingEmail;
                }
                if ($action === 'confirm_email' && (int) ($exception->errorInfo[1] ?? 0) === 1062) {
                    unset($_SESSION['pendingProfileEmail']);
                    $errorMessage = 'Cette adresse e-mail est déjà utilisée.';
                } else {
                    error_log('Erreur SQL pendant la modification du compte.');
                    http_response_code(500);
                    $errorMessage = 'Impossible de modifier votre compte pour le moment.';
                }
            }
        }
    }

    $pendingEmail = $_SESSION['pendingProfileEmail'] ?? null;
    require __DIR__ . '/../../views/account/profile.php';
}

function isProfileEmailTokenValid(?array $pendingEmail, mixed $token): bool
{
    return $pendingEmail !== null &&
        is_string($token) &&
        preg_match('/^[a-f0-9]{64}$/D', $token) === 1 &&
        hash_equals($pendingEmail['token_hash'], hash('sha256', $token));
}


function sendProfileEmailConfirmation(array $user, string $email, string $appUrl): bool
{
    $token = bin2hex(random_bytes(32));
    $verificationLink = rtrim($appUrl, '/') . '/?page=profile&email_token=' . $token;

    try {
        ob_start();
        try {
            require __DIR__ . '/../../views/account/emails/profile_email_verification.php';
        } finally {
            $message = ob_get_clean();
        }

        if (!sendEmail($email, 'Confirmez votre nouvelle adresse e-mail', $message)) {
            return false;
        }
    } catch (Throwable $exception) {
        error_log('Erreur pendant l’envoi de la confirmation du changement d’adresse e-mail.');
        return false;
    }

    $_SESSION['pendingProfileEmail'] = [
        'user_id' => (int) $user['id'],
        'current_email' => $user['email'],
        'new_email' => $email,
        'token_hash' => hash('sha256', $token),
        'expires_at' => time() + 1800
    ];

    return true;
}


function validateProfile(string $firstName, string $lastName, string $email): string
{
    if (
        $firstName === '' ||
        $lastName === '' ||
        !mb_check_encoding($firstName, 'UTF-8') ||
        !mb_check_encoding($lastName, 'UTF-8') ||
        mb_strlen($firstName, 'UTF-8') > 100 ||
        mb_strlen($lastName, 'UTF-8') > 100
    ) {
        return 'Renseignez un nom et un prénom de 100 caractères maximum.';
    }

    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Adresse e-mail invalide.';
    }

    return '';
}


function isProfilePasswordValid(array $user): bool
{
    $password = $_POST['current_password'] ?? '';

    return is_string($password) &&
        strlen($password) <= 72 &&
        password_verify($password, $user['password']);
}


