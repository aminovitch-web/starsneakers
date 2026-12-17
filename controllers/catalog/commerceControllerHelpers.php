<?php

function getCatalogCsrfToken(): string
{
    if (!isset($_SESSION['csrfToken']) || !is_string($_SESSION['csrfToken'])) {
        $_SESSION['csrfToken'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrfToken'];
}

function requireCatalogUser(): int
{
    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) || $userId < 1) {
        header('Location: ' . getApplicationBasePath() . '/connexion', true, 303);
        exit;
    }

    return $userId;
}

function validateCatalogCsrf(): bool
{
    $token = $_SESSION['csrfToken'] ?? '';
    $submittedToken = $_POST['csrf_token'] ?? '';

    return is_string($token) && $token !== ''
        && is_string($submittedToken) && hash_equals($token, $submittedToken);
}
