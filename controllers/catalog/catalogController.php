<?php

require_once __DIR__ . '/../../models/catalog/sneakerModel.php';
require_once __DIR__ . '/../../models/catalog/playerModel.php';
require_once __DIR__ . '/../../models/catalog/teamModel.php';
require_once __DIR__ . '/../../models/catalog/wishlistModel.php';
require_once __DIR__ . '/../../models/catalog/cartModel.php';
require_once __DIR__ . '/../../models/catalog/orderModel.php';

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
        header('Location: ?page=login', true, 303);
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


function handleCatalog(PDO $db): void
{
    $teams = getAllTeams($db);
    $players = getAllPlayers($db);
    $sneakers = getAllSneakers($db);
    $csrfToken = getCatalogCsrfToken();
    require __DIR__ . '/../../views/catalog/AllCatalog.php';
}

function handleSneakers(PDO $db): void
{
    $sneakers = getAllSneakers($db);
    $csrfToken = getCatalogCsrfToken();
    require __DIR__ . '/../../views/catalog/sneakers.php';
}

function handleSneakerDetail(PDO $db, int $id): void
{
    $sneaker = getSneakerById($db, $id);
    $csrfToken = getCatalogCsrfToken();
    require __DIR__ . '/../../views/catalog/productdetail.php';
}
function handlePlayers(PDO $db): void
{
    $players = getAllPlayers($db);
    require __DIR__ . '/../../views/catalog/players.php';
}

function handleTeams(PDO $db): void
{
    $teams = getAllTeams($db);
    require __DIR__ . '/../../views/catalog/teams.php';
}

function handleTeamPlayers(PDO $db, int $teamId): void
{
    $team = getTeamById($db, $teamId);
    $players = $team === null ? [] : getPlayersByTeamId($db, $teamId);
    require __DIR__ . '/../../views/catalog/teamPlayers.php';
}
function handleAllSneakersbyPlayerId(PDO $db, int $playerId): void
{
    $player = getPlayerById($db, $playerId);
    $sneakers = getAllSneakersByPlayerId($db, $playerId);
    $csrfToken = getCatalogCsrfToken();
    require __DIR__ . '/../../views/catalog/playerModel.php';
}

function handleWishlist(PDO $db): void
{
    $userId = requireCatalogUser();
    $csrfToken = getCatalogCsrfToken();
    $notice = '';
    $error = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!validateCatalogCsrf()) {
            http_response_code(400);
            $error = 'Le formulaire a expiré. Rechargez la page et réessayez.';
        } else {
            $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
            $action = $_POST['action'] ?? '';

            if ($productId === false || $productId === null || $productId < 1) {
                $error = 'Produit invalide.';
            } elseif ($action === 'add') {
                $added = addWishlistProduct($db, $userId, $productId);
                $notice = $added ? 'Produit ajouté aux favoris.' : 'Ce produit est déjà dans vos favoris ou n’est plus disponible.';
            } elseif ($action === 'remove') {
                removeWishlistProduct($db, $userId, $productId);
                $notice = 'Produit retiré des favoris.';
            } else {
                $error = 'Action non reconnue.';
            }
        }
    }

    $products = getWishlistProducts($db, $userId);
    require __DIR__ . '/../../views/catalog/wishlist.php';
}

function handleCart(PDO $db): void
{
    $userId = requireCatalogUser();
    $csrfToken = getCatalogCsrfToken();
    $notice = '';
    $error = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!validateCatalogCsrf()) {
            http_response_code(400);
            $error = 'Le formulaire a expiré. Rechargez la page et réessayez.';
        } else {
            $action = $_POST['action'] ?? '';
            $lineId = filter_var($_POST['line_id'] ?? null, FILTER_VALIDATE_INT);
            $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);

            if ($action === 'add' && $productId !== false && $productId !== null && $productId > 0) {
                $result = addProductToCart($db, $userId, $productId);
                $notice = match ($result) {
                    'added' => 'Produit ajouté au panier.',
                    'max_quantity' => 'La quantité maximale disponible est déjà dans le panier.',
                    default => 'Ce produit est indisponible.',
                };
            } elseif ($action === 'update' && $lineId !== false && $lineId !== null && $lineId > 0) {
                $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
                $result = $quantity === false || $quantity === null
                    ? 'invalid'
                    : updateCartQuantity($db, $userId, $lineId, $quantity);
                $notice = match ($result) {
                    'updated' => 'Quantité mise à jour.',
                    'stock' => 'La quantité demandée dépasse le stock disponible.',
                    'missing' => 'Cette ligne de panier est introuvable.',
                    default => 'Quantité invalide.',
                };
            } elseif ($action === 'remove' && $lineId !== false && $lineId !== null && $lineId > 0) {
                removeCartProduct($db, $userId, $lineId);
                $notice = 'Produit retiré du panier.';
            } else {
                $error = 'Action ou produit invalide.';
            }
        }
    }

    $products = getCartProducts($db, $userId);
    require __DIR__ . '/../../views/catalog/cart.php';
}

function handleCommande(PDO $db): void
{
    $userId = requireCatalogUser();
    $csrfToken = getCatalogCsrfToken();
    $error = '';
    $createdOrder = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!validateCatalogCsrf()) {
            http_response_code(400);
            $error = 'Le formulaire a expiré. Rechargez la page et réessayez.';
        } else {
            $address = trim((string) ($_POST['shipping_address'] ?? ''));
            if ($address === '' || mb_strlen($address) > 255) {
                $error = 'Saisissez une adresse de livraison (255 caractères maximum).';
            } else {
                try {
                    $result = createOrderFromCart($db, $userId, $address);
                    if ($result['status'] === 'empty') {
                        $error = 'Votre panier est vide.';
                    } elseif ($result['status'] === 'stock') {
                        $error = 'Le stock de « ' . $result['product'] . ' » ne permet plus cette commande. Modifiez votre panier.';
                    } else {
                        header('Location: ?page=commande&id=' . (int) $result['id'], true, 303);
                        exit;
                    }
                } catch (Throwable $exception) {
                    error_log('Erreur pendant la création d’une commande.');
                    http_response_code(500);
                    $error = 'La commande n’a pas pu être enregistrée. Réessayez.';
                }
            }
        }
    }

    $orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $createdOrder = $orderId !== false && $orderId !== null && $orderId > 0
        ? getUserOrder($db, $userId, $orderId)
        : null;
    $orderProducts = $createdOrder === null ? [] : getOrderProducts($db, (int) $createdOrder['id']);
    $orders = getUserOrders($db, $userId);
    $products = $createdOrder === null ? getCartProducts($db, $userId) : [];

    require __DIR__ . '/../../views/catalog/commande.php';
}
