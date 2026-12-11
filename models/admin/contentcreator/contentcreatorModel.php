<?php

function createPlayerWithProduct(PDO $db, array $player, array $product): int
{
    $db->beginTransaction();

    try {
        $playerStmt = $db->prepare(
            'INSERT INTO players (first_name, last_name, image, image_pub, team_id)
             VALUES (:firstName, :lastName, :image, :imagePub, :teamId)'
        );
        $playerStmt->execute([
            'firstName' => $player['first_name'],
            'lastName' => $player['last_name'],
            'image' => $player['image'],
            'imagePub' => $player['image_pub'],
            'teamId' => $player['team_id'],
        ]);
        $playerId = (int) $db->lastInsertId();

        $productStmt = $db->prepare(
            'INSERT INTO products (
                name, size, color, brand, `condition`, price, image,
                stock, description, player_id
             ) VALUES (
                :name, :size, :color, :brand, :productCondition, :price, :image,
                :stock, :description, :playerId
             )'
        );
        $productStmt->execute([
            'name' => $product['name'],
            'size' => $product['size'],
            'color' => $product['color'],
            'brand' => $product['brand'],
            'productCondition' => $product['condition'],
            'price' => $product['price'],
            'image' => $product['image'],
            'stock' => $product['stock'],
            'description' => $product['description'],
            'playerId' => $playerId,
        ]);

        $db->commit();
        return $playerId;
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        throw $exception;
    }
}
