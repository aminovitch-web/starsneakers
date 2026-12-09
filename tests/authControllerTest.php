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


// Crée un compte fictif sans envoyer d'e-mail.
function createHttpTestUser(
    PDO $db,
    string $email,
    int $offset
): array {
    if (getUserByEmail($db, $email) !== false) {
        throw new RuntimeException(
            'Adresse de test deja utilisee : ' . $email
        );
    }

    $role = getRoleByName($db, 'client');

    if ($role === false) {
        throw new RuntimeException(
            'Le role client doit exister.'
        );
    }

    $password = 'Test-' . bin2hex(random_bytes(24));

    $token = bin2hex(random_bytes(32));

    $hash = hash('sha256', $token);

    $expiration = gmdate(
        'Y-m-d H:i:s',
        time() + $offset
    );

    if (!createUser(
        $db,
        'Thomas',
        'Test',
        $email,
        password_hash($password, PASSWORD_DEFAULT),
        (int) $role['id'],
        $hash,
        $expiration
    )) {
        throw new RuntimeException(
            'Creation du compte fictif impossible.'
        );
    }

    return [
        'id' => (int) $db->lastInsertId(),
        'email' => $email,
        'password' => $password,
        'token' => $token,
        'hash' => $hash
    ];
}


// Récupère un CSRF sans autoriser la reprise de l'inscription.
function getLoginCsrf(
    CurlHandle $curl,
    string $baseUrl
): string {
    $response = sendRequest(
        $curl,
        $baseUrl . '?page=login',
        'GET'
    );

    checkTest(
        $response['status'] === 200,
        'Formulaire de connexion accessible'
    );

    return getCsrfToken($response['body']);
}


// Vérifie les identifiants pour ouvrir un contexte
// de confirmation sans authentifier le client.
function authorizePendingSession(
    CurlHandle $curl,
    string $baseUrl,
    array $account
): string {
    $csrf = getLoginCsrf($curl, $baseUrl);

    $response = sendRequest(
        $curl,
        $baseUrl . '?page=login',
        'POST',
        [
            'csrf_token' => $csrf,
            'email' => $account['email'],
            'password' => $account['password']
        ]
    );

    checkTest(
        redirectsTo(
            $response,
            '?page=register&pending=1'
        ),
        'Reprise autorisee avec identifiants corrects'
    );

    $response = sendRequest(
        $curl,
        $baseUrl . '?page=register&pending=1',
        'GET'
    );

    checkTest(
        hasForm($response, '?page=resendVerification') &&
        getFormValue(
            $response['body'],
            'email'
        ) === $account['email'],
        'Formulaire de renvoi lie au compte'
    );

    return getCsrfToken($response['body']);
}


// Vérifie que le champ e-mail du renvoi est en lecture seule.
function hasReadonlyResendEmail(array $response): bool
{
    $document = new DOMDocument();

    if (
        $response['status'] !== 200 ||
        !@$document->loadHTML(
            $response['body'],
            LIBXML_NONET
        )
    ) {
        return false;
    }

    $xpath = new DOMXPath($document);

    return (bool) $xpath->evaluate(
        'boolean(//form[@action="?page=resendVerification"]'
        . '//input[@name="email"][@readonly])'
    );
}


