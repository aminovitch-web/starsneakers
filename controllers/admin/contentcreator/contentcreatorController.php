<?php

require_once __DIR__ . '/../../../models/admin/contentcreator/contentcreatorModel.php';
require_once __DIR__ . '/../../../models/admin/expertise/expertiseModel.php';
require_once __DIR__ . '/../../../models/catalog/teamModel.php';

function contentCreatorFail(int $status, string $message): never
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=UTF-8');
    exit($message);
}

function storeContentCreatorImage(string $field, string $directory): array
{
    $file = $_FILES[$field] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Sélectionne les trois images demandées.');
    }

    if (!isset($file['tmp_name'], $file['size']) ||
        (int) $file['size'] < 1 || (int) $file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Chaque image doit peser moins de 5 Mo.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($extensions[$mimeType])) {
        throw new RuntimeException('Formats acceptés : JPG, PNG ou WEBP.');
    }

    $relativeDirectory = 'images/' . $directory;
    $absoluteDirectory = dirname(__DIR__, 3) . '/public/' . $relativeDirectory;
    if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0755, true) && !is_dir($absoluteDirectory)) {
        throw new RuntimeException('Le dossier de stockage des images est indisponible.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
    $absolutePath = $absoluteDirectory . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $absolutePath)) {
        throw new RuntimeException('Une image n’a pas pu être enregistrée.');
    }

    return [
        'path' => $relativeDirectory . '/' . $filename,
        'absolute_path' => $absolutePath,
    ];
}

function handleContentCreator(PDO $db): void
{
    header('Cache-Control: no-store');
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if (!in_array($method, ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        contentCreatorFail(405, 'Méthode non autorisée.');
    }

    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) || $userId < 1) {
        header('Location: ?page=login', true, 303);
        exit;
    }

    try {
        $actor = getExpertiseAccountById($db, $userId);
    } catch (Throwable $exception) {
        error_log('Erreur pendant la vérification du compte content creator.');
        contentCreatorFail(500, 'Service momentanément indisponible.');
    }

    if ($actor === false ||
        (int) $actor['role_id'] !== ($_SESSION['role_id'] ?? null) ||
        $actor['role_name'] !== 'content_creator') {
        contentCreatorFail(403, 'Accès interdit.');
    }

    if (!isset($_SESSION['csrfToken']) || !is_string($_SESSION['csrfToken'])) {
        $_SESSION['csrfToken'] = bin2hex(random_bytes(32));
    }
    $csrfToken = $_SESSION['csrfToken'];
    $teams = getAllTeams($db);
    $errorMessage = '';
    $successMessage = '';
    $storedImages = [];
    $formData = [
        'first_name' => '', 'last_name' => '', 'team_id' => '',
        'name' => '', 'brand' => '', 'size' => '', 'color' => '',
        'condition' => 'excellent', 'price' => '', 'stock' => '0', 'description' => '',
    ];

    if ($method === 'POST') {
        $csrfSubmitted = $_POST['csrf_token'] ?? '';
        if (!is_string($csrfSubmitted) || !hash_equals($csrfToken, $csrfSubmitted)) {
            contentCreatorFail(403, 'Requête invalide. Recharge la page et réessaie.');
        }

        foreach ($formData as $key => $default) {
            $value = $_POST[$key] ?? $default;
            $formData[$key] = is_string($value) ? trim($value) : $default;
        }

        $teamId = filter_var($formData['team_id'], FILTER_VALIDATE_INT);
        $stock = filter_var($formData['stock'], FILTER_VALIDATE_INT);
        $validConditions = ['excellent', 'good', 'used'];

        if ($formData['first_name'] === '' || strlen($formData['first_name']) > 100 ||
            $formData['last_name'] === '' || strlen($formData['last_name']) > 100) {
            $errorMessage = 'Renseigne le prénom et le nom du joueur (100 caractères maximum chacun).';
        } elseif ($teamId === false || $teamId < 1 || getTeamById($db, $teamId) === null) {
            $errorMessage = 'Sélectionne une équipe valide.';
        } elseif ($formData['name'] === '' || strlen($formData['name']) > 150) {
            $errorMessage = 'Le nom du produit est obligatoire (150 caractères maximum).';
        } elseif ($formData['brand'] === '' || strlen($formData['brand']) > 100 ||
            $formData['size'] === '' || strlen($formData['size']) > 20 ||
            $formData['color'] === '' || strlen($formData['color']) > 80) {
            $errorMessage = 'Renseigne la marque, la pointure et la couleur dans les limites indiquées.';
        } elseif (!in_array($formData['condition'], $validConditions, true)) {
            $errorMessage = 'Sélectionne un état valide.';
        } elseif (!preg_match('/\A[0-9]{1,8}(?:\.[0-9]{1,2})?\z/', $formData['price']) || (float) $formData['price'] <= 0) {
            $errorMessage = 'Saisis un prix valide, supérieur à zéro (deux décimales maximum).';
        } elseif ($stock === false || $stock < 0 || (string) $stock !== $formData['stock']) {
            $errorMessage = 'Le stock doit être un nombre entier positif ou nul.';
        } elseif (strlen($formData['description']) > 60000) {
            $errorMessage = 'La description est trop longue.';
        } else {
            try {
                $playerImage = storeContentCreatorImage('player_image', 'players');
                $storedImages[] = $playerImage['absolute_path'];
                $playerAdImage = storeContentCreatorImage('player_image_pub', 'pubplayer');
                $storedImages[] = $playerAdImage['absolute_path'];
                $productImage = storeContentCreatorImage('product_image', 'sneakers');
                $storedImages[] = $productImage['absolute_path'];

                $playerId = createPlayerWithProduct(
                    $db,
                    [
                        'first_name' => $formData['first_name'],
                        'last_name' => $formData['last_name'],
                        'team_id' => $teamId,
                        'image' => $playerImage['path'],
                        'image_pub' => $playerAdImage['path'],
                    ],
                    [
                        'name' => $formData['name'],
                        'brand' => $formData['brand'],
                        'size' => $formData['size'],
                        'color' => $formData['color'],
                        'condition' => $formData['condition'],
                        'price' => $formData['price'],
                        'stock' => $stock,
                        'description' => $formData['description'],
                        'image' => $productImage['path'],
                    ]
                );

                $successMessage = 'Le joueur et son produit ont été ajoutés (joueur n°' . $playerId . ').';
                foreach ($formData as $key => $default) {
                    $formData[$key] = $key === 'condition' ? 'excellent' : ($key === 'stock' ? '0' : '');
                }
            } catch (Throwable $exception) {
                foreach ($storedImages as $imagePath) {
                    if (is_file($imagePath)) {
                        unlink($imagePath);
                    }
                }
                error_log('Erreur pendant la création du joueur et du produit.');
                $errorMessage = $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'Le joueur ou le produit n’a pas pu être enregistré.';
            }
        }
    }

    require __DIR__ . '/../../../views/contentcreator/contentcreator.php';
}
