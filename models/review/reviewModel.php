<?php

function getReviewableOrder(PDO $db, int $userId, int $orderId): ?array
{
    $stmt = $db->prepare(
        'SELECT id, order_number, status
         FROM orders
         WHERE id = :orderId AND user_id = :userId
           AND status = \'paid\''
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

function getRecentCustomerReviews(PDO $db, int $limit = 6): array
{
    $limit = max(1, min(12, $limit));
    $stmt = $db->prepare(
        'SELECT r.comment, r.rating, r.date
         FROM reviews AS r
         INNER JOIN orders AS o ON o.id = r.order_id
         INNER JOIN users AS u ON u.id = o.user_id
         WHERE o.status = \'paid\'
           AND r.rating BETWEEN 1 AND 5
           AND TRIM(r.comment) <> \'\'
         ORDER BY r.date DESC, r.id DESC
         LIMIT :limit'
    );
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
