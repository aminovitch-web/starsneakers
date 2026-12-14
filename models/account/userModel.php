<?php

// Récupère le compte actif associé à la session.
function getActiveUserById(PDO $db, int $userId): array|false
{
    $sql = "SELECT id, first_name, last_name, email, password
            FROM users
            WHERE id = :id
              AND email_verification_date IS NOT NULL";

    $stmt = $db->prepare($sql);
    $stmt->execute(['id' => $userId]);

    return $stmt->fetch();
}


// Enregistre les coordonnées du compte connecté.
function updateUserProfile(
    PDO $db,
    int $userId,
    string $firstName,
    string $lastName,
    string $previousHash,
    ?string $newHash
): bool {
    $sql = "UPDATE users
            SET first_name = :first_name,
                last_name = :last_name,
                password = COALESCE(:new_password, password)
            WHERE id = :id
              AND password = :previous_password
              AND email_verification_date IS NOT NULL";

    $stmt = $db->prepare($sql);
    $stmt->execute([
        'id' => $userId,
        'first_name' => $firstName,
        'last_name' => $lastName,
        'previous_password' => $previousHash,
        'new_password' => $newHash
    ]);

    return $stmt->rowCount() === 1;
}


// Applique le changement seulement si le compte et son adresse sont toujours valides.
function updateVerifiedProfileEmail(PDO $db, int $userId, string $currentEmail, string $newEmail): bool
{
    $sql = "UPDATE users
            SET email = :new_email,
                email_verification_date = :verified_at
            WHERE id = :id
              AND email = :current_email
              AND email_verification_date IS NOT NULL";

    $stmt = $db->prepare($sql);
    $stmt->execute([
        'id' => $userId,
        'current_email' => $currentEmail,
        'new_email' => $newEmail,
        'verified_at' => gmdate('Y-m-d H:i:s')
    ]);

    return $stmt->rowCount() === 1;
}


// Efface les données du compte en conservant les liens vers son historique.
function deleteUserAccount(PDO $db, int $userId): void
{
    $sql = "UPDATE users
            SET first_name = 'Compte',
                last_name = 'supprimé',
                email = :email,
                password = :password,
                address = NULL,
                phone_number = NULL,
                email_verification_date = NULL,
                verification_token = NULL,
                token_expiration = NULL
            WHERE id = :id
              AND email_verification_date IS NOT NULL";

    $stmt = $db->prepare($sql);
    $stmt->execute([
        'id' => $userId,
        'email' => bin2hex(random_bytes(24)) . '@deleted.invalid',
        'password' => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT)
    ]);
}

// Recherche un utilisateur par son adresse e-mail.
function getUserByEmail(PDO $db, string $email): array|false
{
    $sql = "SELECT id, first_name, email, password,
                   role_id, email_verification_date,
                   token_expiration
            FROM users
            WHERE email = :email";

    $stmt = $db->prepare($sql);

    $stmt->execute([
        'email' => $email
    ]);

    return $stmt->fetch();
}

// Enregistre un nouveau compte utilisateur.
function createUser(
    PDO $db,
    string $firstName,
    string $lastName,
    string $email,
    string $hashedPassword,
    int $roleId,
    string $hashedToken,
    string $tokenExpiration
): bool {
    $sql = "INSERT INTO users (
                first_name,
                last_name,
                email,
                password,
                role_id,
                verification_token,
                token_expiration
            ) VALUES (
                :first_name,
                :last_name,
                :email,
                :password,
                :role_id,
                :verification_token,
                :token_expiration
            )";

    $stmt = $db->prepare($sql);

    return $stmt->execute([
        'first_name' => $firstName,
        'last_name' => $lastName,
        'email' => $email,
        'password' => $hashedPassword,
        'role_id' => $roleId,
        'verification_token' => $hashedToken,
        'token_expiration' => $tokenExpiration
    ]);
}


// Recherche un utilisateur par l'empreinte de son jeton.
function getUserByToken(PDO $db, string $hashedToken): array|false
{
    $sql = "SELECT id, token_expiration, email_verification_date
            FROM users
            WHERE verification_token = :token";

    $stmt = $db->prepare($sql);

    $stmt->execute([
        'token' => $hashedToken
    ]);

    return $stmt->fetch();
}


// Confirme l'adresse e-mail et supprime le jeton.
function verifyUserEmail(
    PDO $db,
    int $userId,
    string $hashedToken
): bool {
    $sql = "UPDATE users
            SET email_verification_date = UTC_TIMESTAMP(),
                verification_token = NULL,
                token_expiration = NULL
            WHERE id = :id
            AND verification_token = :token
            AND token_expiration > UTC_TIMESTAMP()
            AND email_verification_date IS NULL";

    $stmt = $db->prepare($sql);

    $stmt->execute([
        'id' => $userId,
        'token' => $hashedToken
    ]);

    return $stmt->rowCount() === 1;
}


// Renouvelle le jeton de confirmation et son expiration.
function updateVerificationToken(
    PDO $db,
    int $userId,
    string $hashedToken,
    string $tokenExpiration,
    bool $limitResend = false
): bool {
    $sql = "UPDATE users
            SET verification_token = :token,
                token_expiration = :expiration
            WHERE id = :id
            AND email_verification_date IS NULL";

    // Empêche le renouvellement des inscriptions clients
    // dont le jeton a expiré depuis au moins 24 heures.
    $sql .= " AND (
        token_expiration IS NULL
        OR token_expiration > DATE_SUB(
            UTC_TIMESTAMP(),
            INTERVAL 24 HOUR
        )
        OR role_id NOT IN (
            SELECT id FROM roles
            WHERE name = 'client'
        )
    )";

    // Limitation des renouvellements à une fois par minute.
    if ($limitResend) {
        $sql .= " AND (
            token_expiration IS NULL
            OR token_expiration <= DATE_ADD(
                UTC_TIMESTAMP(),
                INTERVAL 86340 SECOND
            )
        )";
    }

    $stmt = $db->prepare($sql);

    $stmt->execute([
        'token' => $hashedToken,
        'expiration' => $tokenExpiration,
        'id' => $userId
    ]);

    return $stmt->rowCount() === 1;
}


// Supprime les comptes clients non confirmés dont
// le jeton a expiré depuis au moins 24 heures.
// Retourne le nombre de comptes supprimés.
function deleteExpiredUnverifiedUsers(PDO $db): int
{
    $sql = "DELETE FROM users
            WHERE email_verification_date IS NULL
            AND token_expiration <= DATE_SUB(
                UTC_TIMESTAMP(),
                INTERVAL 24 HOUR
            )
            AND role_id IN (
                SELECT id FROM roles
                WHERE name = 'client'
            )";

    $stmt = $db->prepare($sql);

    $stmt->execute();

    return $stmt->rowCount();
}


// Supprime une inscription client abandonnée à partir
// de son adresse e-mail afin de permettre une réinscription.
function deleteExpiredUnverifiedUserByEmail(
    PDO $db,
    string $email
): bool {
    $sql = "DELETE FROM users
            WHERE email = :email
            AND email_verification_date IS NULL
            AND token_expiration <= DATE_SUB(
                UTC_TIMESTAMP(),
                INTERVAL 24 HOUR
            )
            AND role_id IN (
                SELECT id FROM roles
                WHERE name = 'client'
            )";

    $stmt = $db->prepare($sql);

    $stmt->execute([
        'email' => $email
    ]);

    return $stmt->rowCount() === 1;
}
