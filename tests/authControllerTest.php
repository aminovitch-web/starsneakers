
<?php

// Tests HTTP du contrôleur (exécution en CLI uniquement).
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

// ==========================================
// FONCTIONS UTILITAIRES
// ==========================================

// Vérifie le résultat d'un test.
function checkTest(bool $condition, string $testName): void
{
    if (!$condition) {
        throw new RuntimeException('[FAIL] ' . $testName);
    }

    echo '[PASS] ' . $testName . PHP_EOL;
}

// Envoie une requête HTTP en conservant la session.
function sendRequest(
    CurlHandle $curl,
    string $url,
    string $method,
    array $data = []
): array {
    curl_reset($curl);

    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEFILE => '',
        CURLOPT_TIMEOUT => 45
    ]);

    if ($method === 'POST') {
        curl_setopt(
            $curl,
            CURLOPT_POSTFIELDS,
            http_build_query($data)
        );

        curl_setopt($curl, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded'
        ]);
    }

    $response = curl_exec($curl);

    if ($response === false) {
        throw new RuntimeException(
            'Requete HTTP impossible : ' . curl_error($curl)
        );
    }

    $headerSize = curl_getinfo(
        $curl,
        CURLINFO_HEADER_SIZE
    );

    return [
        'status' => curl_getinfo($curl, CURLINFO_HTTP_CODE),
        'headers' => substr($response, 0, $headerSize),
        'body' => substr($response, $headerSize)
    ];
}

// Récupère la valeur d'un champ HTML.
function getFormValue(string $html, string $name): string
{
    $document = new DOMDocument();

    if (!@$document->loadHTML($html, LIBXML_NONET)) {
        throw new RuntimeException(
            'Impossible de lire le formulaire HTML.'
        );
    }

    $xpath = new DOMXPath($document);

    return (string) $xpath->evaluate(
        'string(//input[@name="' . $name . '"]/@value)'
    );
}

// Récupère et vérifie le jeton CSRF.
function getCsrfToken(string $html): string
{
    $token = getFormValue($html, 'csrf_token');

    if (!preg_match('/^[a-f0-9]{64}$/D', $token)) {
        throw new RuntimeException(
            'Champ csrf_token absent ou invalide dans la vue.'
        );
    }

    return $token;
}

// Vérifie la présence d'un message dans une réponse HTML.
function containsMessage(array $response, string $message): bool
{
    $body = html_entity_decode(
        strip_tags($response['body']),
        ENT_QUOTES,
        'UTF-8'
    );

    return $response['status'] === 200
        && str_contains($body, $message);
}

// Vérifie une redirection HTTP 303.
function redirectsTo(array $response, string $location): bool
{
    return $response['status'] === 303
        && preg_match(
            '/^Location:[ \t]*'
            . preg_quote($location, '/')
            . '[ \t]*\r?$/mi',
            $response['headers']
        ) === 1;
}

// Vérifie la présence d'un formulaire POST.
function hasForm(array $response, string $action): bool
{
    $document = new DOMDocument();

    if (!@$document->loadHTML($response['body'], LIBXML_NONET)) {
        return false;
    }

    $xpath = new DOMXPath($document);

    return $response['status'] === 200
        && (bool) $xpath->evaluate(
            'boolean(//form[@action="' . $action
            . '"][@method="POST" or @method="post"])'
        );
}

// Récupère l'état de confirmation d'un utilisateur.
function getVerificationState(PDO $db, int $userId): array|false
{
    $sql = "SELECT email_verification_date,
                   verification_token,
                   token_expiration
            FROM users
            WHERE id = :id";

    $stmt = $db->prepare($sql);

    $stmt->execute([
        'id' => $userId
    ]);

    return $stmt->fetch();
}

// Crée une nouvelle session HTTP indépendante.
function newTestSession(): CurlHandle
{
    $curl = curl_init();

    if ($curl === false) {
        throw new RuntimeException(
            'Impossible d initialiser cURL.'
        );
    }

    curl_setopt($curl, CURLOPT_COOKIEFILE, '');

    return $curl;
}



// Récupère uniquement un cookie de session encore valide.
function getSessionCookie(CurlHandle $curl): ?string
{
    $sessionName = (string) ini_get('session.name');

    $cookies = curl_getinfo(
        $curl,
        CURLINFO_COOKIELIST
    ) ?: [];

    foreach ($cookies as $cookie) {

        $parts = explode("\t", $cookie);

        if (count($parts) !== 7) {
            continue;
        }

        // Récupération de la date d'expiration.
        $expiration = (int) $parts[4];

        // Ignorer les cookies expirés.
        if ($expiration !== 0 && $expiration <= time()) {
            continue;
        }

        // Vérification du nom et de la valeur.
        if (
            $parts[5] === $sessionName &&
            $parts[6] !== ''
        ) {
            return $cookie;
        }
    }

    return null;
}
        

