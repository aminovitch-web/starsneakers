<?php

require_once __DIR__ . '/../../../models/admin/contentcreator/contentcreatorModel.php';
require_once __DIR__ . '/../../../models/admin/expertise/expertiseModel.php';
require_once __DIR__ . '/../../../models/catalog/teamModel.php';
require_once __DIR__ . '/../../../models/order/orderModel.php';

function contentCreatorFail(int $status, string $message): never
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=UTF-8');
    exit($message);
}

function requireContentCreatorRole(PDO $db): void
{
    header('Cache-Control: no-store');
    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) || $userId < 1) {
        header('Location: ' . getApplicationBasePath() . '/connexion', true, 303);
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
}

function getContentCreatorCsrfToken(): string
{
    if (!isset($_SESSION['csrfToken']) || !is_string($_SESSION['csrfToken'])) {
        $_SESSION['csrfToken'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrfToken'];
}

function validateContentCreatorCsrf(string $csrfToken): bool
{
    $submittedToken = $_POST['csrf_token'] ?? '';
    return is_string($submittedToken) && hash_equals($csrfToken, $submittedToken);
}

function storeContentCreatorImage(string $field, string $directory, bool $required = true): ?array
{
    $file = $_FILES[$field] ?? null;
    if ((!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) && !$required) {
        return null;
    }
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
    requireContentCreatorRole($db);
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if (!in_array($method, ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        contentCreatorFail(405, 'Méthode non autorisée.');
    }

    $csrfToken = getContentCreatorCsrfToken();
    $teams = getAllTeams($db);
    $players = getContentCreatorPlayers($db);
    $errorMessage = '';
    $successMessage = '';
    $storedImages = [];
    $formData = [
        'player_id' => '', 'first_name' => '', 'last_name' => '', 'team_id' => '',
        'name' => '', 'brand' => '', 'size' => '', 'color' => '',
        'condition' => 'excellent', 'price' => '', 'stock' => '0', 'description' => '',
    ];

    if ($method === 'POST') {
        if (!validateContentCreatorCsrf($csrfToken)) {
            contentCreatorFail(403, 'Requête invalide. Recharge la page et réessaie.');
        }

        foreach ($formData as $key => $default) {
            $value = $_POST[$key] ?? $default;
            $formData[$key] = is_string($value) ? trim($value) : $default;
        }

        $teamId = filter_var($formData['team_id'], FILTER_VALIDATE_INT);
        $playerId = filter_var($formData['player_id'], FILTER_VALIDATE_INT);
        $addingToExistingPlayer = $formData['player_id'] !== '';
        $stock = filter_var($formData['stock'], FILTER_VALIDATE_INT);
        $validConditions = ['excellent', 'good', 'used'];

        if ($addingToExistingPlayer && ($playerId === false || $playerId < 1 || getContentCreatorPlayer($db, $playerId) === null)) {
            $errorMessage = 'Sélectionne un joueur valide.';
        } elseif (!$addingToExistingPlayer && ($formData['first_name'] === '' || strlen($formData['first_name']) > 100 ||
            $formData['last_name'] === '' || strlen($formData['last_name']) > 100)) {
            $errorMessage = 'Renseigne le prénom et le nom du joueur (100 caractères maximum chacun).';
        } elseif (!$addingToExistingPlayer && ($teamId === false || $teamId < 1 || getTeamById($db, $teamId) === null)) {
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
                $productImage = storeContentCreatorImage('product_image', 'sneakers');
                $storedImages[] = $productImage['absolute_path'];

                $productData = [
                    'name' => $formData['name'],
                    'brand' => $formData['brand'],
                    'size' => $formData['size'],
                    'color' => $formData['color'],
                    'condition' => $formData['condition'],
                    'price' => $formData['price'],
                    'stock' => $stock,
                    'description' => $formData['description'],
                    'image' => $productImage['path'],
                ];

                if ($addingToExistingPlayer) {
                    createProductForPlayer($db, (int) $playerId, $productData);
                    $successMessage = 'La nouvelle sneaker a été ajoutée au joueur sélectionné.';
                } else {
                    $playerImage = storeContentCreatorImage('player_image', 'players');
                    $storedImages[] = $playerImage['absolute_path'];
                    $playerAdImage = storeContentCreatorImage('player_image_pub', 'pubplayer');
                    $storedImages[] = $playerAdImage['absolute_path'];
                    $playerId = createPlayerWithProduct(
                        $db,
                        [
                            'first_name' => $formData['first_name'],
                            'last_name' => $formData['last_name'],
                            'team_id' => $teamId,
                            'image' => $playerImage['path'],
                            'image_pub' => $playerAdImage['path'],
                        ],
                        $productData
                    );
                    $successMessage = 'Le joueur et son produit ont été ajoutés (joueur n°' . $playerId . ').';
                }
                foreach ($formData as $key => $default) {
                    $formData[$key] = $key === 'condition' ? 'excellent' : ($key === 'stock' ? '0' : '');
                }
            } catch (Throwable $exception) {
                foreach ($storedImages as $imagePath) {
                    if (is_file($imagePath)) {
                        unlink($imagePath);
                    }
                }
                error_log('Erreur pendant l’ajout du joueur ou de la sneaker.');
                $errorMessage = $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'Le joueur ou le produit n’a pas pu être enregistré.';
            }
        }
    }

    require __DIR__ . '/../../../views/contentcreator/contentcreator.php';
}

function handleContentCreatorEdit(PDO $db): void
{
    requireContentCreatorRole($db);
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if (!in_array($method, ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        contentCreatorFail(405, 'Méthode non autorisée.');
    }

    $csrfToken = getContentCreatorCsrfToken();
    $teams = getAllTeams($db);
    $products = getContentCreatorProducts($db);
    $errorMessage = '';
    $successMessage = '';
    $storedImages = [];
    $formData = [
        'first_name' => '', 'last_name' => '', 'team_id' => '',
        'name' => '', 'brand' => '', 'size' => '', 'color' => '',
        'condition' => 'excellent', 'price' => '', 'stock' => '0', 'description' => '',
    ];

    $productIdValue = $method === 'POST'
        ? ($_POST['product_id'] ?? '')
        : ($_GET['id'] ?? '');
    $productId = filter_var($productIdValue, FILTER_VALIDATE_INT);
    $selectedProductId = $productId !== false && $productId !== null && $productId > 0
        ? $productId
        : null;
    $selectedProduct = $selectedProductId === null
        ? null
        : getContentCreatorProduct($db, $selectedProductId);

    if ($selectedProductId !== null && $selectedProduct === null) {
        $errorMessage = 'Le produit sélectionné est introuvable.';
    } elseif ($selectedProduct !== null) {
        foreach (array_keys($formData) as $key) {
            $formData[$key] = (string) ($selectedProduct[$key] ?? $formData[$key]);
        }
    }

    if ($method === 'POST') {
        if (!validateContentCreatorCsrf($csrfToken)) {
            contentCreatorFail(403, 'Requête invalide. Recharge la page et réessaie.');
        }

        $action = $_POST['action'] ?? 'update';
        if (in_array($action, ['delete_product', 'delete_player'], true)) {
            if ($selectedProduct === null) {
                $errorMessage = 'Choisis d’abord le produit ou le joueur à supprimer.';
            } else {
                try {
                    $deleteResult = $action === 'delete_product'
                        ? deleteContentCreatorProduct($db, (int) $selectedProductId)
                        : deleteContentCreatorPlayer($db, (int) $selectedProduct['player_id']);

                    if ($deleteResult === 'deleted') {
                        $successMessage = $action === 'delete_product'
                            ? 'Le produit a été supprimé.'
                            : 'Le joueur et ses produits associés ont été supprimés.';
                        $selectedProductId = null;
                        $selectedProduct = null;
                        $products = getContentCreatorProducts($db);
                    } elseif (in_array($deleteResult, ['ordered', 'ordered_products'], true)) {
                        $errorMessage = 'Suppression impossible : ce produit figure dans une commande. Son historique doit être conservé.';
                    } else {
                        $errorMessage = 'Le produit ou le joueur est introuvable.';
                    }
                } catch (Throwable $exception) {
                    error_log('Erreur pendant la suppression d’un produit ou d’un joueur.');
                    $errorMessage = 'La suppression n’a pas pu être effectuée.';
                }
            }
        } else {
            foreach ($formData as $key => $default) {
                $value = $_POST[$key] ?? $default;
                $formData[$key] = is_string($value) ? trim($value) : $default;
            }

            $teamId = filter_var($formData['team_id'], FILTER_VALIDATE_INT);
            $stock = filter_var($formData['stock'], FILTER_VALIDATE_INT);
            $validConditions = ['excellent', 'good', 'used'];

            if ($selectedProduct === null) {
                $errorMessage = 'Choisis d’abord un produit à modifier.';
            } elseif ($formData['first_name'] === '' || strlen($formData['first_name']) > 100 ||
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
                    $newImages = [];
                    foreach ([
                        'player_image' => ['player_image', 'players'],
                        'player_image_pub' => ['player_image_pub', 'pubplayer'],
                        'product_image' => ['product_image', 'sneakers'],
                    ] as $field => [$uploadField, $directory]) {
                        $storedImage = storeContentCreatorImage($uploadField, $directory, false);
                        if ($storedImage !== null) {
                            $storedImages[] = $storedImage['absolute_path'];
                            $newImages[$field] = $storedImage['path'];
                        }
                    }
                    updateContentCreatorProduct(
                        $db,
                        (int) $selectedProductId,
                        [
                            'first_name' => $formData['first_name'],
                            'last_name' => $formData['last_name'],
                            'team_id' => $teamId,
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
                            ...$newImages,
                        ]
                    );
                    $storedImages = [];
                    $successMessage = 'Le joueur et le produit ont été modifiés.';
                    $selectedProduct = getContentCreatorProduct($db, (int) $selectedProductId);
                    $products = getContentCreatorProducts($db);
                } catch (Throwable $exception) {
                    foreach ($storedImages as $imagePath) {
                        if (is_file($imagePath)) {
                            unlink($imagePath);
                        }
                    }
                    error_log('Erreur pendant la modification du joueur et du produit.');
                    $errorMessage = 'Les modifications n’ont pas pu être enregistrées.';
                }
            }
        }
    }

    require __DIR__ . '/../../../views/contentcreator/modifcontentcreator.php';
}

function handleCreatorOrders(PDO $db): void
{
    requireContentCreatorRole($db);
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if (!in_array($method, ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        contentCreatorFail(405, 'Méthode non autorisée.');
    }

    $csrfToken = getContentCreatorCsrfToken();
    $errorMessage = '';
    $successMessage = ($_GET['validated'] ?? '') === '1' ? 'La commande a été validée.' : '';

    if ($method === 'POST') {
        if (!validateContentCreatorCsrf($csrfToken)) {
            contentCreatorFail(403, 'Requête invalide. Recharge la page et réessaie.');
        }

        $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
        if (($_POST['action'] ?? '') !== 'validate' || $orderId === false || $orderId === null || $orderId < 1) {
            $errorMessage = 'Sélectionne une commande en attente.';
        } else {
            try {
                if (validatePendingOrder($db, $orderId)) {
                    header('Location: ?page=creatorOrders&validated=1', true, 303);
                    exit;
                }
                $errorMessage = 'Cette commande est introuvable ou a déjà été traitée.';
            } catch (Throwable $exception) {
                error_log('Erreur pendant la validation d’une commande.');
                http_response_code(500);
                $errorMessage = 'La commande n’a pas pu être validée. Réessaie.';
            }
        }
    }

    $orders = getPendingOrdersForValidation($db);
    require __DIR__ . '/../../../views/contentcreator/orders.php';
}
