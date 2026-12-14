
<?php

// Chargement des variables d'environnement : utilise d'abord le .env du projet,
// puis celui situé à la racine du dépôt (configuration locale XAMPP).
$envPath = __DIR__ . '/../.env';
if (!is_readable($envPath)) {
    $envPath = __DIR__ . '/../../.env';
}

$env = is_readable($envPath)
    ? parse_ini_file($envPath, false, INI_SCANNER_RAW)
    : false;

if ($env === false) {
    throw new RuntimeException('Impossible de lire le fichier .env.');
}

// Informations de connexion
$host = $env['DB_HOST'];
$port = $env['DB_PORT'];
$dbName = $env['DB_NAME'];
$username = trim($env['DB_USER']);
$password = $env['DB_PASSWORD'];

// Adresse de connexion à la base de données
$dsn = "mysql:host=$host;port=$port;dbname=$dbName;charset=utf8mb4";

// Options de configuration PDO
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false
];

// Sécurisation de la connexion distante
if ($host !== 'localhost' && $host !== '127.0.0.1') {
    $certificateCandidates = [
        $env['DB_SSL_CA'] ?? '',
        '/etc/ssl/cert.pem',
        '/private/etc/ssl/cert.pem',
        '/Applications/MAMP/Library/OpenSSL/certs/cacert.pem',
        '/Applications/MAMP/bin/phpMyAdmin/vendor/composer/ca-bundle/res/cacert.pem',
    ];

    $certificate = '';
    foreach ($certificateCandidates as $candidate) {
        if (is_string($candidate) && $candidate !== '' && is_readable($candidate)) {
            $certificate = $candidate;
            break;
        }
    }

    if ($certificate === '') {
        throw new RuntimeException('Certificat SSL introuvable.');
    }

    $options[PDO::MYSQL_ATTR_SSL_CA] = $certificate;
    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
}

// Connexion à la base de données
$db = new PDO($dsn, $username, $password, $options);
