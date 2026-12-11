<?php

function getReviewableOrder(PDO $db, int $userId, int $orderId): ?array
{
    $stmt = $db->prepare(
        'SELECT id, order_number, status
         FROM orders
         WHERE id = :orderId AND user_id = :userId
           AND status IN (\'pending\', \'paid\')'
    );
    $stmt->execute(['orderId' => $orderId, 'userId' => $userId]);

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function getReviewByOrderId(PDO $db, int $orderId): ?array
{
    $stmt = $db->prepare(
        'SELECT id, comment, rating, date, order_id
         FROM reviews WHERE order_id = :orderId'
    );
    $stmt->execute(['orderId' => $orderId]);

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function createOrderReview(PDO $db, int $orderId, string $comment, int $rating): void
{
    $stmt = $db->prepare(
        'INSERT INTO reviews (comment, rating, order_id)
         VALUES (:comment, :rating, :orderId)'
    );
    $stmt->execute(['comment' => $comment, 'rating' => $rating, 'orderId' => $orderId]);
}

function updateOrderReview(PDO $db, int $orderId, string $comment, int $rating): void
{
    $stmt = $db->prepare(
        'UPDATE reviews SET comment = :comment, rating = :rating
         WHERE order_id = :orderId AND rating IS NULL'
    );
    $stmt->execute(['comment' => $comment, 'rating' => $rating, 'orderId' => $orderId]);
}