// Simule l'expiration d'une inscription fictive.
function expireHttpTestUser(PDO $db, array $account): void
{
    $stmt = $db->prepare(
        'UPDATE users
         SET token_expiration = DATE_SUB(
             UTC_TIMESTAMP(),
             INTERVAL 25 HOUR
         )
         WHERE id = :id
         AND email = :email
         AND email_verification_date IS NULL'
    );

    $stmt->execute([
        'id' => $account['id'],
        'email' => $account['email']
    ]);

    checkTest(
        $stmt->rowCount() === 1,
        'Expiration de l inscription fictive simulee'
    );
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

        // Méthode HTTP interdite.
        $response = sendRequest(
            $curl,
            $verifyUrl,
            'DELETE'
        );

        checkTest(
            $response['status'] === 405,
            'Verification : DELETE refuse'
        );

        // Jeton absent.
        $response = sendRequest(
            $curl,
            $verifyUrl,
            'GET'
        );

        checkTest(
            containsMessage(
                $response,
                'Lien de confirmation invalide.'
            ),
            'Token absent'
        );

        // Jeton mal formé.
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

        // Jeton inexistant.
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

        // Génération d'un jeton expiré depuis une heure.
        $token = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $token);

        $expiration = gmdate(
            'Y-m-d H:i:s',
            time() - 3600
        );

        // Création du compte fictif.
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

        checkTest(
            $initialState !== false &&
            $initialState['email_verification_date'] === null,
            'Compte initialement non confirme'
        );

        // Récupération du CSRF.
        $response = sendRequest(
            $curl,
            $loginUrl,
            'GET'
        );

        $verificationCsrf = getCsrfToken(
            $response['body']
        );

        checkTest(
            $response['status'] === 200 &&
            strlen($verificationCsrf) === 64,
            'Session et CSRF disponibles'
        );

        // Ouverture du lien expiré.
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

        // Confirmation avec un jeton expiré.
        $response = sendRequest(
            $curl,
            $verifyUrl,
            'POST',
            [
                'csrf_token' => $verificationCsrf,
                'token' => $token
            ]
        );

        checkTest(
            containsMessage(
                $response,
                'Le lien de confirmation a expiré.'
            ),
            'POST token expire refuse'
        );

        checkTest(
            getVerificationState(
                $db,
                $testUserId
            ) === $initialState,
            'Token expire : aucune modification SQL'
        );

        // Génération d'un nouveau jeton valide.
        $token = bin2hex(random_bytes(32));

        $hashedToken = hash('sha256', $token);

        $expiration = gmdate(
            'Y-m-d H:i:s',
            time() + 86400
        );

        checkTest(
            updateVerificationToken(
                $db,
                $testUserId,
                $hashedToken,
                $expiration
            ),
            'Nouveau token enregistre'
        );

        $before = getVerificationState(
            $db,
            $testUserId
        );

        // Ouverture du lien valide.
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

        $verificationCsrf = getCsrfToken(
            $response['body']
        );

        checkTest(
            strlen($verificationCsrf) === 64,
            'CSRF du formulaire valide'
        );

        // GET ne doit pas confirmer le compte.
        checkTest(
            getVerificationState(
                $db,
                $testUserId
            ) === $before,
            'GET ne modifie pas la base'
        );

        // Confirmation sans CSRF.
        $response = sendRequest(
            $curl,
            $verifyUrl,
            'POST',
            [
                'token' => $token
            ]
        );

        checkTest(
            $response['status'] === 403,
            'Confirmation sans CSRF refusee'
        );

        // Confirmation avec faux CSRF.
        $response = sendRequest(
            $curl,
            $verifyUrl,
            'POST',
            [
                'csrf_token' => 'incorrect',
                'token' => $token
            ]
        );

        checkTest(
            $response['status'] === 403,
            'Confirmation avec faux CSRF refusee'
        );

        checkTest(
            getVerificationState(
                $db,
                $testUserId
            ) === $before,
            'CSRF invalide : aucune modification SQL'
        );

        // Confirmation réelle.
        $response = sendRequest(
            $curl,
            $verifyUrl,
            'POST',
            [
                'csrf_token' => $verificationCsrf,
                'token' => $token
            ]
        );

        checkTest(
            redirectsTo($response, '?page=login'),
            'Redirection apres confirmation'
        );

        $after = getVerificationState(
            $db,
            $testUserId
        );

        checkTest(
            $after !== false &&
            $after['email_verification_date'] !== null,
            'Date de confirmation enregistree'
        );

        checkTest(
            $after['verification_token'] === null &&
            $after['token_expiration'] === null,
            'Token et expiration supprimes'
        );

        // Affichage du message de succès.
        $response = sendRequest(
            $curl,
            $loginUrl,
            'GET'
        );

        checkTest(
            containsMessage(
                $response,
                'Votre adresse e-mail a été confirmée.'
            ),
            'Message de confirmation affiche'
        );

        // Réutilisation du lien en GET.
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

        // Réutilisation du jeton en POST.
        $response = sendRequest(
            $curl,
            $verifyUrl,
            'POST',
            [
                'csrf_token' => $verificationCsrf,
                'token' => $token
            ]
        );

        checkTest(
            containsMessage(
                $response,
                'Lien invalide ou déjà utilisé.'
            ),
            'Ancien token refuse en POST'
        );

        checkTest(
            getVerificationState(
                $db,
                $testUserId
            ) === $after,
            'Reutilisation : aucune modification SQL'
        );

    } finally {

        // Nettoyage du compte fictif.
        if ($testUserId !== null && $testUserId > 0) {

            deleteTestUser(
                $db,
                $testUserId,
                $testEmail
            );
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

    $registerUrl = $baseUrl . '?page=register';
    $pendingUrl = $registerUrl . '&pending=1';
    $resendUrl = $baseUrl . '?page=resendVerification';
    $verifyUrl = $baseUrl . '?page=verifyEmail';

    $destination = '?page=register&pending=1';

    $genericMessage =
        'Si votre inscription est toujours en cours, un nouveau lien pourra vous être envoyé. Si elle a expiré, veuillez vous réinscrire.';

    $sessions = [];
    $accounts = [];

    try {

        $curl = $sessions[] = newTestSession();

        // Aucun formulaire de renvoi avant inscription.
        $response = sendRequest(
            $curl,
            $registerUrl,
            'GET'
        );

        checkTest(
            $response['status'] === 200 &&
            !hasForm(
                $response,
                '?page=resendVerification'
            ),
            'Renvoi absent de l inscription initiale'
        );

        // Vérification de la suppression de l'ancien lien.
        $document = new DOMDocument();

        @$document->loadHTML(
            $response['body'],
            LIBXML_NONET
        );

        $xpath = new DOMXPath($document);

        checkTest(
            !(bool) $xpath->evaluate(
                'boolean(//a[@href="?page=register&pending=1"])'
            ),
            'Ancien lien permanent absent'
        );

        $csrf = getCsrfToken($response['body']);

        // Accès direct sans inscription autorisée.
        $response = sendRequest(
            $curl,
            $pendingUrl,
            'GET'
        );

        checkTest(
            redirectsTo($response, '?page=login'),
            'Acces direct au renvoi sans autorisation refuse'
        );

        // Méthodes HTTP interdites.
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
                ) === 1 &&
                str_contains($response['body'], 'Renvoyer le lien de confirmation'),
                'Renvoi : ' . $method . ' refuse avec une page d’aide'
            );
        }

        // Renvoi sans CSRF.
        $response = sendRequest(
            $curl,
            $resendUrl,
            'POST',
            [
                'email' => 'adresse-invalide'
            ]
        );

        checkTest(
            $response['status'] === 403 &&
            str_contains($response['body'], 'Renvoyer le lien de confirmation'),
            'Renvoi sans CSRF refuse avec une page d’aide'
        );

        // Renvoi avec faux CSRF.
        $response = sendRequest(
            $curl,
            $resendUrl,
            'POST',
            [
                'csrf_token' => 'incorrect',
                'email' => 'adresse-invalide'
            ]
        );

        checkTest(
            $response['status'] === 403 &&
            str_contains($response['body'], 'Renvoyer le lien de confirmation'),
            'Renvoi avec faux CSRF refuse avec une page d’aide'
        );

        // Création d'une inscription récupérable.
        $account = $accounts[] = createHttpTestUser(
            $db,
            'test-resend-'
                . bin2hex(random_bytes(12))
                . '@example.com',
            -3600
        );

        $before = getVerificationState(
            $db,
            $account['id']
        );

        checkTest(
            $before !== false &&
            $before['email_verification_date'] === null &&
            $before['verification_token'] === $account['hash'],
            'Etat initial du compte de renvoi'
        );

        // Une session non autorisée ne peut pas renouveler le jeton.
        $response = sendRequest(
            $curl,
            $resendUrl,
            'POST',
            [
                'csrf_token' => $csrf,
                'email' => $account['email']
            ]
        );

        checkTest(
            redirectsTo($response, $destination) &&
            getVerificationState(
                $db,
                $account['id']
            ) === $before,
            'Session non autorisee : aucune modification SQL'
        );

        checkTest(
            redirectsTo(
                sendRequest($curl, $pendingUrl, 'GET'),
                '?page=login'
            ),
            'Renvoi direct ne donne pas acces au formulaire'
        );

        // Ouverture d'une session autorisée.
        $owner = $sessions[] = newTestSession();

        $ownerCsrf = authorizePendingSession(
            $owner,
            $baseUrl,
            $account
        );

        checkTest(
            hasReadonlyResendEmail(
                sendRequest($owner, $pendingUrl, 'GET')
            ),
            'Adresse du renvoi en lecture seule'
        );

        // Adresse invalide.
        $response = sendRequest(
            $owner,
            $resendUrl,
            'POST',
            [
                'csrf_token' => $ownerCsrf,
                'email' => 'adresse-invalide'
            ]
        );

        checkTest(
            redirectsTo($response, $destination),
            'Adresse invalide redirigee'
        );

        checkTest(
            containsMessage(
                sendRequest($owner, $pendingUrl, 'GET'),
                $genericMessage
            ),
            'Message generique apres adresse invalide'
        );

        // Adresse inconnue.
        $unknownEmail = 'test-inexistant-'
            . bin2hex(random_bytes(12))
            . '@example.com';

        $response = sendRequest(
            $owner,
            $resendUrl,
            'POST',
            [
                'csrf_token' => $ownerCsrf,
                'email' => $unknownEmail
            ]
        );

        checkTest(
            redirectsTo($response, $destination) &&
            getUserByEmail($db, $unknownEmail) === false,
            'Renvoi ne cree pas de compte'
        );

        $response = sendRequest(
            $owner,
            $pendingUrl,
            'GET'
        );

        checkTest(
            containsMessage(
                $response,
                $genericMessage
            ) &&
            getFormValue(
                $response['body'],
                'email'
            ) === $account['email'],
            'Adresse inconnue : message identique et contexte conserve'
        );

        // Création d'un autre compte fictif.
        $other = $accounts[] = createHttpTestUser(
            $db,
            'test-other-'
                . bin2hex(random_bytes(12))
                . '@example.com',
            -3600
        );

        $otherBefore = getVerificationState(
            $db,
            $other['id']
        );

        // Nouvelle session autorisée pour tester
        // la falsification de l'adresse de renvoi.
        $tamper = $sessions[] = newTestSession();

        $tamperCsrf = authorizePendingSession(
            $tamper,
            $baseUrl,
            $account
        );

        $response = sendRequest(
            $tamper,
            $resendUrl,
            'POST',
            [
                'csrf_token' => $tamperCsrf,
                'email' => $other['email']
            ]
        );

        checkTest(
            redirectsTo($response, $destination) &&
            getVerificationState(
                $db,
                $other['id']
            ) === $otherBefore &&
            getVerificationState(
                $db,
                $account['id']
            ) === $before,
            'Adresse falsifiee : aucun compte modifie'
        );

        $response = sendRequest(
            $tamper,
            $pendingUrl,
            'GET'
        );

        checkTest(
            getFormValue(
                $response['body'],
                'email'
            ) === $account['email'],
            'Adresse de session non remplacee'
        );

        // Autorisation avant expiration de l'inscription.
        $expiredSession = $sessions[] = newTestSession();

        $expiredCsrf = authorizePendingSession(
            $expiredSession,
            $baseUrl,
            $account
        );

        // Simulation du dépassement du délai de conservation.
        expireHttpTestUser($db, $account);

        $expiredState = getVerificationState(
            $db,
            $account['id']
        );

        $response = sendRequest(
            $expiredSession,
            $resendUrl,
            'POST',
            [
                'csrf_token' => $expiredCsrf,
                'email' => $account['email']
            ]
        );

        checkTest(
            redirectsTo($response, $destination) &&
            getVerificationState(
                $db,
                $account['id']
            ) === $expiredState,
            'Renvoi apres expiration refuse meme avec session autorisee'
        );

        // Protection des comptes confirmés.
        $confirmedSession = $sessions[] = newTestSession();

        $confirmed = $accounts[] = createHttpTestUser(
            $db,
            'test-confirmed-'
                . bin2hex(random_bytes(12))
                . '@example.com',
            86400
        );

        $confirmedCsrf = authorizePendingSession(
            $confirmedSession,
            $baseUrl,
            $confirmed
        );

        checkTest(
            verifyUserEmail(
                $db,
                $confirmed['id'],
                $confirmed['hash']
            ),
            'Compte temporaire confirme'
        );

        $confirmedState = getVerificationState(
            $db,
            $confirmed['id']
        );

        $response = sendRequest(
            $confirmedSession,
            $resendUrl,
            'POST',
            [
                'csrf_token' => $confirmedCsrf,
                'email' => $confirmed['email']
            ]
        );

        checkTest(
            redirectsTo($response, $destination) &&
            getVerificationState(
                $db,
                $confirmed['id']
            ) === $confirmedState,
            'Renvoi refuse pour compte confirme'
        );

        $response = sendRequest(
            $confirmedSession,
            $pendingUrl,
            'GET'
        );

        checkTest(
            containsMessage($response, $genericMessage) ||
            redirectsTo($response, '?page=login'),
            'Compte confirme : pas de divulgation supplementaire'
        );


        // ==========================================
        // TESTS NECESSITANT UN ENVOI REEL
        // ==========================================

        if ($testEmail === '') {

            echo '[SKIP] Renvoi autorise et delais HTTP : '
                . 'STARSNEAKERS_TEST_EMAIL requis.'
                . PHP_EOL;

            return;
        }

        // Utilisation exclusive d'une adresse de test contrôlée.
        $real = $accounts[] = createHttpTestUser(
            $db,
            $testEmail,
            -3600
        );

        $realBefore = getVerificationState(
            $db,
            $real['id']
        );

        $realSession = $sessions[] = newTestSession();

        $realCsrf = authorizePendingSession(
            $realSession,
            $baseUrl,
            $real
        );

        // Faux CSRF sur une session autorisée.
        $response = sendRequest(
            $realSession,
            $resendUrl,
            'POST',
            [
                'csrf_token' => 'incorrect',
                'email' => $testEmail
            ]
        );

        checkTest(
            $response['status'] === 403 &&
            getVerificationState(
                $db,
                $real['id']
            ) === $realBefore,
            'Faux CSRF : aucun renouvellement'
        );

        // Demande réelle de renvoi.
        $startedAt = time();

        $response = sendRequest(
            $realSession,
            $resendUrl,
            'POST',
            [
                'csrf_token' => $realCsrf,
                'email' => $testEmail
            ]
        );

        $finishedAt = time();

        checkTest(
            redirectsTo($response, $destination),
            'Renvoi valide : redirection inscription'
        );

        $after = getVerificationState(
            $db,
            $real['id']
        );

        checkTest(
            $after !== false &&
            $after['email_verification_date'] === null &&
            is_string($after['verification_token']) &&
            preg_match(
                '/^[a-f0-9]{64}$/D',
                $after['verification_token']
            ) === 1 &&
            $after['verification_token'] !== $real['hash'],
            'Nouveau token hache enregistre'
        );

        // Vérification de la nouvelle expiration.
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

        checkTest(
            getUserByToken(
                $db,
                $real['hash']
            ) === false,
            'Ancien token retire de MySQL'
        );

        $response = sendRequest(
            $realSession,
            $verifyUrl . '&token=' . $real['token'],
            'GET'
        );

        checkTest(
            containsMessage(
                $response,
                'Lien invalide ou déjà utilisé.'
            ),
            'Ancien lien refuse'
        );

        checkTest(
            containsMessage(
                sendRequest(
                    $realSession,
                    $pendingUrl,
                    'GET'
                ),
                $genericMessage
            ),
            'Message generique apres renvoi valide'
        );

        // Simulation d'une expiration autorisant un renouvellement SQL.
        // Permet de tester indépendamment le délai de session.
        $stmt = $db->prepare(
            'UPDATE users
             SET token_expiration = DATE_ADD(
                 UTC_TIMESTAMP(),
                 INTERVAL 23 HOUR
             )
             WHERE id = :id AND email = :email'
        );

        $stmt->execute([
            'id' => $real['id'],
            'email' => $testEmail
        ]);

        $eligible = getVerificationState(
            $db,
            $real['id']
        );

        if (time() - $startedAt < 55) {

            $response = sendRequest(
                $realSession,
                $resendUrl,
                'POST',
                [
                    'csrf_token' => $realCsrf,
                    'email' => $testEmail
                ]
            );

            checkTest(
                redirectsTo($response, $destination) &&
                getVerificationState(
                    $db,
                    $real['id']
                ) === $eligible,
                'Delai de session : refus avant 60 secondes'
            );

        } else {

            echo '[SKIP] Delai de session : requetes trop longues '
                . 'pour tester la limite sans ambiguite.'
                . PHP_EOL;
        }

        // Nouvelle session autorisée pour tester
        // la limitation directement dans MySQL.
        $fresh = $sessions[] = newTestSession();

        $freshCsrf = authorizePendingSession(
            $fresh,
            $baseUrl,
            $real
        );

        $stmt = $db->prepare(
            'UPDATE users
             SET token_expiration = DATE_ADD(
                 UTC_TIMESTAMP(),
                 INTERVAL 24 HOUR
             )
             WHERE id = :id AND email = :email'
        );

        $stmt->execute([
            'id' => $real['id'],
            'email' => $testEmail
        ]);

        $recent = getVerificationState(
            $db,
            $real['id']
        );

        $response = sendRequest(
            $fresh,
            $resendUrl,
            'POST',
            [
                'csrf_token' => $freshCsrf,
                'email' => $testEmail
            ]
        );

        checkTest(
            redirectsTo($response, $destination) &&
            getVerificationState(
                $db,
                $real['id']
            ) === $recent,
            'Delai par compte : autre session autorisee bloquee'
        );

        echo '[INFO] Renouvellement SQL verifie ; '
            . 'reception du mail Brevo a controler manuellement.'
            . PHP_EOL;

    } finally {

        // Fermeture des sessions HTTP.
        foreach ($sessions as $session) {
            curl_close($session);
        }

        // Suppression exclusive des comptes fictifs mémorisés.
        foreach ($accounts as $account) {

            deleteTestUser(
                $db,
                $account['id'],
                $account['email']
            );
        }
    }

    echo 'Tests de renvoi termines.' . PHP_EOL;
}


