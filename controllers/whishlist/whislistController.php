<?php

require_once __DIR__ . '/../catalog/commerceControllerHelpers.php';
require_once __DIR__ . '/../../models/whishlist/wishlistModel.php';
require_once __DIR__ . '/../../models/catalog/sneakerModel.php';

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
                $notice = $added
                    ? 'Produit ajouté aux favoris.'
                    : 'Ce produit est déjà dans vos favoris ou n’est plus disponible.';
            } elseif ($action === 'remove') {
                removeWishlistProduct($db, $userId, $productId);
                $notice = 'Produit retiré des favoris.';
            } else {
                $error = 'Action non reconnue.';
            }
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json') {
        // INSERT IGNORE peut aussi indiquer un produit retiré du catalogue entre deux clics.
        if ($error === '' && $action === 'add' && !$added) {
            $ids = array_column(getWishlistProducts($db, $userId), 'id');
            if (!in_array($productId, array_map('intval', $ids), true)) {
                http_response_code(409);
                $error = 'Cette sneaker n’est plus disponible.';
            }
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => $error, 'favorite' => $error === '' && $action === 'add']);
        return;
    }

    $products = getWishlistProducts($db, $userId);
    $suggestions = $products === [] ? getFeaturedSneakers($db, $userId) : [];
    require __DIR__ . '/../../views/whishlist/wishlist.php';
}
