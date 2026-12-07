
<?php

// Chargement des variables d'environnement
$env = parse_ini_file(__DIR__ . '/../.env', false, INI_SCANNER_RAW);

if ($env === false) {
    throw new RuntimeException('Impossible de lire le fichier .env.');
}

// Informations de connexion
$host = $env['DB_HOST'];
$port = $env['DB_PORT'];
$dbName = $env['DB_NAME'];
$username = $env['DB_USER'];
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
    $certificate = $env['DB_SSL_CA'] ?? '';

    if (!is_readable($certificate)) {
        throw new RuntimeException('Certificat SSL introuvable.');
    }

    $options[PDO::MYSQL_ATTR_SSL_CA] = $certificate;
    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
}

// Connexion à la base de données
$db = new PDO($dsn, $username, $password, $options);
