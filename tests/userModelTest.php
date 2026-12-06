
<?php

// Tests d'intégration du modèle utilisateur (exécution en CLI uniquement).
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/account/userModel.php';

// Vérifie le résultat d'un test et arrête la suite en cas d'échec.
function checkTest(bool $condition, string $testName): void
{
    if (!$condition) {
        throw new RuntimeException('[FAIL] ' . $testName);
    }

    echo '[PASS] ' . $testName . PHP_EOL;
}

$exitCode = 0;
$email = 'test-' . bin2hex(random_bytes(12)) . '@example.com';
$transactionStarted = false;

try {
    $databaseName = $db->query('SELECT DATABASE()')->fetchColumn();
    echo 'Base utilisee : ' . $databaseName . PHP_EOL;

    // Une base commune exige une autorisation explicite.
    if (!str_ends_with((string) $databaseName, '_test') &&
        !in_array('--allow-shared-db', $argv, true)) {
        throw new RuntimeException('Base non dediee : utiliser --allow-shared-db uniquement sur une base de developpement.');
    }

    // Le rollback doit être possible sur les deux tables modifiées.
    $engines = $db->query("SELECT ENGINE FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('users', 'roles')")
        ->fetchAll(PDO::FETCH_COLUMN);

    if (count($engines) !== 2 || count(array_filter($engines, fn ($engine) => $engine === 'InnoDB')) !== 2) {
        throw new RuntimeException('Les tables users et roles doivent exister et utiliser InnoDB.');
    }

    $db->exec("SET time_zone = '+00:00'");
    $db->beginTransaction();
    $transactionStarted = true;

    // Réutilise le rôle client ou le crée dans la transaction s'il manque.
    $role = $db->query("SELECT id FROM roles WHERE name = 'client' LIMIT 1")->fetch();

    if ($role === false) {
        $db->exec("INSERT INTO roles (name) VALUES ('client')");
        $roleId = (int) $db->lastInsertId();
    } else {
        $roleId = (int) $role['id'];
    }

    $password = 'TestPassword2026!';
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $hashedToken = hash('sha256', bin2hex(random_bytes(32)));
    $expiration = gmdate('Y-m-d H:i:s', time() + 86400);

    // Recherche avant création.
    checkTest(getUserByEmail($db, $email) === false, 'Utilisateur inexistant');

    // Création et vérification du compte.
    checkTest(createUser($db, 'Thomas', 'Test', $email, $hashedPassword,
        $roleId, $hashedToken, $expiration), 'Creation du compte');

    $user = getUserByEmail($db, $email);

    checkTest($user !== false && $user['email'] === $email, 'Recherche par email');

    $userId = (int) $user['id'];

    echo '  Compte fictif : ID ' . $userId . ', ' . $email . PHP_EOL;

    checkTest($user['first_name'] === 'Thomas' && (int) $user['role_id'] === $roleId,
        'Prenom et role enregistres');

    checkTest($user['password'] !== $password && password_verify($password, $user['password']),
        'Mot de passe hache et verifiable');

    checkTest(!password_verify('MauvaisMotDePasse', $user['password']), 'Mot de passe incorrect refuse');

    checkTest($user['email_verification_date'] === null, 'Compte non confirme');

    // La contrainte UNIQUE doit refuser le doublon.
    $duplicateRejected = false;

    try {
        createUser($db, 'Thomas', 'Test', $email, $hashedPassword,
            $roleId, $hashedToken, $expiration);

    } catch (PDOException $exception) {

        if ((int) ($exception->errorInfo[1] ?? 0) !== 1062) {
            throw $exception;
        }

        $duplicateRejected = true;
    }

    checkTest($duplicateRejected, 'Email en double refuse');

    // Recherche et validation des jetons.
    $found = getUserByToken($db, $hashedToken);

    checkTest($found !== false && (int) $found['id'] === $userId, 'Recherche par jeton');

    $invalidToken = hash('sha256', random_bytes(32));

    checkTest(getUserByToken($db, $invalidToken) === false, 'Jeton inexistant');

    checkTest(!verifyUserEmail($db, $userId, $invalidToken), 'Jeton incorrect refuse');

    $expiredToken = hash('sha256', random_bytes(32));
    $expiredDate = gmdate('Y-m-d H:i:s', time() - 3600);

    checkTest(updateVerificationToken($db, $userId, $expiredToken, $expiredDate),
        'Enregistrement du jeton expire');

    checkTest(!verifyUserEmail($db, $userId, $expiredToken), 'Jeton expire refuse');

    $newToken = hash('sha256', random_bytes(32));

    checkTest(updateVerificationToken($db, $userId, $newToken, $expiration),
        'Renouvellement du jeton');

    checkTest(getUserByToken($db, $hashedToken) === false &&
        getUserByToken($db, $expiredToken) === false, 'Anciens jetons invalides');

    checkTest(verifyUserEmail($db, $userId, $newToken), 'Confirmation du compte');

    $user = getUserByEmail($db, $email);

    checkTest($user !== false && $user['email_verification_date'] !== null,
        'Date de confirmation enregistree');

    echo '  Date de confirmation : ' . $user['email_verification_date'] . PHP_EOL;

    checkTest(getUserByToken($db, $newToken) === false, 'Jeton utilise supprime');

    $stmt = $db->prepare('SELECT verification_token, token_expiration FROM users WHERE id = :id');

    $stmt->execute(['id' => $userId]);

    $storedToken = $stmt->fetch();

    checkTest($storedToken !== false && $storedToken['verification_token'] === null &&
        $storedToken['token_expiration'] === null, 'Jeton et expiration effaces');

    checkTest(!verifyUserEmail($db, $userId, $newToken), 'Reutilisation refusee');

    checkTest(!updateVerificationToken($db, $userId, $invalidToken, $expiration),
        'Renouvellement apres confirmation refuse');

} catch (Throwable $exception) {

    $exitCode = 1;

    echo $exception instanceof PDOException
        ? '[FAIL] Erreur PDO, code : ' . $exception->getCode() . PHP_EOL
        : $exception->getMessage() . PHP_EOL;

} finally {

    // Annule les modifications, même lorsqu'un test échoue.
    if ($transactionStarted) {
        try {
            if (!$db->inTransaction()) {
                throw new RuntimeException('Transaction interrompue : nettoyage a verifier.');
            }

            $db->rollBack();

            echo '[INFO] Rollback effectue.' . PHP_EOL;

            checkTest(getUserByEmail($db, $email) === false, 'Compte fictif absent apres rollback');

        } catch (Throwable $exception) {

            echo '[FAIL] Nettoyage non confirme. Verifier la base.' . PHP_EOL;

            $exitCode = 1;
        }
    }
}

echo $exitCode === 0 ? 'Tous les tests ont reussi.' . PHP_EOL : 'Suite en echec.' . PHP_EOL;

exit($exitCode);