// Supprime uniquement le compte fictif créé par le test.
function deleteTestUser(
    PDO $db,
    int $userId,
    string $email
): void {
    try {

        $stmt = $db->prepare(
            'DELETE FROM users
             WHERE id = :id AND email = :email'
        );

        $stmt->execute([
            'id' => $userId,
            'email' => $email
        ]);

        checkTest(
            $stmt->rowCount() === 1 &&
            getUserByEmail($db, $email) === false,
            'Compte fictif supprime : nettoyage'
        );

    } catch (Throwable $exception) {

        echo '[FAIL] Nettoyage a verifier pour : '
            . $email . PHP_EOL;

        throw $exception;
    }
}


// ==========================================
// TESTS DE CONFIRMATION DE L'ADRESSE E-MAIL
// ==========================================

function testEmailVerification(
    PDO $db,
    CurlHandle $curl,
    string $baseUrl
): void {
    echo PHP_EOL;
    echo '=== TESTS DE CONFIRMATION EMAIL ===' . PHP_EOL;

    $verifyUrl = $baseUrl . '?page=verifyEmail';
    $loginUrl = $baseUrl . '?page=login';

    // Récupération du rôle client.
    $role = getRoleByName($db, 'client');

    if ($role === false) {
        throw new RuntimeException(
            'Le role client doit exister.'
        );
    }

    $testEmail = 'test-verification-'
        . bin2hex(random_bytes(12))
        . '@example.com';

    $testUserId = null;

    try {

        // TEST 1 : méthode HTTP interdite.
        $response = sendRequest($curl, $verifyUrl, 'DELETE');

        checkTest(
            $response['status'] === 405,
            'Verification : DELETE refuse'
        );

        // TEST 2 : token absent.
        $response = sendRequest($curl, $verifyUrl, 'GET');

        checkTest(
            containsMessage(
                $response,
                'Lien de confirmation invalide.'
            ),
            'Token absent'
        );

        // TEST 3 : token mal formé.
        $response = sendRequest(
            $curl,
            $verifyUrl . '&token=abc',
            'GET'
        );

        checkTest(
            containsMessage(
                $response,
                'Lien de confirmation invalide.'
            ),
            'Token mal forme'
        );

        // TEST 4 : token inexistant.
        $unknownToken = bin2hex(random_bytes(32));

        $response = sendRequest(
            $curl,
            $verifyUrl . '&token=' . $unknownToken,
            'GET'
        );

        checkTest(
            containsMessage(
                $response,
                'Lien invalide ou déjà utilisé.'
            ),
            'Token inexistant'
        );

        // Génération d'un token expiré.
        $token = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $token);

        $expiration = gmdate(
            'Y-m-d H:i:s',
            time() - 3600
        );

        // TEST 5 : création du compte fictif.
        checkTest(
            createUser(
                $db,
                'Thomas',
                'Test',
                $testEmail,
                password_hash(
                    bin2hex(random_bytes(24)),
                    PASSWORD_DEFAULT
                ),
                (int) $role['id'],
                $hashedToken,
                $expiration
            ),
            'Compte fictif cree'
        );

        $testUserId = (int) $db->lastInsertId();

        $initialState = getVerificationState(
            $db,
            $testUserId
        );

        // TEST 6 : compte non confirmé.
        checkTest(
            $initialState !== false &&
            $initialState['email_verification_date'] === null,
            'Compte initialement non confirme'
        );

        // TEST 7 : récupération du CSRF.
        $response = sendRequest($curl, $loginUrl, 'GET');

        $verificationCsrf = getCsrfToken(
            $response['body']
        );

        checkTest(
            $response['status'] === 200 &&
            strlen($verificationCsrf) === 64,
            'Session et CSRF disponibles'
        );

        // TEST 8 : ouverture du lien expiré.
        $response = sendRequest(
            $curl,
            $verifyUrl . '&token=' . $token,
            'GET'
        );

        checkTest(
            containsMessage(
                $response,
                'Le lien de confirmation a expiré.'
            ),
            'GET token expire refuse'
        );

        // TEST 9 : confirmation avec un token expiré.
        $response = sendRequest($curl, $verifyUrl, 'POST', [
            'csrf_token' => $verificationCsrf,
            'token' => $token
        ]);

        checkTest(
            containsMessage(
                $response,
                'Le lien de confirmation a expiré.'
            ),
            'POST token expire refuse'
        );

        // TEST 10 : aucune modification SQL.
        checkTest(
            getVerificationState($db, $testUserId)
                === $initialState,
            'Token expire : aucune modification SQL'
        );

        // Génération d'un nouveau token valide.
        $token = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $token);

        $expiration = gmdate(
            'Y-m-d H:i:s',
            time() + 86400
        );

        // TEST 11 : renouvellement du token.
        checkTest(
            updateVerificationToken(
                $db,
                $testUserId,
                $hashedToken,
                $expiration
            ),
            'Nouveau token enregistre'
        );

        $before = getVerificationState($db, $testUserId);

        // TEST 12 : ouverture d'un lien valide.
        $response = sendRequest(
            $curl,
            $verifyUrl . '&token=' . $token,
            'GET'
        );

        $formToken = getFormValue(
            $response['body'],
            'token'
        );

        checkTest(
            $response['status'] === 200 &&
            $formToken === $token,
            'Formulaire de confirmation affiche'
        );

        // TEST 13 : CSRF du formulaire.
        $verificationCsrf = getCsrfToken(
            $response['body']
        );

        checkTest(
            strlen($verificationCsrf) === 64,
            'CSRF du formulaire valide'
        );

        // TEST 14 : GET ne confirme pas le compte.
        checkTest(
            getVerificationState($db, $testUserId) === $before,
            'GET ne modifie pas la base'
        );

        // TEST 15 : confirmation sans CSRF.
        $response = sendRequest($curl, $verifyUrl, 'POST', [
            'token' => $token
        ]);

        checkTest(
            $response['status'] === 403,
            'Confirmation sans CSRF refusee'
        );

        // TEST 16 : confirmation avec faux CSRF.
        $response = sendRequest($curl, $verifyUrl, 'POST', [
            'csrf_token' => 'incorrect',
            'token' => $token
        ]);

        checkTest(
            $response['status'] === 403,
            'Confirmation avec faux CSRF refusee'
        );

        // TEST 17 : aucune modification SQL.
        checkTest(
            getVerificationState($db, $testUserId) === $before,
            'CSRF invalide : aucune modification SQL'
        );

        // TEST 18 : confirmation réelle et redirection.
        $response = sendRequest($curl, $verifyUrl, 'POST', [
            'csrf_token' => $verificationCsrf,
            'token' => $token
        ]);

        checkTest(
            redirectsTo($response, '?page=login'),
            'Redirection apres confirmation'
        );

        $after = getVerificationState($db, $testUserId);

        // TEST 19 : date de confirmation enregistrée.
        checkTest(
            $after !== false &&
            $after['email_verification_date'] !== null,
            'Date de confirmation enregistree'
        );

        // TEST 20 : suppression du token.
        checkTest(
            $after !== false &&
            $after['verification_token'] === null &&
            $after['token_expiration'] === null,
            'Token et expiration supprimes'
        );

        // TEST 21 : message de succès.
        $response = sendRequest($curl, $loginUrl, 'GET');

        checkTest(
            containsMessage(
                $response,
                'Votre adresse e-mail a été confirmée.'
            ),
            'Message de confirmation affiche'
        );

        // TEST 22 : réutilisation du lien en GET.
        $response = sendRequest(
            $curl,
            $verifyUrl . '&token=' . $token,
            'GET'
        );

        checkTest(
            containsMessage(
                $response,
                'Lien invalide ou déjà utilisé.'
            ),
            'Ancien lien refuse en GET'
        );

        // TEST 23 : réutilisation du token en POST.
        $response = sendRequest($curl, $verifyUrl, 'POST', [
            'csrf_token' => $verificationCsrf,
            'token' => $token
        ]);

        checkTest(
            containsMessage(
                $response,
                'Lien invalide ou déjà utilisé.'
            ),
            'Ancien token refuse en POST'
        );

        // TEST 24 : aucune modification supplémentaire.
        checkTest(
            getVerificationState($db, $testUserId) === $after,
            'Reutilisation : aucune modification SQL'
        );

    } finally {

        // TEST 25 : nettoyage du compte fictif.
        if ($testUserId !== null && $testUserId > 0) {
            deleteTestUser($db, $testUserId, $testEmail);
        }
    }

    echo 'Tests de confirmation termines.' . PHP_EOL;
}


