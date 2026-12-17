<?php

function createOrderFromCart(PDO $db, int $userId, string $shippingAddress): array
{
    $db->beginTransaction();

    try {
        $stmt = $db->prepare(
            'SELECT c.id AS cart_line_id, c.product_id, c.quantity,
                    p.name, p.price, p.stock, p.is_active
             FROM carts AS c
             INNER JOIN products AS p ON p.id = c.product_id
             WHERE c.user_id = :userId AND c.order_id IS NULL
             ORDER BY c.id FOR UPDATE'
        );
        $stmt->execute(['userId' => $userId]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($items === []) {
            $db->rollBack();
            return ['status' => 'empty'];
        }

        $total = 0.0;
        foreach ($items as $item) {
            if ((int) $item['is_active'] !== 1 || (int) $item['quantity'] > (int) $item['stock']) {
                $db->rollBack();
                return ['status' => 'stock', 'product' => $item['name']];
            }
            $total += (float) $item['price'] * (int) $item['quantity'];
        }

        $orderNumber = 'SS-' . gmdate('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $orderStmt = $db->prepare(
            'INSERT INTO orders (user_id, order_number, total_amount, status, shipping_address)
             VALUES (:userId, :orderNumber, :total, \'pending\', :address)'
        );
        $orderStmt->execute([
            'userId' => $userId,
            'orderNumber' => $orderNumber,
            'total' => number_format($total, 2, '.', ''),
            'address' => $shippingAddress,
        ]);
        $orderId = (int) $db->lastInsertId();

        $stockStmt = $db->prepare(
            'UPDATE products SET stock = stock - :quantity
             WHERE id = :productId AND stock >= :requiredQuantity AND is_active = 1'
        );
        foreach ($items as $item) {
            $stockStmt->execute([
                'quantity' => $item['quantity'],
                'productId' => $item['product_id'],
                'requiredQuantity' => $item['quantity'],
            ]);
            if ($stockStmt->rowCount() !== 1) {
                throw new RuntimeException('Stock modifié pendant la validation de la commande.');
            }
        }

        $cartStmt = $db->prepare(
            'UPDATE carts SET order_id = :orderId
             WHERE user_id = :userId AND order_id IS NULL'
        );
        $cartStmt->execute(['orderId' => $orderId, 'userId' => $userId]);

        $db->commit();
        return ['status' => 'created', 'id' => $orderId, 'number' => $orderNumber];
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $exception;
    }
}

function getUserOrders(PDO $db, int $userId): array
{
    $stmt = $db->prepare(
        'SELECT o.id, o.order_number, o.order_date, o.total_amount,
                o.status, o.shipping_address, r.id AS review_id
         FROM orders AS o
         LEFT JOIN reviews AS r ON r.order_id = o.id
         WHERE o.user_id = :userId
         ORDER BY o.order_date DESC, o.id DESC'
    );
    $stmt->execute(['userId' => $userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getUserOrder(PDO $db, int $userId, int $orderId): ?array
{
    $stmt = $db->prepare(
        'SELECT o.id, o.order_number, o.order_date, o.total_amount,
                o.status, o.shipping_address, r.id AS review_id
         FROM orders AS o
         LEFT JOIN reviews AS r ON r.order_id = o.id
         WHERE o.id = :orderId AND o.user_id = :userId'
    );
    $stmt->execute(['orderId' => $orderId, 'userId' => $userId]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function getOrderProducts(PDO $db, int $orderId): array
{
    $stmt = $db->prepare(
        'SELECT p.name, p.image, p.price, c.quantity,
                (p.price * c.quantity) AS line_total
         FROM carts AS c
         INNER JOIN products AS p ON p.id = c.product_id
         WHERE c.order_id = :orderId ORDER BY c.id'
    );
    $stmt->execute(['orderId' => $orderId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getPendingOrdersForValidation(PDO $db): array
{
    $stmt = $db->query(
        'SELECT o.id, o.order_number, o.order_date, o.total_amount,
                o.shipping_address, u.first_name AS customer_first_name,
                u.last_name AS customer_last_name, u.email AS customer_email,
                c.quantity, p.name AS product_name, p.price AS product_price
         FROM orders AS o
         LEFT JOIN users AS u ON u.id = o.user_id
         LEFT JOIN carts AS c ON c.order_id = o.id
         LEFT JOIN products AS p ON p.id = c.product_id
         WHERE o.status = \'pending\'
         ORDER BY o.order_date ASC, o.id ASC, c.id ASC'
    );

    $orders = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $orderId = (int) $row['id'];
        if (!isset($orders[$orderId])) {
            $customerName = trim(($row['customer_first_name'] ?? '') . ' ' . ($row['customer_last_name'] ?? ''));
            $orders[$orderId] = [
                'id' => $orderId,
                'order_number' => $row['order_number'],
                'order_date' => $row['order_date'],
                'total_amount' => $row['total_amount'],
                'shipping_address' => $row['shipping_address'],
                'customer_name' => $customerName !== '' ? $customerName : 'Client non identifié',
                'customer_email' => $row['customer_email'] ?? '',
                'items' => [],
            ];
        }

        if ($row['product_name'] !== null) {
            $quantity = (int) $row['quantity'];
            $unitPrice = (float) $row['product_price'];
            $orders[$orderId]['items'][] = [
                'name' => $row['product_name'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => $unitPrice * $quantity,
            ];
        }
    }

    return array_values($orders);
}

function validatePendingOrder(PDO $db, int $orderId): bool
{
    $stmt = $db->prepare(
        'UPDATE orders SET status = \'paid\'
         WHERE id = :orderId AND status = \'pending\''
    );
    $stmt->execute(['orderId' => $orderId]);

    return $stmt->rowCount() === 1;
}
