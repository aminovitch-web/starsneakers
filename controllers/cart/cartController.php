<?php

require_once __DIR__ . '/../catalog/commerceControllerHelpers.php';
require_once __DIR__ . '/../../models/cart/cartModel.php';
require_once __DIR__ . '/../../models/order/orderModel.php';
require_once __DIR__ . '/../../models/catalog/sneakerModel.php';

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
    $suggestions = $products === [] ? getFeaturedSneakers($db, $userId) : [];
    require __DIR__ . '/../../views/cart/cart.php';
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
                        $scriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/public/index.php'));
                        $scriptDirectory = strrpos($scriptPath, '/') === false ? '' : substr($scriptPath, 0, strrpos($scriptPath, '/'));
                        $projectBasePath = str_ends_with($scriptDirectory, '/public')
                            ? substr($scriptDirectory, 0, -7)
                            : $scriptDirectory;
                        $projectBasePath = rtrim($projectBasePath, '/');
                        if ($projectBasePath === '.' || $projectBasePath === '/') {
                            $projectBasePath = '';
                        }
                        header('Location: ' . $projectBasePath . '/commande/' . (int) $result['id'], true, 303);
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

    $orderId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    $createdOrder = $orderId !== false && $orderId !== null && $orderId > 0
        ? getUserOrder($db, $userId, $orderId)
        : null;
    $orderProducts = $createdOrder === null ? [] : getOrderProducts($db, (int) $createdOrder['id']);
    $orders = getUserOrders($db, $userId);
    $products = $createdOrder === null ? getCartProducts($db, $userId) : [];

    require __DIR__ . '/../../views/order/commande.php';
}