// ==========================================
// TESTS DE RENVOI DU LIEN DE CONFIRMATION
// ==========================================

function testResendVerification(
    PDO $db,
    string $baseUrl,
    string $testEmail
): void {
    echo PHP_EOL;
    echo '=== TESTS DE RENVOI EMAIL ===' . PHP_EOL;

    // Configuration des URL.
    $registerUrl = $baseUrl . '?page=register';
    $pendingUrl = $registerUrl . '&pending=1';
    $resendUrl = $baseUrl . '?page=resendVerification';
    $verifyUrl = $baseUrl . '?page=verifyEmail';

    $destination = '?page=register&pending=1';

    $genericMessage =
        'Si un compte non confirmé correspond à cette adresse, un nouveau lien pourra vous être envoyé.';

    $curl = newTestSession();
    $otherCurl = null;
    $confirmedCurl = null;
    $testUserId = null;

    try {

        // TEST 1 : aucun formulaire de renvoi avant inscription.
        $response = sendRequest($curl, $registerUrl, 'GET');

        checkTest(
            $response['status'] === 200 &&
            !hasForm($response, '?page=resendVerification'),
            'Renvoi absent du formulaire d inscription initial'
        );

        // TEST 2 : formulaire présent à l'étape de confirmation.
        $response = sendRequest($curl, $pendingUrl, 'GET');

        checkTest(
            hasForm($response, '?page=resendVerification'),
            'Formulaire de renvoi present'
        );

        $csrf = getCsrfToken($response['body']);

        // TESTS 3 ET 4 : méthodes HTTP interdites.
        foreach (['GET', 'DELETE'] as $method) {

            $response = sendRequest(
                $curl,
                $resendUrl,
                $method
            );

            checkTest(
                $response['status'] === 405 &&
                preg_match(
                    '/^Allow:[ \t]*POST[ \t]*\r?$/mi',
                    $response['headers']
                ) === 1,
                'Renvoi : ' . $method . ' refuse'
            );
        }

        // TEST 5 : demande sans CSRF.
        $response = sendRequest($curl, $resendUrl, 'POST', [
            'email' => 'adresse-invalide'
        ]);

        checkTest(
            $response['status'] === 403,
            'Renvoi sans CSRF refuse'
        );

        // TEST 6 : demande avec faux CSRF.
        $response = sendRequest($curl, $resendUrl, 'POST', [
            'csrf_token' => 'incorrect',
            'email' => 'adresse-invalide'
        ]);

        checkTest(
            $response['status'] === 403,
            'Renvoi avec faux CSRF refuse'
        );

        // TEST 7 : adresse e-mail invalide.
        $response = sendRequest($curl, $resendUrl, 'POST', [
            'csrf_token' => $csrf,
            'email' => 'adresse-invalide'
        ]);

        checkTest(
            redirectsTo($response, $destination),
            'Renvoi : adresse invalide redirigee'
        );

        // TEST 8 : affichage du message générique.
        $response = sendRequest($curl, $pendingUrl, 'GET');

        checkTest(
            containsMessage($response, $genericMessage),
            'Message generique apres adresse invalide'
        );

        // TEST 9 : compte inexistant.
        $unknownEmail = 'test-inexistant-'
            . bin2hex(random_bytes(12))
            . '@example.com';

        $response = sendRequest($curl, $resendUrl, 'POST', [
            'csrf_token' => $csrf,
            'email' => $unknownEmail
        ]);

        checkTest(
            redirectsTo($response, $destination),
            'Renvoi : compte inexistant redirige'
        );

        // TEST 10 : même message pour un compte inexistant.
        $response = sendRequest($curl, $pendingUrl, 'GET');

        checkTest(
            containsMessage($response, $genericMessage),
            'Meme message pour un compte inexistant'
        );

        // TEST 11 : aucun compte créé par le renvoi.
        checkTest(
            getUserByEmail($db, $unknownEmail) === false,
            'Renvoi ne cree pas de compte'
        );

        // Les tests suivants peuvent envoyer un vrai e-mail.
        if ($testEmail === '') {

            echo '[SKIP] Definir STARSNEAKERS_TEST_EMAIL '
                . 'pour tester le renvoi reel.'
                . PHP_EOL;

            return;
        }

        // Protection des comptes existants.
        if (getUserByEmail($db, $testEmail) !== false) {
            throw new RuntimeException(
                'Adresse de test deja inscrite. '
                . 'Utiliser une autre adresse personnelle.'
            );
        }

        // Récupération du rôle client.
        $role = getRoleByName($db, 'client');

        if ($role === false) {
            throw new RuntimeException(
                'Le role client doit exister.'
            );
        }

        // Préparation d'un ancien token expiré.
        $oldToken = bin2hex(random_bytes(32));
        $oldHash = hash('sha256', $oldToken);

        $oldExpiration = gmdate(
            'Y-m-d H:i:s',
            time() - 3600
        );

        // TEST 12 : création du compte temporaire.
        checkTest(
            createUser(
                $db,
                'Thomas',
                'TestRenvoi',
                $testEmail,
                password_hash(
                    bin2hex(random_bytes(24)),
                    PASSWORD_DEFAULT
                ),
                (int) $role['id'],
                $oldHash,
                $oldExpiration
            ),
            'Compte de test du renvoi cree'
        );

        $testUserId = (int) $db->lastInsertId();

        $before = getVerificationState(
            $db,
            $testUserId
        );

        // TEST 13 : vérification de l'état initial.
        checkTest(
            $before !== false &&
            $before['email_verification_date'] === null &&
            $before['verification_token'] === $oldHash,
            'Etat initial du compte de renvoi'
        );

        // TEST 14 : limitation des demandes par session.
        $response = sendRequest($curl, $resendUrl, 'POST', [
            'csrf_token' => $csrf,
            'email' => $testEmail
        ]);

        checkTest(
            redirectsTo($response, $destination) &&
            getVerificationState($db, $testUserId) === $before,
            'Delai de session : demande immediate refusee'
        );

        // Création d'une session indépendante.
        $otherCurl = newTestSession();

        $response = sendRequest(
            $otherCurl,
            $pendingUrl,
            'GET'
        );

        $otherCsrf = getCsrfToken($response['body']);

        // TEST 15 : faux CSRF sans modification SQL.
        $response = sendRequest(
            $otherCurl,
            $resendUrl,
            'POST',
            [
                'csrf_token' => 'incorrect',
                'email' => $testEmail
            ]
        );

        checkTest(
            $response['status'] === 403 &&
            getVerificationState($db, $testUserId) === $before,
            'Renvoi : CSRF invalide sans modification SQL'
        );

        // Demande réelle de renvoi via Brevo.
        $startedAt = time();

        $response = sendRequest(
            $otherCurl,
            $resendUrl,
            'POST',
            [
                'csrf_token' => $otherCsrf,
                'email' => $testEmail
            ]
        );

        $finishedAt = time();

        // TEST 16 : redirection après renvoi.
        checkTest(
            redirectsTo($response, $destination),
            'Renvoi valide : redirection inscription'
        );

        $after = getVerificationState(
            $db,
            $testUserId
        );

        // TEST 17 : nouveau token enregistré.
        checkTest(
            $after !== false &&
            $after['email_verification_date'] === null &&
            is_string($after['verification_token']) &&
            preg_match(
                '/^[a-f0-9]{64}$/D',
                $after['verification_token']
            ) === 1 &&
            $after['verification_token'] !== $oldHash,
            'Nouveau token hache enregistre'
        );

        // TEST 18 : nouvelle expiration de 24 heures.
        checkTest(
            is_string($after['token_expiration']) &&
            $after['token_expiration'] >= gmdate(
                'Y-m-d H:i:s',
                $startedAt + 86400
            ) &&
            $after['token_expiration'] <= gmdate(
                'Y-m-d H:i:s',
                $finishedAt + 86400
            ),
            'Nouvelle expiration a 24 heures'
        );

        // TEST 19 : ancien token supprimé.
        checkTest(
            getUserByToken($db, $oldHash) === false,
            'Ancien token retire de MySQL'
        );

        // TEST 20 : ancien lien inutilisable.
        $response = sendRequest(
            $otherCurl,
            $verifyUrl . '&token=' . $oldToken,
            'GET'
        );

        checkTest(
            containsMessage(
                $response,
                'Lien invalide ou déjà utilisé.'
            ),
            'Ancien lien refuse par le controleur'
        );

        // TEST 21 : message après renvoi.
        $response = sendRequest(
            $otherCurl,
            $pendingUrl,
            'GET'
        );

        checkTest(
            containsMessage($response, $genericMessage),
            'Message generique apres renvoi valide'
        );

        // Nouvelle session pour tester le délai en base.
        $confirmedCurl = newTestSession();

        $response = sendRequest(
            $confirmedCurl,
            $pendingUrl,
            'GET'
        );

        $freshCsrf = getCsrfToken($response['body']);

        // TEST 22 : limitation des demandes par compte.
        $response = sendRequest(
            $confirmedCurl,
            $resendUrl,
            'POST',
            [
                'csrf_token' => $freshCsrf,
                'email' => $testEmail
            ]
        );

        checkTest(
            redirectsTo($response, $destination) &&
            getVerificationState($db, $testUserId) === $after,
            'Delai par compte : renvoi immediat refuse'
        );

        // TEST 23 : confirmation du compte temporaire.
        checkTest(
            verifyUserEmail(
                $db,
                $testUserId,
                $after['verification_token']
            ),
            'Compte temporaire confirme'
        );

        $confirmedState = getVerificationState(
            $db,
            $testUserId
        );

        // Création d'une nouvelle session indépendante.
        curl_close($confirmedCurl);

        $confirmedCurl = newTestSession();

        $response = sendRequest(
            $confirmedCurl,
            $pendingUrl,
            'GET'
        );

        $freshCsrf = getCsrfToken($response['body']);

        // TEST 24 : refus du renvoi après confirmation.
        $response = sendRequest(
            $confirmedCurl,
            $resendUrl,
            'POST',
            [
                'csrf_token' => $freshCsrf,
                'email' => $testEmail
            ]
        );

        checkTest(
            redirectsTo($response, $destination) &&
            getVerificationState($db, $testUserId)
                === $confirmedState,
            'Renvoi refuse pour un compte deja confirme'
        );

        // TEST 25 : message générique identique.
        $response = sendRequest(
            $confirmedCurl,
            $pendingUrl,
            'GET'
        );

        checkTest(
            containsMessage($response, $genericMessage),
            'Meme message pour un compte deja confirme'
        );

        echo '[INFO] Verifier la reception du mail Brevo.'
            . PHP_EOL;

    } finally {

        curl_close($curl);

        if ($otherCurl instanceof CurlHandle) {
            curl_close($otherCurl);
        }

        if ($confirmedCurl instanceof CurlHandle) {
            curl_close($confirmedCurl);
        }

        // TEST 26 : nettoyage du compte de test.
        if ($testUserId !== null && $testUserId > 0) {
            deleteTestUser($db, $testUserId, $testEmail);
        }
    }

    echo 'Tests de renvoi termines.' . PHP_EOL;
}


