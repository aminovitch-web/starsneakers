<?php

require_once __DIR__ . '/../catalog/commerceControllerHelpers.php';
require_once __DIR__ . '/../../models/whishlist/wishlistModel.php';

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

    $products = getWishlistProducts($db, $userId);
    require __DIR__ . '/../../views/whishlist/wishlist.php';
}