// ==========================================
// TESTS DE REPRISE ET D'EXPIRATION
// DES INSCRIPTIONS
// ==========================================

function testPendingRegistration(
    PDO $db,
    string $baseUrl,
    string $testEmail
): void {
    echo PHP_EOL;
    echo '=== TESTS DES INSCRIPTIONS EN ATTENTE ==='
        . PHP_EOL;

    $registerUrl = $baseUrl . '?page=register';
    $pendingUrl = $registerUrl . '&pending=1';
    $loginUrl = $baseUrl . '?page=login';
    $resendUrl = $baseUrl . '?page=resendVerification';
    $verifyUrl = $baseUrl . '?page=verifyEmail';

    $sessions = [];
    $accounts = [];

    $realOwned = false;
    $realOldId = null;
    $realPassword = null;
    $realOldPassword = null;

    try {

        // Création d'une inscription toujours récupérable.
        $account = $accounts[] = createHttpTestUser(
            $db,
            'test-pending-'
                . bin2hex(random_bytes(12))
                . '@example.com',
            -3600
        );

        $before = getVerificationState(
            $db,
            $account['id']
        );

        $curl = $sessions[] = newTestSession();

        $response = sendRequest(
            $curl,
            $registerUrl,
            'GET'
        );

        $csrf = getCsrfToken($response['body']);

        // Tentative de reprise avec un mauvais mot de passe.
        $data = [
            'csrf_token' => $csrf,
            'first_name' => 'Autre',
            'last_name' => 'Nom',
            'email' => $account['email'],
            'password' => 'IncorrectPassword2026!',
            'confirm_password' => 'IncorrectPassword2026!'
        ];

        $response = sendRequest(
            $curl,
            $registerUrl,
            'POST',
            $data
        );

        checkTest(
            containsMessage(
                $response,
                'Impossible de créer le compte avec les informations fournies.'
            ) &&
            getVerificationState(
                $db,
                $account['id']
            ) === $before,
            'Reprise avec mauvais mot de passe refusee'
        );

        checkTest(
            redirectsTo(
                sendRequest($curl, $pendingUrl, 'GET'),
                '?page=login'
            ),
            'Mot de passe incorrect : aucun contexte de reprise'
        );

        // Reprise avec le bon mot de passe.
        $data['password'] = $account['password'];

        $data['confirm_password'] = $account['password'];

        $response = sendRequest(
            $curl,
            $registerUrl,
            'POST',
            $data
        );

        checkTest(
            redirectsTo(
                $response,
                '?page=register&pending=1'
            ),
            'Inscription existante : reprise avec bon mot de passe'
        );

        $stored = getUserByEmail(
            $db,
            $account['email']
        );

        // La reprise ne doit pas écraser les données du compte.
        checkTest(
            $stored !== false &&
            (int) $stored['id'] === $account['id'] &&
            $stored['first_name'] === 'Thomas' &&
            password_verify(
                $account['password'],
                $stored['password']
            ) &&
            getVerificationState(
                $db,
                $account['id']
            ) === $before,
            'Reprise : aucun ecrasement du compte ni renouvellement implicite'
        );

        // Formulaire de renvoi accessible.
        $response = sendRequest(
            $curl,
            $pendingUrl,
            'GET'
        );

        checkTest(
            hasReadonlyResendEmail($response),
            'Reprise : formulaire de renvoi autorise'
        );

        $csrf = getCsrfToken($response['body']);

        // Une reprise ne doit pas authentifier le client.
        checkTest(
            hasForm(
                sendRequest($curl, $loginUrl, 'GET'),
                '?page=login'
            ),
            'Reprise ne connecte pas le client'
        );

        // Simulation du dépassement du délai de conservation.
        expireHttpTestUser($db, $account);

        $response = sendRequest(
            $curl,
            $loginUrl,
            'POST',
            [
                'csrf_token' => $csrf,
                'email' => $account['email'],
                'password' => $account['password']
            ]
        );

        checkTest(
            containsMessage(
                $response,
                'Votre inscription a expiré.'
            ),
            'Connexion : inscription abandonnee signalee'
        );

        // Suppression ciblée du compte fictif abandonné.
        checkTest(
            deleteExpiredUnverifiedUserByEmail(
                $db,
                $account['email']
            ),
            'Compte fictif abandonne supprime'
        );

        // Le lien de l'ancien compte ne doit plus fonctionner.
        $response = sendRequest(
            $curl,
            $verifyUrl . '&token=' . $account['token'],
            'GET'
        );

        checkTest(
            containsMessage(
                $response,
                'Lien invalide ou déjà utilisé.'
            ),
            'Lien du compte supprime refuse'
        );

        // Une ancienne session ne doit pas recréer le compte.
        $response = sendRequest(
            $curl,
            $resendUrl,
            'POST',
            [
                'csrf_token' => $csrf,
                'email' => $account['email']
            ]
        );

        checkTest(
            redirectsTo(
                $response,
                '?page=register&pending=1'
            ) &&
            getUserByEmail(
                $db,
                $account['email']
            ) === false,
            'Ancienne session : renvoi ne recree pas le compte'
        );

        checkTest(
            hasForm(
                sendRequest($curl, $loginUrl, 'GET'),
                '?page=login'
            ),
            'Ancienne session non authentifiee'
        );

        // Le contexte obsolète doit également être invalidé
        // lors de l'affichage de la page de confirmation.
        $stalePage = sendRequest(
            $curl,
            $pendingUrl,
            'GET'
        );

        $staleBlocked =
            redirectsTo($stalePage, '?page=login') ||
            redirectsTo($stalePage, '?page=register') ||
            (
                $stalePage['status'] === 200 &&
                !hasForm(
                    $stalePage,
                    '?page=resendVerification'
                )
            );

        if (!$staleBlocked) {

            echo '[INFO] Session obsolete : formulaire de renvoi '
                . 'encore affiche (controleur a corriger).'
                . PHP_EOL;
        }


        // ==========================================
        // PROTECTION DES COMPTES CONFIRMES
        // ==========================================

        $confirmed = $accounts[] = createHttpTestUser(
            $db,
            'test-pending-confirmed-'
                . bin2hex(random_bytes(12))
                . '@example.com',
            86400
        );

        $confirmSession = $sessions[] = newTestSession();

        $confirmCsrf = authorizePendingSession(
            $confirmSession,
            $baseUrl,
            $confirmed
        );

        // Confirmation depuis une session autorisée.
        $response = sendRequest(
            $confirmSession,
            $verifyUrl,
            'POST',
            [
                'csrf_token' => $confirmCsrf,
                'token' => $confirmed['token']
            ]
        );

        checkTest(
            redirectsTo($response, '?page=login'),
            'Confirmation HTTP reussie'
        );

        // La confirmation doit supprimer le contexte de reprise.
        checkTest(
            redirectsTo(
                sendRequest(
                    $confirmSession,
                    $pendingUrl,
                    'GET'
                ),
                '?page=login'
            ),
            'Confirmation : contexte de reprise efface'
        );

        $confirmedState = getVerificationState(
            $db,
            $confirmed['id']
        );

        $response = sendRequest(
            $confirmSession,
            $registerUrl,
            'GET'
        );

        $data['csrf_token'] = getCsrfToken(
            $response['body']
        );

        $data['email'] = $confirmed['email'];

        $data['password'] = $confirmed['password'];

        $data['confirm_password'] = $confirmed['password'];

        // Tentative d'inscription avec une adresse confirmée.
        $response = sendRequest(
            $confirmSession,
            $registerUrl,
            'POST',
            $data
        );

        checkTest(
            containsMessage(
                $response,
                'Impossible de créer le compte avec les informations fournies.'
            ) &&
            getVerificationState(
                $db,
                $confirmed['id']
            ) === $confirmedState,
            'Inscription avec adresse confirmee refusee'
        );


        // ==========================================
        // TESTS REELS D'INSCRIPTION ET REINSCRIPTION
        // ==========================================

        if ($testEmail === '') {

            echo '[SKIP] Creation et reinscription HTTP reelles : '
                . 'STARSNEAKERS_TEST_EMAIL requis.'
                . PHP_EOL;

        } else {

            // Ne jamais utiliser un compte déjà existant.
            if (getUserByEmail($db, $testEmail) !== false) {
                throw new RuntimeException(
                    'Adresse reelle de test deja inscrite.'
                );
            }

            $realSession = $sessions[] = newTestSession();

            $response = sendRequest(
                $realSession,
                $registerUrl,
                'GET'
            );

            $data['csrf_token'] = getCsrfToken(
                $response['body']
            );

            $data['email'] = $testEmail;

            $realOldPassword = 'Test-'
                . bin2hex(random_bytes(24));

            $data['password'] = $realOldPassword;

            $data['confirm_password'] = $realOldPassword;

            $data['first_name'] = 'Thomas';
            $data['last_name'] = 'Test';

            $realOwned = true;

            // Inscription valide via HTTP.
            $response = sendRequest(
                $realSession,
                $registerUrl,
                'POST',
                $data
            );

            checkTest(
                redirectsTo(
                    $response,
                    '?page=register&pending=1'
                ),
                'Inscription valide par HTTP'
            );

            $old = getUserByEmail($db, $testEmail);

            checkTest(
                $old !== false &&
                $old['email_verification_date'] === null &&
                password_verify(
                    $realOldPassword,
                    $old['password']
                ),
                'Compte HTTP cree et mot de passe hache'
            );

            $realOldId = (int) $old['id'];

            $oldState = getVerificationState(
                $db,
                $realOldId
            );

            checkTest(
                $oldState !== false &&
                is_string($oldState['verification_token']),
                'Jeton initial enregistre'
            );

            // Simulation d'une inscription abandonnée.
            expireHttpTestUser(
                $db,
                [
                    'id' => $realOldId,
                    'email' => $testEmail
                ]
            );

            // Nouvelle inscription depuis une session indépendante.
            $replacement = $sessions[] = newTestSession();

            $response = sendRequest(
                $replacement,
                $registerUrl,
                'GET'
            );

            $data['csrf_token'] = getCsrfToken(
                $response['body']
            );

            $realPassword = 'Test-'
                . bin2hex(random_bytes(24));

            $data['password'] = $realPassword;

            $data['confirm_password'] = $realPassword;

            $response = sendRequest(
                $replacement,
                $registerUrl,
                'POST',
                $data
            );

            checkTest(
                redirectsTo(
                    $response,
                    '?page=register&pending=1'
                ),
                'Reinscription HTTP apres expiration'
            );

            $new = getUserByEmail($db, $testEmail);

            // Le nouveau compte doit être distinct de l'ancien.
            checkTest(
                $new !== false &&
                (int) $new['id'] !== $realOldId &&
                $new['email_verification_date'] === null &&
                password_verify(
                    $realPassword,
                    $new['password']
                ) &&
                getVerificationState(
                    $db,
                    $realOldId
                ) === false &&
                getUserByToken(
                    $db,
                    $oldState['verification_token']
                ) === false,
                'Ancien compte supprime et nouveau compte distinct cree'
            );

            checkTest(
                hasReadonlyResendEmail(
                    sendRequest(
                        $replacement,
                        $pendingUrl,
                        'GET'
                    )
                ),
                'Nouveau compte : contexte de confirmation valide'
            );

            echo '[INFO] Deux envois Brevo possibles pour ce scenario ; '
                . 'reception a verifier manuellement.'
                . PHP_EOL;
        }

        // Signale la régression après les autres scénarios
        // afin de ne pas masquer leurs résultats.
        checkTest(
            $staleBlocked,
            'Session obsolete : formulaire de renvoi inaccessible'
        );

    } finally {

        foreach ($sessions as $session) {
            curl_close($session);
        }

        // Certains comptes ont déjà été supprimés par les tests.
        foreach ($accounts as $account) {

            if (
                getVerificationState(
                    $db,
                    $account['id']
                ) !== false
            ) {

                deleteTestUser(
                    $db,
                    $account['id'],
                    $account['email']
                );
            }
        }

        // Nettoyage du compte créé par inscription HTTP.
        if ($realOwned) {

            $user = getUserByEmail($db, $testEmail);

            if ($user !== false) {

                // Ne supprime jamais un compte dont
                // l'origine de test n'est pas prouvée.
                if (
                    (
                        $realOldPassword !== null &&
                        password_verify(
                            $realOldPassword,
                            $user['password']
                        )
                    ) ||
                    (
                        $realPassword !== null &&
                        password_verify(
                            $realPassword,
                            $user['password']
                        )
                    )
                ) {

                    deleteTestUser(
                        $db,
                        (int) $user['id'],
                        $testEmail
                    );

                } else {

                    throw new RuntimeException(
                        'Nettoyage refuse : compte non reconnu a l adresse de test.'
                    );
                }
            }
        }
    }
}