// ==========================================
// TESTS DE CONNEXION REUSSIE ET DECONNEXION
// ==========================================

function testLogout(PDO $db, string $baseUrl): void
{
    echo PHP_EOL;
    echo '=== TESTS DE DECONNEXION ===' . PHP_EOL;

    $loginUrl = $baseUrl . '?page=login';
    $homeUrl = $baseUrl . '?page=home';
    $logoutUrl = $baseUrl . '?page=logout';

    // Préparation des données fictives.
    $email = 'test-logout-'
        . bin2hex(random_bytes(12))
        . '@example.com';

    $password = bin2hex(random_bytes(24));

    $tokenHash = hash(
        'sha256',
        bin2hex(random_bytes(32))
    );

    $testUserId = null;
    $curl = newTestSession();
    $replayCurl = null;

    try {

        // Récupération du rôle client.
        $role = getRoleByName($db, 'client');

        if ($role === false) {
            throw new RuntimeException(
                'Le role client doit exister.'
            );
        }

        // TEST 1 : création d'un compte fictif.
        checkTest(
            createUser(
                $db,
                'Thomas',
                'TestLogout',
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                (int) $role['id'],
                $tokenHash,
                gmdate('Y-m-d H:i:s', time() + 86400)
            ),
            'Compte de test deconnexion cree'
        );

        $testUserId = (int) $db->lastInsertId();

        // Récupération du CSRF de connexion.
        $login = sendRequest($curl, $loginUrl, 'GET');

        $csrf = getCsrfToken($login['body']);

        $credentials = [
            'csrf_token' => $csrf,
            'email' => $email,
            'password' => $password
        ];

        // TEST 2 : connexion avant confirmation.
        $response = sendRequest(
            $curl,
            $loginUrl,
            'POST',
            $credentials
        );

        checkTest(
            containsMessage(
                $response,
                'Veuillez confirmer votre adresse e-mail.'
            ),
            'Connexion refusee avant confirmation'
        );

        // TEST 3 : confirmation du compte fictif.
        checkTest(
            verifyUserEmail(
                $db,
                $testUserId,
                $tokenHash
            ),
            'Compte de test confirme'
        );

        $state = getVerificationState($db, $testUserId);

        $anonymousCookie = getSessionCookie($curl);

        // TEST 4 : connexion réussie.
        $response = sendRequest(
            $curl,
            $loginUrl,
            'POST',
            $credentials
        );

        checkTest(
            redirectsTo($response, '?page=home'),
            'Connexion reussie : redirection accueil'
        );

        // TEST 5 : renouvellement de la session.
        $authenticatedCookie = getSessionCookie($curl);

        checkTest(
            $anonymousCookie !== null &&
            $authenticatedCookie !== null &&
            $anonymousCookie !== $authenticatedCookie,
            'Identifiant de session renouvele'
        );

        // TEST 6 : formulaire de déconnexion présent.
        $response = sendRequest($curl, $homeUrl, 'GET');

        checkTest(
            hasForm($response, '?page=logout'),
            'Formulaire de deconnexion affiche'
        );

        // Récupération du CSRF du formulaire de déconnexion.
        $document = new DOMDocument();

        if (!@$document->loadHTML(
            $response['body'],
            LIBXML_NONET
        )) {
            throw new RuntimeException(
                'Page accueil illisible.'
            );
        }

        $xpath = new DOMXPath($document);

        $logoutCsrf = (string) $xpath->evaluate(
            'string(//form[@action="?page=logout"]'
            . '//input[@name="csrf_token"]/@value)'
        );

        // TEST 7 : renouvellement du CSRF après connexion.
        checkTest(
            preg_match('/^[a-f0-9]{64}$/D', $logoutCsrf) === 1 &&
            $logoutCsrf !== $csrf,
            'CSRF renouvele apres connexion'
        );

        // TESTS 8 ET 9 : méthodes HTTP interdites.
        foreach (['GET', 'DELETE'] as $method) {

            $response = sendRequest(
                $curl,
                $logoutUrl,
                $method
            );

            checkTest(
                $response['status'] === 405 &&
                preg_match(
                    '/^Allow:[ \t]*POST[ \t]*\r?$/mi',
                    $response['headers']
                ) === 1,
                'Deconnexion : ' . $method . ' refuse'
            );
        }

        // TEST 10 : déconnexion sans CSRF.
        $response = sendRequest(
            $curl,
            $logoutUrl,
            'POST'
        );

        checkTest(
            $response['status'] === 403,
            'Deconnexion sans CSRF refusee'
        );

        // TEST 11 : déconnexion avec faux CSRF.
        $response = sendRequest($curl, $logoutUrl, 'POST', [
            'csrf_token' => 'incorrect'
        ]);

        checkTest(
            $response['status'] === 403,
            'Deconnexion avec faux CSRF refusee'
        );

        // TEST 12 : session conservée après les refus.
        $response = sendRequest($curl, $loginUrl, 'GET');

        checkTest(
            redirectsTo($response, '?page=home'),
            'Session conservee apres tentatives invalides'
        );

        // TEST 13 : déconnexion réelle.
        $response = sendRequest($curl, $logoutUrl, 'POST', [
            'csrf_token' => $logoutCsrf
        ]);

        checkTest(
            redirectsTo($response, '?page=home'),
            'Deconnexion valide : redirection accueil'
        );

        // TEST 14 : suppression du cookie.
        checkTest(
            getSessionCookie($curl) === null,
            'Cookie de session supprime'
        );

        // TEST 15 : disparition du bouton de déconnexion.
        $response = sendRequest($curl, $homeUrl, 'GET');

        checkTest(
            $response['status'] === 200 &&
            !hasForm($response, '?page=logout'),
            'Accueil : formulaire de deconnexion absent'
        );

        // TEST 16 : retour possible à la connexion.
        $response = sendRequest($curl, $loginUrl, 'GET');

        checkTest(
            hasForm($response, '?page=login'),
            'Formulaire de connexion de nouveau accessible'
        );

        // TEST 17 : nouveau CSRF.
        $newCsrf = getCsrfToken($response['body']);

        checkTest(
            $newCsrf !== $logoutCsrf,
            'Ancien CSRF remplace apres deconnexion'
        );

        // TEST 18 : réutilisation de l'ancien CSRF.
        $response = sendRequest($curl, $logoutUrl, 'POST', [
            'csrf_token' => $logoutCsrf
        ]);

        checkTest(
            $response['status'] === 403,
            'Ancien CSRF refuse apres deconnexion'
        );

        // Simulation de réutilisation de l'ancien cookie.
        $replayCurl = newTestSession();

        if (!curl_setopt(
            $replayCurl,
            CURLOPT_COOKIELIST,
            $authenticatedCookie
        )) {
            throw new RuntimeException(
                'Impossible de restaurer le cookie de test.'
            );
        }

        // TEST 19 : ancien cookie inutilisable.
        $response = sendRequest(
            $replayCurl,
            $loginUrl,
            'GET'
        );

        checkTest(
            hasForm($response, '?page=login'),
            'Ancien cookie ne permet plus de se connecter'
        );

        // TEST 20 : aucune modification du compte.
        checkTest(
            getVerificationState($db, $testUserId) === $state &&
            getUserByEmail($db, $email) !== false,
            'Deconnexion : donnees du compte conservees'
        );

    } finally {

        curl_close($curl);

        if ($replayCurl instanceof CurlHandle) {
            curl_close($replayCurl);
        }

        // TEST 21 : nettoyage du compte fictif.
        if ($testUserId !== null && $testUserId > 0) {
            deleteTestUser($db, $testUserId, $email);
        }
    }

    echo 'Tests de deconnexion termines.' . PHP_EOL;
}


