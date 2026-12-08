
<?php

// Recherche un utilisateur par son adresse e-mail.
function getUserByEmail(PDO $db, string $email): array|false
{
    $sql = "SELECT id, first_name, email, password,
                   role_id, email_verification_date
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
            SET email_verification_date = NOW(),
                verification_token = NULL,
                token_expiration = NULL
            WHERE id = :id
            AND verification_token = :token
            AND token_expiration > NOW()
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

