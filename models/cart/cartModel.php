<?php

function getCartProducts(PDO $db, int $userId): array
{
    $sql = 'SELECT c.id AS cart_line_id, c.quantity,
                   p.id AS product_id, p.name, p.image, p.price, p.stock,
                   p.description, (p.price * c.quantity) AS line_total
            FROM carts AS c
            INNER JOIN products AS p ON p.id = c.product_id
            WHERE c.user_id = :userId AND c.order_id IS NULL
            ORDER BY c.added_at DESC';

    $stmt = $db->prepare($sql);
    $stmt->execute(['userId' => $userId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function addProductToCart(PDO $db, int $userId, int $productId): string
{
    $db->beginTransaction();

    try {
        $productStmt = $db->prepare(
            'SELECT stock FROM products WHERE id = :productId AND is_active = 1 FOR UPDATE'
        );
        $productStmt->execute(['productId' => $productId]);
        $product = $productStmt->fetch(PDO::FETCH_ASSOC);

        if ($product === false || (int) $product['stock'] < 1) {
            $db->rollBack();
            return 'unavailable';
        }

        $lineStmt = $db->prepare(
            'SELECT id, quantity FROM carts
             WHERE user_id = :userId AND product_id = :productId AND order_id IS NULL
             ORDER BY id LIMIT 1 FOR UPDATE'
        );
        $lineStmt->execute(['userId' => $userId, 'productId' => $productId]);
        $line = $lineStmt->fetch(PDO::FETCH_ASSOC);

        if ($line === false) {
            $insertStmt = $db->prepare(
                'INSERT INTO carts (user_id, product_id, quantity, order_id)
                 VALUES (:userId, :productId, 1, NULL)'
            );
            $insertStmt->execute(['userId' => $userId, 'productId' => $productId]);
        } elseif ((int) $line['quantity'] < (int) $product['stock']) {
            $updateStmt = $db->prepare('UPDATE carts SET quantity = quantity + 1 WHERE id = :id');
            $updateStmt->execute(['id' => $line['id']]);
        } else {
            $db->rollBack();
            return 'max_quantity';
        }

        $db->commit();
        return 'added';
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        throw $exception;
    }
}

function updateCartQuantity(PDO $db, int $userId, int $lineId, int $quantity): string
{
    if ($quantity < 1) {
        return 'invalid';
    }

    $stmt = $db->prepare(
        'SELECT p.stock FROM carts AS c
         INNER JOIN products AS p ON p.id = c.product_id
         WHERE c.id = :lineId AND c.user_id = :userId AND c.order_id IS NULL'
    );
    $stmt->execute(['lineId' => $lineId, 'userId' => $userId]);
    $line = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($line === false) {
        return 'missing';
    }
    if ($quantity > (int) $line['stock']) {
        return 'stock';
    }

    $updateStmt = $db->prepare(
        'UPDATE carts SET quantity = :quantity
         WHERE id = :lineId AND user_id = :userId AND order_id IS NULL'
    );
    $updateStmt->execute([
        'quantity' => $quantity,
        'lineId' => $lineId,
        'userId' => $userId,
    ]);

    return 'updated';
}

function removeCartProduct(PDO $db, int $userId, int $lineId): void
{
    $stmt = $db->prepare(
        'DELETE FROM carts WHERE id = :lineId AND user_id = :userId AND order_id IS NULL'
    );
    $stmt->execute(['lineId' => $lineId, 'userId' => $userId]);
}
