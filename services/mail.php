<?php

function sendEmail(string $email, string $subject, string $message): bool
{
    // Chargement de la configuration Brevo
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

    // Préparation des données de l'e-mail
    $data = [
        'sender' => [
            'name' => $env['MAIL_FROM_NAME'],
            'email' => $env['MAIL_FROM_EMAIL'],
        ],
        'to' => [
            ['email' => $email],
        ],
        'subject' => $subject,
        'htmlContent' => $message,
    ];

    $payload = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

    // Initialisation de la requête HTTP
    $curl = curl_init('https://api.brevo.com/v3/smtp/email');

    // Configuration de la requête
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => [
            'accept: application/json',
            'content-type: application/json',
            'api-key: ' . $env['MAIL_API_KEY'],
        ],
        CURLOPT_POSTFIELDS => $payload,
    ]);

    // Exécution de la requête
    $response = curl_exec($curl);
    $statusCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    //var_dump($response);
    //var_dump($statusCode);
    //var_dump(curl_error($curl));

    // Fermeture de la connexion
    curl_close($curl);

    // Vérification du résultat
    return $response !== false && $statusCode === 201;
}
