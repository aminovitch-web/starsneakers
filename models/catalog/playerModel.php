<?php

function getAllPlayers(PDO $db): array
{
    $sql = 'SELECT id, first_name, last_name, image, image_pub
            FROM players
            ORDER BY last_name, first_name';

    $stmt = $db->prepare($sql);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getPlayerById(PDO $db, int $playerId): ?array
{
    $sql = 'SELECT id, first_name, last_name, image
            FROM players
            WHERE id = :playerId';

    $stmt = $db->prepare($sql);
    $stmt->execute(['playerId' => $playerId]);

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function getAllSneakersByPlayerId(PDO $db, int $playerId): array
{
    $sql = 'SELECT id, name, image, size, color, brand, price, description
            FROM products
            WHERE player_id = :playerId
              AND is_active = 1
            ORDER BY name';

    $stmt = $db->prepare($sql);
    $stmt->execute(['playerId' => $playerId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