// ==========================================
// TESTS DE CONNEXION ET DECONNEXION
// ==========================================

function testLogout(PDO $db, string $baseUrl): void
{
    echo PHP_EOL;
    echo '=== TESTS DE DECONNEXION ===' . PHP_EOL;

    $loginUrl = $baseUrl . '?page=login';
    $homeUrl = $baseUrl . '?page=home';
    $logoutUrl = $baseUrl . '?page=logout';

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

        $role = getRoleByName($db, 'client');

        if ($role === false) {
            throw new RuntimeException(
                'Le role client doit exister.'
            );
        }

        // Création d'un compte fictif.
        checkTest(
            createUser(
                $db,
                'Thomas',
                'TestLogout',
                $email,
                password_hash(
                    $password,
                    PASSWORD_DEFAULT
                ),
                (int) $role['id'],
                $tokenHash,
                gmdate(
                    'Y-m-d H:i:s',
                    time() + 86400
                )
            ),
            'Compte de test deconnexion cree'
        );

        $testUserId = (int) $db->lastInsertId();

        // Récupération du CSRF.
        $login = sendRequest(
            $curl,
            $loginUrl,
            'GET'
        );

        $csrf = getCsrfToken($login['body']);

        $credentials = [
            'csrf_token' => $csrf,
            'email' => $email,
            'password' => $password
        ];

        // Connexion avant confirmation.
        $response = sendRequest(
            $curl,
            $loginUrl,
            'POST',
            $credentials
        );

        checkTest(
            redirectsTo(
                $response,
                '?page=register&pending=1'
            ),
            'Connexion refusee avant confirmation : redirection'
        );

        // Vérification de l'absence de session authentifiée.
        checkTest(
            hasForm(
                sendRequest($curl, $loginUrl, 'GET'),
                '?page=login'
            ),
            'Compte non confirme : session non authentifiee'
        );

        // Confirmation du compte fictif.
        checkTest(
            verifyUserEmail(
                $db,
                $testUserId,
                $tokenHash
            ),
            'Compte de test confirme'
        );

        $state = getVerificationState(
            $db,
            $testUserId
        );

        $anonymousCookie = getSessionCookie($curl);

        // Connexion réussie.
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

        // Renouvellement de l'identifiant de session.
        $authenticatedCookie = getSessionCookie($curl);

        checkTest(
            $anonymousCookie !== null &&
            $authenticatedCookie !== null &&
            $anonymousCookie !== $authenticatedCookie,
            'Identifiant de session renouvele'
        );

        // Présence du formulaire de déconnexion.
        $response = sendRequest(
            $curl,
            $homeUrl,
            'GET'
        );

        checkTest(
            hasForm($response, '?page=logout'),
            'Formulaire de deconnexion affiche'
        );

        // Récupération du CSRF de déconnexion.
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

        // Renouvellement du CSRF après connexion.
        checkTest(
            preg_match(
                '/^[a-f0-9]{64}$/D',
                $logoutCsrf
            ) === 1 &&
            $logoutCsrf !== $csrf,
            'CSRF renouvele apres connexion'
        );

        // Méthodes HTTP interdites.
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

        // Déconnexion sans CSRF.
        $response = sendRequest(
            $curl,
            $logoutUrl,
            'POST'
        );

        checkTest(
            $response['status'] === 403,
            'Deconnexion sans CSRF refusee'
        );

        // Déconnexion avec faux CSRF.
        $response = sendRequest(
            $curl,
            $logoutUrl,
            'POST',
            [
                'csrf_token' => 'incorrect'
            ]
        );

        checkTest(
            $response['status'] === 403,
            'Deconnexion avec faux CSRF refusee'
        );

        // Conservation de la session après les refus.
        $response = sendRequest(
            $curl,
            $loginUrl,
            'GET'
        );

        checkTest(
            redirectsTo($response, '?page=home'),
            'Session conservee apres tentatives invalides'
        );

        // Déconnexion réelle.
        $response = sendRequest(
            $curl,
            $logoutUrl,
            'POST',
            [
                'csrf_token' => $logoutCsrf
            ]
        );

        checkTest(
            redirectsTo($response, '?page=home'),
            'Deconnexion valide : redirection accueil'
        );

        // Suppression du cookie.
        checkTest(
            getSessionCookie($curl) === null,
            'Cookie de session supprime'
        );

        // Disparition du formulaire de déconnexion.
        $response = sendRequest(
            $curl,
            $homeUrl,
            'GET'
        );

        checkTest(
            $response['status'] === 200 &&
            !hasForm($response, '?page=logout'),
            'Accueil : formulaire de deconnexion absent'
        );

        // Retour possible à la connexion.
        $response = sendRequest(
            $curl,
            $loginUrl,
            'GET'
        );

        checkTest(
            hasForm($response, '?page=login'),
            'Formulaire de connexion de nouveau accessible'
        );

        // Nouveau CSRF.
        $newCsrf = getCsrfToken(
            $response['body']
        );

        checkTest(
            $newCsrf !== $logoutCsrf,
            'Ancien CSRF remplace apres deconnexion'
        );

        // Réutilisation de l'ancien CSRF.
        $response = sendRequest(
            $curl,
            $logoutUrl,
            'POST',
            [
                'csrf_token' => $logoutCsrf
            ]
        );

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

        $response = sendRequest(
            $replayCurl,
            $loginUrl,
            'GET'
        );

        checkTest(
            hasForm($response, '?page=login'),
            'Ancien cookie ne permet plus de se connecter'
        );

        // Le compte doit être conservé après déconnexion.
        checkTest(
            getVerificationState(
                $db,
                $testUserId
            ) === $state &&
            getUserByEmail($db, $email) !== false,
            'Deconnexion : donnees du compte conservees'
        );

    } finally {

        curl_close($curl);

        if ($replayCurl instanceof CurlHandle) {
            curl_close($replayCurl);
        }

        if ($testUserId !== null && $testUserId > 0) {

            deleteTestUser(
                $db,
                $testUserId,
                $email
            );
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

    $curl = newTestSession();


    // ==========================================
    // TESTS INSCRIPTION ET CONNEXION
    // ==========================================

    echo PHP_EOL;
    echo '=== TESTS INSCRIPTION ET CONNEXION ==='
        . PHP_EOL;

    // Affichage du formulaire d'inscription.
    $register = sendRequest(
        $curl,
        $registerUrl,
        'GET'
    );

    checkTest(
        $register['status'] === 200,
        'GET inscription'
    );

    $registerToken = getCsrfToken(
        $register['body']
    );

    checkTest(
        strlen($registerToken) === 64,
        'Jeton CSRF inscription'
    );

    // Affichage du formulaire de connexion.
    $login = sendRequest(
        $curl,
        $loginUrl,
        'GET'
    );

    checkTest(
        $login['status'] === 200,
        'GET connexion'
    );

    $loginToken = getCsrfToken(
        $login['body']
    );

    checkTest(
        $registerToken === $loginToken,
        'Jeton conserve dans la meme session'
    );

    // Vérification des méthodes HTTP et du CSRF.
    foreach ([$registerUrl, $loginUrl] as $url) {

        $response = sendRequest(
            $curl,
            $url,
            'DELETE'
        );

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

        $response = sendRequest(
            $curl,
            $url,
            'POST'
        );

        checkTest(
            $response['status'] === 403,
            'CSRF absent : ' . parse_url(
                $url,
                PHP_URL_QUERY
            )
        );

        $response = sendRequest(
            $curl,
            $url,
            'POST',
            [
                'csrf_token' => 'incorrect'
            ]
        );

        checkTest(
            $response['status'] === 403,
            'CSRF incorrect : ' . parse_url(
                $url,
                PHP_URL_QUERY
            )
        );
    }

    // Inscription incomplète.
    $response = sendRequest(
        $curl,
        $registerUrl,
        'POST',
        [
            'csrf_token' => $registerToken
        ]
    );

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

    // Adresse invalide.
    $response = sendRequest(
        $curl,
        $registerUrl,
        'POST',
        $data
    );

    checkTest(
        containsMessage(
            $response,
            'Adresse e-mail invalide.'
        ),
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
        containsMessage(
            $response,
            'au moins 12 caractères'
        ),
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
    $response = sendRequest(
        $curl,
        $loginUrl,
        'POST',
        [
            'csrf_token' => $loginToken
        ]
    );

    checkTest(
        containsMessage(
            $response,
            'Tous les champs sont obligatoires.'
        ),
        'Connexion incomplete'
    );

    // Connexion avec un compte inexistant.
    $response = sendRequest(
        $curl,
        $loginUrl,
        'POST',
        [
            'csrf_token' => $loginToken,
            'email' => 'test-'
                . bin2hex(random_bytes(12))
                . '@example.com',
            'password' => 'TestPassword2026!'
        ]
    );

    checkTest(
        containsMessage(
            $response,
            'Identifiants incorrects.'
        ),
        'Compte inexistant refuse'
    );


    // ==========================================
    // EXECUTION DES TESTS DE CONFIRMATION
    // ==========================================

    testEmailVerification(
        $db,
        $curl,
        $baseUrl
    );


    // ==========================================
    // CONFIGURATION DES TESTS AVEC EMAIL REEL
    // ==========================================

    $testEmail = trim(
        (string) getenv('STARSNEAKERS_TEST_EMAIL')
    );

    if (
        $testEmail !== '' &&
        (
            strlen($testEmail) > 254 ||
            !filter_var(
                $testEmail,
                FILTER_VALIDATE_EMAIL
            ) ||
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


    // ==========================================
    // EXECUTION DES TESTS DE RENVOI
    // ==========================================

    testResendVerification(
        $db,
        $baseUrl,
        $testEmail
    );


    // ==========================================
    // EXECUTION DES TESTS DE DECONNEXION
    // ==========================================

    testLogout(
        $db,
        $baseUrl
    );


    // ==========================================
    // EXECUTION DES TESTS DES INSCRIPTIONS
    // EN ATTENTE
    // ==========================================

    testPendingRegistration(
        $db,
        $baseUrl,
        $testEmail
    );


    // ==========================================
    // RESULTAT GLOBAL
    // ==========================================

    echo PHP_EOL;

    echo 'Tous les tests HTTP executes ont reussi.'
        . PHP_EOL;

    if ($testEmail === '') {

        echo '[NON COUVERT] Renvoi reel, delais HTTP de renvoi '
            . 'et inscription/reinscription reelles : adresse de test requise.'
            . PHP_EOL;
    }

    echo '[NON COUVERT] Reception effective des mails Brevo, '
        . 'echec force de creation et concurrence HTTP.'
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
