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

function getContentCreatorPlayers(PDO $db): array
{
    $stmt = $db->prepare(
        'SELECT p.id, p.first_name, p.last_name, t.name AS team_name
         FROM players AS p
         LEFT JOIN teams AS t ON t.id = p.team_id
         ORDER BY p.last_name, p.first_name'
    );
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getContentCreatorPlayer(PDO $db, int $playerId): ?array
{
    $stmt = $db->prepare('SELECT id FROM players WHERE id = :playerId');
    $stmt->execute(['playerId' => $playerId]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function createProductForPlayer(PDO $db, int $playerId, array $product): void
{
    $stmt = $db->prepare(
        'INSERT INTO products (
            name, size, color, brand, `condition`, price, image,
            stock, description, player_id
         ) VALUES (
            :name, :size, :color, :brand, :productCondition, :price, :image,
            :stock, :description, :playerId
         )'
    );
    $stmt->execute([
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
}

function getContentCreatorProducts(PDO $db): array
{
    $stmt = $db->prepare(
        'SELECT p.id, p.name, p.price, pl.first_name, pl.last_name
         FROM products AS p
         INNER JOIN players AS pl ON pl.id = p.player_id
         ORDER BY p.name, p.id'
    );
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getContentCreatorProduct(PDO $db, int $productId): ?array
{
    $stmt = $db->prepare(
        'SELECT p.id AS product_id, p.name, p.brand, p.size, p.color,
                p.`condition`, p.price, p.stock, p.description, p.image AS product_image,
                pl.id AS player_id, pl.first_name, pl.last_name, pl.team_id,
                pl.image AS player_image, pl.image_pub AS player_image_pub
         FROM products AS p
         INNER JOIN players AS pl ON pl.id = p.player_id
         WHERE p.id = :productId'
    );
    $stmt->execute(['productId' => $productId]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function updateContentCreatorProduct(PDO $db, int $productId, array $player, array $product): void
{
    $db->beginTransaction();

    try {
        $lookup = $db->prepare(
            'SELECT player_id FROM products WHERE id = :productId FOR UPDATE'
        );
        $lookup->execute(['productId' => $productId]);
        $playerId = $lookup->fetchColumn();
        if ($playerId === false) {
            throw new RuntimeException('Le produit demandé est introuvable.');
        }

        $playerFields = 'first_name = :firstName, last_name = :lastName, team_id = :teamId';
        $playerParams = [
            'firstName' => $player['first_name'],
            'lastName' => $player['last_name'],
            'teamId' => $player['team_id'],
            'playerId' => $playerId,
        ];
        foreach (['player_image' => 'image', 'player_image_pub' => 'image_pub'] as $key => $column) {
            if (isset($product[$key])) {
                $playerFields .= ', ' . $column . ' = :' . $key;
                $playerParams[$key] = $product[$key];
            }
        }
        $playerStmt = $db->prepare('UPDATE players SET ' . $playerFields . ' WHERE id = :playerId');
        $playerStmt->execute($playerParams);

        $productFields = 'name = :name, brand = :brand, size = :size, color = :color,
                 `condition` = :productCondition, price = :price,
                 stock = :stock, description = :description';
        $productParams = [
            'name' => $product['name'],
            'brand' => $product['brand'],
            'size' => $product['size'],
            'color' => $product['color'],
            'productCondition' => $product['condition'],
            'price' => $product['price'],
            'stock' => $product['stock'],
            'description' => $product['description'],
            'productId' => $productId,
        ];
        if (isset($product['product_image'])) {
            $productFields .= ', image = :productImage';
            $productParams['productImage'] = $product['product_image'];
        }
        $productStmt = $db->prepare('UPDATE products SET ' . $productFields . ' WHERE id = :productId');
        $productStmt->execute($productParams);

        $db->commit();
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $exception;
    }
}

function deleteContentCreatorProduct(PDO $db, int $productId): string
{
    $db->beginTransaction();

    try {
        $productStmt = $db->prepare(
            'SELECT id FROM products WHERE id = :productId FOR UPDATE'
        );
        $productStmt->execute(['productId' => $productId]);
        if ($productStmt->fetchColumn() === false) {
            $db->rollBack();
            return 'missing';
        }

        $orderStmt = $db->prepare(
            'SELECT COUNT(*) FROM carts
             WHERE product_id = :productId AND order_id IS NOT NULL'
        );
        $orderStmt->execute(['productId' => $productId]);
        if ((int) $orderStmt->fetchColumn() > 0) {
            $db->rollBack();
            return 'ordered';
        }

        $deleteStmt = $db->prepare('DELETE FROM products WHERE id = :productId');
        $deleteStmt->execute(['productId' => $productId]);
        $db->commit();
        return 'deleted';
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $exception;
    }
}

function deleteContentCreatorPlayer(PDO $db, int $playerId): string
{
    $db->beginTransaction();

    try {
        $playerStmt = $db->prepare(
            'SELECT id FROM players WHERE id = :playerId FOR UPDATE'
        );
        $playerStmt->execute(['playerId' => $playerId]);
        if ($playerStmt->fetchColumn() === false) {
            $db->rollBack();
            return 'missing';
        }

        $orderStmt = $db->prepare(
            'SELECT COUNT(*)
             FROM products AS p
             INNER JOIN carts AS c ON c.product_id = p.id
             WHERE p.player_id = :playerId AND c.order_id IS NOT NULL'
        );
        $orderStmt->execute(['playerId' => $playerId]);
        if ((int) $orderStmt->fetchColumn() > 0) {
            $db->rollBack();
            return 'ordered_products';
        }

        $deleteProductsStmt = $db->prepare(
            'DELETE FROM products WHERE player_id = :playerId'
        );
        $deleteProductsStmt->execute(['playerId' => $playerId]);

        $deletePlayerStmt = $db->prepare('DELETE FROM players WHERE id = :playerId');
        $deletePlayerStmt->execute(['playerId' => $playerId]);

        $db->commit();
        return 'deleted';
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $exception;
    }
}
