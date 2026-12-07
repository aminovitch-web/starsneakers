
<?php

// Tests HTTP du contrôleur (exécution en CLI uniquement).
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

// Vérifie un résultat et arrête la suite au premier échec.
function checkTest(bool $condition, string $testName): void
{
    if (!$condition) {
        throw new RuntimeException('[FAIL] ' . $testName);
    }

    echo '[PASS] ' . $testName . PHP_EOL;
}

// Envoie une requête HTTP en conservant les cookies de session.
function sendRequest(CurlHandle $curl, string $url, string $method, array $data = []): array
{
    curl_reset($curl);

    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEFILE => '',
        CURLOPT_TIMEOUT => 15
    ]);

    if ($method === 'POST') {
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($data));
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

    $headerSize = curl_getinfo($curl, CURLINFO_HEADER_SIZE);

    return [
        'status' => curl_getinfo($curl, CURLINFO_HTTP_CODE),
        'headers' => substr($response, 0, $headerSize),
        'body' => substr($response, $headerSize)
    ];
}

// Récupère le champ CSRF dans le formulaire HTML.
function getCsrfToken(string $html): string
{
    $document = new DOMDocument();

    if (!@$document->loadHTML($html, LIBXML_NONET)) {
        throw new RuntimeException(
            'Impossible de lire le formulaire HTML.'
        );
    }

    $xpath = new DOMXPath($document);

    $token = $xpath->evaluate(
        'string(//input[@name="csrf_token"]/@value)'
    );

    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
        throw new RuntimeException(
            'Champ csrf_token absent ou invalide dans la vue.'
        );
    }

    return $token;
}

// Vérifie la présence d'un message dans la réponse HTML.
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

$exitCode = 0;
$curl = null;

try {

    // Vérification des fichiers nécessaires.
    $root = dirname(__DIR__);

    foreach ([
        'models/account/roleModel.php',
        'views/account/auth/register.php',
        'views/account/auth/login.php',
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

    echo '[INFO] Base commune de developpement autorisee.'
        . PHP_EOL;

    // Configuration des URL.
    $baseUrl = 'http://127.0.0.1:8000/';
    $registerUrl = $baseUrl . '?page=register';
    $loginUrl = $baseUrl . '?page=login';

    $curl = curl_init();

    // Activation de la conservation des cookies.
    curl_setopt($curl, CURLOPT_COOKIEFILE, '');

    // GET : affichage de la page d'inscription.
    $register = sendRequest($curl, $registerUrl, 'GET');

    checkTest(
        $register['status'] === 200,
        'GET inscription'
    );

    // Récupération du jeton CSRF.
    $registerToken = getCsrfToken($register['body']);

    checkTest(
        strlen($registerToken) === 64,
        'Jeton CSRF inscription'
    );

    // GET : affichage de la page de connexion.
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

    // Tests des méthodes HTTP et de la protection CSRF.
    foreach ([$registerUrl, $loginUrl] as $url) {

        $response = sendRequest($curl, $url, 'DELETE');

        checkTest(
            $response['status'] === 405 &&
            preg_match(
                '/^Allow:\s*GET,\s*POST\s*$/mi',
                $response['headers']
            ) === 1,
            'DELETE refuse : ' . parse_url($url, PHP_URL_QUERY)
        );

        $response = sendRequest($curl, $url, 'POST');

        checkTest(
            $response['status'] === 403,
            'CSRF absent : ' . parse_url($url, PHP_URL_QUERY)
        );

        $response = sendRequest($curl, $url, 'POST', [
            'csrf_token' => 'incorrect'
        ]);

        checkTest(
            $response['status'] === 403,
            'CSRF incorrect : ' . parse_url($url, PHP_URL_QUERY)
        );
    }

    // Test d'une inscription incomplète.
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

    // Préparation des données de test.
    $data = [
        'csrf_token' => $registerToken,
        'first_name' => 'Thomas',
        'last_name' => 'Test',
        'email' => 'email-invalide',
        'password' => 'TestPassword2026!',
        'confirm_password' => 'TestPassword2026!'
    ];

    // Test d'une adresse e-mail invalide.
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

    // Test d'un mot de passe trop court.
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

    // Test de deux mots de passe différents.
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

    // Test d'une connexion incomplète.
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

    // Test d'une connexion avec un compte inexistant.
    $response = sendRequest($curl, $loginUrl, 'POST', [
        'csrf_token' => $loginToken,
        'email' => 'test-'
            . bin2hex(random_bytes(12))
            . '@example.com',
        'password' => 'TestPassword2026!'
    ]);

    // DEBUG : affichage de la réponse en cas d'échec.
    if (!containsMessage($response, 'Identifiants incorrects.')) {

        echo PHP_EOL . '========== DEBUG ==========' . PHP_EOL;

        echo 'Statut HTTP :' . PHP_EOL;
        var_dump($response['status']);

        echo PHP_EOL . 'En-tetes HTTP :' . PHP_EOL;
        var_dump($response['headers']);

        echo PHP_EOL . 'Contenu HTML :' . PHP_EOL;
        var_dump($response['body']);

        echo '======== FIN DEBUG ========' . PHP_EOL;
    }

    // Vérification du refus de la connexion.
    checkTest(
        containsMessage($response, 'Identifiants incorrects.'),
        'Compte inexistant refuse'
    );

    echo 'Tous les tests HTTP de cette suite ont reussi.'
        . PHP_EOL;

    echo '[NON COUVERT] Inscription valide, confirmation, '
        . 'connexion reussie et envoi de mail.'
        . PHP_EOL;

} catch (Throwable $exception) {

    echo $exception->getMessage() . PHP_EOL;

    $exitCode = 1;

} finally {

    if ($curl !== null && $curl !== false) {
        curl_close($curl);
    }
}

exit($exitCode);