// ==========================================
// EXECUTION PRINCIPALE DES TESTS
// ==========================================

$exitCode = 0;
$curl = null;

try {

    // Autorisation explicite d'utiliser la base commune.
    if (!in_array('--allow-shared-db', $argv, true)) {
        throw new RuntimeException(
            'Utiliser --allow-shared-db uniquement '
            . 'sur la base de developpement.'
        );
    }

    // Vérification des fichiers nécessaires.
    $root = dirname(__DIR__);

    foreach ([
        'config/database.php',
        'models/account/userModel.php',
        'models/account/roleModel.php',
        'controllers/account/authController.php',
        'views/account/auth/register.php',
        'views/account/auth/login.php',
        'views/account/auth/verify_email.php',
        'public/index.php'
    ] as $file) {

        if (!is_file($root . '/' . $file)) {
            throw new RuntimeException(
                'Prerequis manquant : ' . $file
            );
        }
    }

    // Vérification de la configuration.
    $env = parse_ini_file(
        $root . '/.env',
        false,
        INI_SCANNER_RAW
    );

    if ($env === false) {
        throw new RuntimeException(
            'Impossible de lire le fichier .env.'
        );
    }

    if (($env['DB_NAME'] ?? '') !== 'starsneakers_database') {
        throw new RuntimeException(
            'Base de developpement incorrecte.'
        );
    }

    // Chargement de PDO et des modèles.
    require_once $root . '/config/database.php';
    require_once $root . '/models/account/userModel.php';
    require_once $root . '/models/account/roleModel.php';

    // Vérification de la base réellement utilisée.
    if (
        $db->query('SELECT DATABASE()')->fetchColumn()
        !== 'starsneakers_database'
    ) {
        throw new RuntimeException(
            'Base de developpement incorrecte.'
        );
    }

    // Utilisation du fuseau horaire UTC.
    $db->exec("SET time_zone = '+00:00'");

    echo '[INFO] Base commune de developpement autorisee.'
        . PHP_EOL;

    // Configuration des URL.
    $baseUrl = 'http://127.0.0.1:8000/';
    $registerUrl = $baseUrl . '?page=register';
    $loginUrl = $baseUrl . '?page=login';

    // Initialisation de la session HTTP.
    $curl = newTestSession();

    echo PHP_EOL;
    echo '=== TESTS INSCRIPTION ET CONNEXION ===' . PHP_EOL;

    // GET : affichage de l'inscription.
    $register = sendRequest($curl, $registerUrl, 'GET');

    checkTest(
        $register['status'] === 200,
        'GET inscription'
    );

    // Récupération du CSRF.
    $registerToken = getCsrfToken($register['body']);

    checkTest(
        strlen($registerToken) === 64,
        'Jeton CSRF inscription'
    );

    // GET : affichage de la connexion.
    $login = sendRequest($curl, $loginUrl, 'GET');

    checkTest(
        $login['status'] === 200,
        'GET connexion'
    );

    $loginToken = getCsrfToken($login['body']);

    checkTest(
        $registerToken === $loginToken,
        'Jeton conserve dans la meme session'
    );

    // Tests des méthodes HTTP et du CSRF.
    foreach ([$registerUrl, $loginUrl] as $url) {

        $response = sendRequest($curl, $url, 'DELETE');

        checkTest(
            $response['status'] === 405 &&
            preg_match(
                '/^Allow:\s*GET,\s*POST\s*$/mi',
                $response['headers']
            ) === 1,
            'DELETE refuse : ' . parse_url(
                $url,
                PHP_URL_QUERY
            )
        );

        $response = sendRequest($curl, $url, 'POST');

        checkTest(
            $response['status'] === 403,
            'CSRF absent : ' . parse_url(
                $url,
                PHP_URL_QUERY
            )
        );

        $response = sendRequest($curl, $url, 'POST', [
            'csrf_token' => 'incorrect'
        ]);

        checkTest(
            $response['status'] === 403,
            'CSRF incorrect : ' . parse_url(
                $url,
                PHP_URL_QUERY
            )
        );
    }

    // Inscription incomplète.
    $response = sendRequest($curl, $registerUrl, 'POST', [
        'csrf_token' => $registerToken
    ]);

    checkTest(
        containsMessage(
            $response,
            'Tous les champs sont obligatoires.'
        ),
        'Inscription incomplete'
    );

    // Données fictives d'inscription.
    $data = [
        'csrf_token' => $registerToken,
        'first_name' => 'Thomas',
        'last_name' => 'Test',
        'email' => 'email-invalide',
        'password' => 'TestPassword2026!',
        'confirm_password' => 'TestPassword2026!'
    ];

    // Adresse e-mail invalide.
    $response = sendRequest(
        $curl,
        $registerUrl,
        'POST',
        $data
    );

    checkTest(
        containsMessage($response, 'Adresse e-mail invalide.'),
        'Email invalide refuse'
    );

    // Mot de passe trop court.
    $data['email'] = 'test-'
        . bin2hex(random_bytes(12))
        . '@example.com';

    $data['password'] = 'court';
    $data['confirm_password'] = 'court';

    $response = sendRequest(
        $curl,
        $registerUrl,
        'POST',
        $data
    );

    checkTest(
        containsMessage($response, 'au moins 12 caractères'),
        'Mot de passe trop court'
    );

    // Confirmation du mot de passe différente.
    $data['password'] = 'TestPassword2026!';
    $data['confirm_password'] = 'AutrePassword2026!';

    $response = sendRequest(
        $curl,
        $registerUrl,
        'POST',
        $data
    );

    checkTest(
        containsMessage(
            $response,
            'Les mots de passe ne correspondent pas.'
        ),
        'Confirmation differente'
    );

    // Connexion incomplète.
    $response = sendRequest($curl, $loginUrl, 'POST', [
        'csrf_token' => $loginToken
    ]);

    checkTest(
        containsMessage(
            $response,
            'Tous les champs sont obligatoires.'
        ),
        'Connexion incomplete'
    );

    // Connexion avec un compte inexistant.
    $response = sendRequest($curl, $loginUrl, 'POST', [
        'csrf_token' => $loginToken,
        'email' => 'test-'
            . bin2hex(random_bytes(12))
            . '@example.com',
        'password' => 'TestPassword2026!'
    ]);

    checkTest(
        containsMessage(
            $response,
            'Identifiants incorrects.'
        ),
        'Compte inexistant refuse'
    );


    // ======================================
    // EXECUTION DES TESTS DE CONFIRMATION
    // ======================================

    testEmailVerification(
        $db,
        $curl,
        $baseUrl
    );


    // ======================================
    // EXECUTION DES TESTS DE RENVOI
    // ======================================

    // Adresse réelle fournie facultativement dans le terminal.
    $testEmail = trim(
        (string) getenv('STARSNEAKERS_TEST_EMAIL')
    );

    // Vérification de l'adresse fournie.
    if (
        $testEmail !== '' &&
        (
            strlen($testEmail) > 254 ||
            !filter_var($testEmail, FILTER_VALIDATE_EMAIL) ||
            preg_match(
                '/@(?:example\.(?:com|net|org)|[^@]+\.(?:test|invalid|localhost))$/i',
                $testEmail
            )
        )
    ) {
        throw new RuntimeException(
            'Utiliser une adresse e-mail reelle '
            . 'que vous controlez.'
        );
    }

    testResendVerification(
        $db,
        $baseUrl,
        $testEmail
    );


    // ======================================
    // EXECUTION DES TESTS DE DECONNEXION
    // ======================================

    testLogout(
        $db,
        $baseUrl
    );


    // ======================================
    // RESULTAT GLOBAL
    // ======================================

    echo PHP_EOL;

    echo 'Tous les tests HTTP executes ont reussi.'
        . PHP_EOL;

    if ($testEmail === '') {

        echo '[NON COUVERT] Renvoi reel, delais de renvoi '
            . 'et compte confirme : adresse de test requise.'
            . PHP_EOL;
    }

    echo '[NON COUVERT] Inscription valide via HTTP '
        . 'et reception effective des mails Brevo.'
        . PHP_EOL;

} catch (Throwable $exception) {

    echo $exception->getMessage() . PHP_EOL;

    $exitCode = 1;

} finally {

    if ($curl instanceof CurlHandle) {
        curl_close($curl);
    }
}

exit($exitCode);
