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


// Récupère ou crée un rôle dans la transaction de test.
function getTestRole(PDO $db, string $name): int
{
    $stmt = $db->prepare(
        'SELECT id FROM roles WHERE name = :name LIMIT 1'
    );

    $stmt->execute(['name' => $name]);

    $role = $stmt->fetch();

    if ($role !== false) {
        return (int) $role['id'];
    }

    $stmt = $db->prepare(
        'INSERT INTO roles (name) VALUES (:name)'
    );

    $stmt->execute(['name' => $name]);

    return (int) $db->lastInsertId();
}


// Utilise l'horloge de MySQL pour construire les dates de test en UTC.
function testExpiration(PDO $db, int $offset): string
{
    $stmt = $db->prepare(
        'SELECT TIMESTAMPADD(SECOND, :offset, UTC_TIMESTAMP())'
    );

    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();

    return (string) $stmt->fetchColumn();
}


// Crée un compte fictif et mémorise son adresse pour contrôler le rollback.
function createTestUser(
    PDO $db,
    int $roleId,
    string $expiration,
    array &$emails
): array {
    $email = 'test-' . bin2hex(random_bytes(12)) . '@example.com';

    $emails[] = $email;

    $password = 'TestPassword2026!';

    $token = hash('sha256', random_bytes(32));

    checkTest(
        createUser(
            $db,
            'Thomas',
            'Test',
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            $roleId,
            $token,
            $expiration
        ),
        'Creation du compte fictif'
    );

    $user = getUserByEmail($db, $email);

    if ($user === false) {
        throw new RuntimeException('Compte fictif introuvable.');
    }

    return [
        'id' => (int) $user['id'],
        'email' => $email,
        'token' => $token
    ];
}


// Modifie uniquement les dates des comptes fictifs pour simuler le temps écoulé.
function setTestExpiration(
    PDO $db,
    int $id,
    ?string $expiration
): void {
    $stmt = $db->prepare(
        'UPDATE users
         SET token_expiration = :expiration
         WHERE id = :id'
    );

    $stmt->execute([
        'expiration' => $expiration,
        'id' => $id
    ]);
}


// ==========================================
// INITIALISATION DES TESTS
// ==========================================

$exitCode = 0;
$emails = [];
$transactionStarted = false;

