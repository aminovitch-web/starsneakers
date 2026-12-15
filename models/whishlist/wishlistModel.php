<?php

function getWishlistProducts(PDO $db, int $userId): array
{
    $sql = 'SELECT p.id, p.name, p.image, p.price, p.description, w.added_at,
                   pl.first_name, pl.last_name, t.name AS team_name
            FROM wishlists AS w
            INNER JOIN products AS p ON p.id = w.product_id
            LEFT JOIN players AS pl ON pl.id = p.player_id
            LEFT JOIN teams AS t ON t.id = pl.team_id
            WHERE w.user_id = :userId AND p.is_active = 1
            ORDER BY w.added_at DESC';

    $stmt = $db->prepare($sql);
    $stmt->execute(['userId' => $userId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function addWishlistProduct(PDO $db, int $userId, int $productId): bool
{
    $sql = 'INSERT IGNORE INTO wishlists (user_id, product_id)
            SELECT :userId, id
            FROM products
            WHERE id = :productId AND is_active = 1';

    $stmt = $db->prepare($sql);
    $stmt->execute(['userId' => $userId, 'productId' => $productId]);

    return $stmt->rowCount() > 0;
}

function removeWishlistProduct(PDO $db, int $userId, int $productId): void
{
    $stmt = $db->prepare(
        'DELETE FROM wishlists WHERE user_id = :userId AND product_id = :productId'
    );
    $stmt->execute(['userId' => $userId, 'productId' => $productId]);
}
