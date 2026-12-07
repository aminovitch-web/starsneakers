<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/account/authController.php';

$page = $_GET['page'] ?? 'home';

switch ($page) {
    case 'register':
        handleRegister($db, 'http://127.0.0.1:8000');
        break;

    case 'login':
        handleLogin($db);
        break;

    case 'home':
        echo '<h1>Star Sneakers</h1>';
        break;

    default:
        http_response_code(404);
        echo 'Page introuvable.';
        break;
}