try {

    $databaseName = (string) $db
        ->query('SELECT DATABASE()')
        ->fetchColumn();

    echo 'Base utilisee : ' . $databaseName . PHP_EOL;

    // Protection de la base commune.
    $isTestDb = str_ends_with($databaseName, '_test');

    if (
        !$isTestDb &&
        (
            $databaseName !== 'starsneakers_database' ||
            !in_array('--allow-shared-db', $argv, true)
        )
    ) {
        throw new RuntimeException(
            'Base non dediee : --allow-shared-db uniquement sur starsneakers_database de developpement.'
        );
    }

    // Les modifications doivent toutes pouvoir être annulées.
    $engines = $db->query(
        "SELECT ENGINE
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
         AND TABLE_NAME IN ('users', 'roles')"
    )->fetchAll(PDO::FETCH_COLUMN);

    if (
        count($engines) !== 2 ||
        count(array_filter(
            $engines,
            fn ($engine) => $engine === 'InnoDB'
        )) !== 2
    ) {
        throw new RuntimeException(
            'Les tables users et roles doivent exister et utiliser InnoDB.'
        );
    }

    // Harmonisation des dates en UTC.
    $db->exec("SET time_zone = '+00:00'");

    // Toutes les modifications seront annulées à la fin.
    $db->beginTransaction();

    $transactionStarted = true;

    $roleId = getTestRole($db, 'client');


    // ==========================================
    // TESTS EXISTANTS DU MODELE
    // ==========================================

    echo PHP_EOL;
    echo '=== TESTS EXISTANTS DU MODELE ===' . PHP_EOL;

    $email = 'test-' . bin2hex(random_bytes(12)) . '@example.com';

    $emails[] = $email;

    $password = 'TestPassword2026!';

    $hashedPassword = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    $hashedToken = hash(
        'sha256',
        random_bytes(32)
    );

    $expiration = testExpiration($db, 86400);

    // Recherche avant création.
    checkTest(
        getUserByEmail($db, $email) === false,
        'Utilisateur inexistant'
    );

    // Création du compte.
    checkTest(
        createUser(
            $db,
            'Thomas',
            'Test',
            $email,
            $hashedPassword,
            $roleId,
            $hashedToken,
            $expiration
        ),
        'Creation du compte'
    );

    $user = getUserByEmail($db, $email);

    checkTest(
        $user !== false &&
        $user['email'] === $email,
        'Recherche par email'
    );

    $userId = (int) $user['id'];

    checkTest(
        $user['first_name'] === 'Thomas' &&
        (int) $user['role_id'] === $roleId,
        'Prenom et role enregistres'
    );

    checkTest(
        $user['password'] !== $password &&
        password_verify($password, $user['password']),
        'Mot de passe hache et verifiable'
    );

    checkTest(
        !password_verify(
            'MauvaisMotDePasse',
            $user['password']
        ),
        'Mot de passe incorrect refuse'
    );

    checkTest(
        $user['email_verification_date'] === null,
        'Compte non confirme'
    );

    // Vérification du nouveau champ récupéré par le modèle.
    checkTest(
        $user['token_expiration'] === $expiration,
        'Expiration recuperee par getUserByEmail'
    );

    // Vérification de la contrainte UNIQUE.
    $duplicateRejected = false;

    try {

        createUser(
            $db,
            'Thomas',
            'Test',
            $email,
            $hashedPassword,
            $roleId,
            hash('sha256', random_bytes(32)),
            $expiration
        );

    } catch (PDOException $exception) {

        if ((int) ($exception->errorInfo[1] ?? 0) !== 1062) {
            throw $exception;
        }

        $duplicateRejected = true;
    }

    checkTest(
        $duplicateRejected,
        'Email en double refuse'
    );

    // Recherche par jeton.
    $found = getUserByToken($db, $hashedToken);

    checkTest(
        $found !== false &&
        (int) $found['id'] === $userId,
        'Recherche par jeton'
    );

    $invalidToken = hash('sha256', random_bytes(32));

    checkTest(
        getUserByToken($db, $invalidToken) === false,
        'Jeton inexistant'
    );

    checkTest(
        !verifyUserEmail($db, $userId, $invalidToken),
        'Jeton incorrect refuse'
    );

    // Simulation d'un jeton expiré depuis une heure.
    $expiredToken = hash('sha256', random_bytes(32));

    checkTest(
        updateVerificationToken(
            $db,
            $userId,
            $expiredToken,
            testExpiration($db, -3600)
        ),
        'Enregistrement du jeton expire'
    );

    checkTest(
        !verifyUserEmail($db, $userId, $expiredToken),
        'Jeton expire refuse'
    );

    // Renouvellement du jeton.
    $newToken = hash('sha256', random_bytes(32));

    checkTest(
        updateVerificationToken(
            $db,
            $userId,
            $newToken,
            $expiration
        ),
        'Renouvellement du jeton'
    );

    checkTest(
        getUserByToken($db, $hashedToken) === false &&
        getUserByToken($db, $expiredToken) === false,
        'Anciens jetons invalides'
    );

    // Confirmation du compte.
    checkTest(
        verifyUserEmail($db, $userId, $newToken),
        'Confirmation du compte'
    );

    $user = getUserByEmail($db, $email);

    checkTest(
        $user !== false &&
        $user['email_verification_date'] !== null,
        'Date de confirmation enregistree'
    );

    checkTest(
        getUserByToken($db, $newToken) === false,
        'Jeton utilise supprime'
    );

    $stmt = $db->prepare(
        'SELECT verification_token, token_expiration
         FROM users
         WHERE id = :id'
    );

    $stmt->execute(['id' => $userId]);

    $storedToken = $stmt->fetch();

    checkTest(
        $storedToken !== false &&
        $storedToken['verification_token'] === null &&
        $storedToken['token_expiration'] === null,
        'Jeton et expiration effaces'
    );

    checkTest(
        !verifyUserEmail($db, $userId, $newToken),
        'Reutilisation refusee'
    );

    checkTest(
        !updateVerificationToken(
            $db,
            $userId,
            $invalidToken,
            $expiration
        ),
        'Renouvellement apres confirmation refuse'
    );


    // ==========================================
    // TESTS DE CONSERVATION DES INSCRIPTIONS
    // ==========================================

    echo PHP_EOL;
    echo '=== TESTS DE CONSERVATION ET SUPPRESSION CIBLEE ==='
        . PHP_EOL;

    $retained = [];

    // Les comptes récupérables ne doivent pas être supprimés.
    foreach (
        [
            86400 => 'valide',
            -3600 => 'expire depuis 1 h',
            -82800 => 'expire depuis 23 h'
        ] as $offset => $label
    ) {

        $account = createTestUser(
            $db,
            $roleId,
            testExpiration($db, $offset),
            $emails
        );

        checkTest(
            !deleteExpiredUnverifiedUserByEmail(
                $db,
                $account['email']
            ) &&
            getUserByEmail($db, $account['email']) !== false,
            'Compte conserve : ' . $label
        );

        $retained[] = $account;
    }


    // ==========================================
    // TESTS DE RENOUVELLEMENT ET DE CONSERVATION
    // ==========================================

    // Le compte dont le jeton a expiré depuis 23 heures
    // peut encore demander un nouveau lien.
    $recoverable = $retained[2];

    $renewedHash = hash('sha256', random_bytes(32));

    $renewedExpiration = testExpiration($db, 86400);

    checkTest(
        updateVerificationToken(
            $db,
            $recoverable['id'],
            $renewedHash,
            $renewedExpiration,
            true
        ),
        'Renouvellement avant expiration de l inscription'
    );

    $renewed = getUserByEmail(
        $db,
        $recoverable['email']
    );

    checkTest(
        $renewed !== false &&
        $renewed['token_expiration'] === $renewedExpiration &&
        getUserByToken($db, $recoverable['token']) === false &&
        !deleteExpiredUnverifiedUserByEmail(
            $db,
            $recoverable['email']
        ),
        'Nouvelle expiration et ancien jeton invalide : conservation prolongee'
    );

    // Vérification de la limitation des renvois.
    checkTest(
        !updateVerificationToken(
            $db,
            $recoverable['id'],
            $invalidToken,
            $renewedExpiration,
            true
        ),
        'Renvoi immediat refuse par le delai de 60 secondes'
    );

    // Simulation du passage des 60 secondes.
    setTestExpiration(
        $db,
        $recoverable['id'],
        testExpiration($db, 86340)
    );

    checkTest(
        updateVerificationToken(
            $db,
            $recoverable['id'],
            hash('sha256', random_bytes(32)),
            testExpiration($db, 86400),
            true
        ),
        'Renvoi autorise a partir de 60 secondes'
    );


    // ==========================================
    // TESTS DE SUPPRESSION CIBLEE
    // ==========================================

    // Les inscriptions abandonnées ne peuvent plus être renouvelées.
    foreach (
        [
            -86400 => '24 h',
            -90000 => '25 h'
        ] as $offset => $label
    ) {

        $account = createTestUser(
            $db,
            $roleId,
            testExpiration($db, $offset),
            $emails
        );

        $before = getUserByToken(
            $db,
            $account['token']
        );

        checkTest(
            !updateVerificationToken(
                $db,
                $account['id'],
                $invalidToken,
                $expiration
            ) &&
            !updateVerificationToken(
                $db,
                $account['id'],
                $invalidToken,
                $expiration,
                true
            ) &&
            getUserByToken($db, $account['token']) === $before,
            'Renouvellement refuse apres expiration : ' . $label
        );

        checkTest(
            deleteExpiredUnverifiedUserByEmail(
                $db,
                $account['email']
            ) &&
            getUserByEmail($db, $account['email']) === false &&
            getUserByToken($db, $account['token']) === false,
            'Suppression ciblee : ' . $label
        );

        checkTest(
            !deleteExpiredUnverifiedUserByEmail(
                $db,
                $account['email']
            ),
            'Suppression repetee sans effet'
        );
    }


    // ==========================================
    // TESTS DE REINSCRIPTION
    // ==========================================

    // L'adresse de la dernière inscription supprimée
    // peut être réutilisée.
    checkTest(
        createUser(
            $db,
            'Thomas',
            'Test',
            $account['email'],
            $hashedPassword,
            $roleId,
            hash('sha256', random_bytes(32)),
            testExpiration($db, 86400)
        ),
        'Reinscription autorisee'
    );

    $recreated = getUserByEmail(
        $db,
        $account['email']
    );

    checkTest(
        $recreated !== false &&
        (int) $recreated['id'] !== $account['id'] &&
        $recreated['email_verification_date'] === null,
        'Nouveau compte distinct et non confirme'
    );

    $retained[] = [
        'id' => (int) $recreated['id'],
        'email' => $account['email']
    ];


    // ==========================================
    // TESTS DE PROTECTION DES COMPTES
    // ==========================================

    // Force une date ancienne sur un compte confirmé
    // pour vérifier la protection de son statut.
    setTestExpiration(
        $db,
        $userId,
        testExpiration($db, -90000)
    );

    checkTest(
        !deleteExpiredUnverifiedUserByEmail($db, $email),
        'Compte confirme protege meme avec expiration ancienne'
    );

    $retained[] = [
        'id' => $userId,
        'email' => $email
    ];

    // Les comptes des autres rôles ne doivent pas être supprimés.
    foreach (
        ['admin', 'expert', 'content_creator'] as $name
    ) {

        $staff = createTestUser(
            $db,
            getTestRole($db, $name),
            testExpiration($db, -90000),
            $emails
        );

        checkTest(
            !deleteExpiredUnverifiedUserByEmail(
                $db,
                $staff['email']
            ),
            'Role protege : ' . $name
        );

        $retained[] = $staff;
    }

    // Un compte sans date d'expiration est conservé.
    $nullExpiration = createTestUser(
        $db,
        $roleId,
        $expiration,
        $emails
    );

    setTestExpiration(
        $db,
        $nullExpiration['id'],
        null
    );

    checkTest(
        !deleteExpiredUnverifiedUserByEmail(
            $db,
            $nullExpiration['email']
        ),
        'Expiration NULL : compte conserve'
    );

    $retained[] = $nullExpiration;

    // Une adresse inexistante ne provoque aucune suppression.
    checkTest(
        !deleteExpiredUnverifiedUserByEmail(
            $db,
            'test-' . bin2hex(random_bytes(12)) . '@example.com'
        ),
        'Adresse inexistante : aucune suppression'
    );


    // ==========================================
    // TESTS DE TRANSACTION ET ROLLBACK
    // ==========================================

    // Vérifie que le rollback d'une suppression ciblée
    // restaure l'ancien compte.
    $rollbackAccount = createTestUser(
        $db,
        $roleId,
        testExpiration($db, -90000),
        $emails
    );

    $db->exec('SAVEPOINT before_replacement');

    checkTest(
        deleteExpiredUnverifiedUserByEmail(
            $db,
            $rollbackAccount['email']
        ),
        'Suppression dans une transaction'
    );

    // Provoque un échec SQL en tentant de créer un doublon
    // de l'adresse confirmée.
    $replacementFailed = false;

    try {

        createUser(
            $db,
            'Thomas',
            'Test',
            $email,
            $hashedPassword,
            $roleId,
            hash('sha256', random_bytes(32)),
            testExpiration($db, 86400)
        );

    } catch (PDOException $exception) {

        if ((int) ($exception->errorInfo[1] ?? 0) !== 1062) {
            throw $exception;
        }

        $replacementFailed = true;
    }

    checkTest(
        $replacementFailed,
        'Echec SQL de creation simule apres suppression'
    );

    $db->exec('ROLLBACK TO SAVEPOINT before_replacement');

    checkTest(
        getUserByToken(
            $db,
            $rollbackAccount['token']
        ) !== false,
        'Rollback restaure le compte et le jeton'
    );

    $db->exec('RELEASE SAVEPOINT before_replacement');

    checkTest(
        deleteExpiredUnverifiedUserByEmail(
            $db,
            $rollbackAccount['email']
        ),
        'Nettoyage cible du compte de rollback'
    );


    // ==========================================
    // TESTS DE SUPPRESSION GLOBALE
    // ==========================================

    echo PHP_EOL;
    echo '=== TESTS DE SUPPRESSION GLOBALE ===' . PHP_EOL;

    // Ne jamais tester la suppression globale sur la base commune.
    if (
        !$isTestDb ||
        !in_array('--test-global-cleanup', $argv, true)
    ) {

        echo '[SKIP] Suppression globale : base _test isolee '
            . 'et option --test-global-cleanup requises.'
            . PHP_EOL;

    } else {

        // Exige une base de test sans autres inscriptions abandonnées.
        $existing = (int) $db->query(
            "SELECT COUNT(*)
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE r.name = 'client'
             AND u.email_verification_date IS NULL
             AND u.token_expiration <= DATE_SUB(
                 UTC_TIMESTAMP(),
                 INTERVAL 24 HOUR
             )"
        )->fetchColumn();

        if ($existing !== 0) {
            throw new RuntimeException(
                'Base de test non isolee ou contenant deja des inscriptions abandonnees.'
            );
        }

        $expiredA = createTestUser(
            $db,
            $roleId,
            testExpiration($db, -86400),
            $emails
        );

        $expiredB = createTestUser(
            $db,
            $roleId,
            testExpiration($db, -90000),
            $emails
        );

        checkTest(
            deleteExpiredUnverifiedUsers($db) === 2,
            'Deux comptes abandonnes supprimes'
        );

        foreach ([$expiredA, $expiredB] as $account) {

            checkTest(
                getUserByEmail(
                    $db,
                    $account['email']
                ) === false,
                'Compte abandonne absent apres nettoyage'
            );
        }

        // Vérification de tous les comptes protégés.
        foreach ($retained as $account) {

            $remaining = getUserByEmail(
                $db,
                $account['email']
            );

            checkTest(
                $remaining !== false &&
                (int) $remaining['id'] === $account['id'],
                'Compte protege conserve apres nettoyage global'
            );
        }

        checkTest(
            deleteExpiredUnverifiedUsers($db) === 0,
            'Deuxieme nettoyage global sans effet'
        );
    }

} catch (Throwable $exception) {

    $exitCode = 1;

    echo $exception instanceof PDOException
        ? '[FAIL] Erreur PDO, code : '
            . $exception->getCode() . PHP_EOL
        : $exception->getMessage() . PHP_EOL;

} finally {

    // Annulation de toutes les modifications,
    // même lorsqu'un test échoue.
    if ($transactionStarted) {

        try {

            if (!$db->inTransaction()) {
                throw new RuntimeException(
                    'Transaction interrompue : nettoyage a verifier.'
                );
            }

            $db->rollBack();

            echo '[INFO] Rollback effectue.' . PHP_EOL;

            // Vérification de la disparition des comptes fictifs.
            foreach (array_unique($emails) as $email) {

                checkTest(
                    getUserByEmail($db, $email) === false,
                    'Compte fictif absent apres rollback'
                );
            }

        } catch (Throwable $exception) {

            echo '[FAIL] Nettoyage non confirme. Verifier la base.'
                . PHP_EOL;

            $exitCode = 1;
        }
    }
}


// ==========================================
// RESULTAT GLOBAL
// ==========================================

echo $exitCode === 0
    ? 'Tous les tests executes ont reussi.' . PHP_EOL
    : 'Suite en echec.' . PHP_EOL;

exit($exitCode);