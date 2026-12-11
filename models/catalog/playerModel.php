<?php

function getAllPlayers(PDO $db): array
{
    $sql = 'SELECT players.id, players.first_name, players.last_name,
                   players.image, players.image_pub, teams.name AS team_name
            FROM players
            LEFT JOIN teams ON teams.id = players.team_id
            ORDER BY players.last_name, players.first_name';

    $stmt = $db->prepare($sql);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getPlayerById(PDO $db, int $playerId): ?array
{
    $sql = 'SELECT id, first_name, last_name, image, team_id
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
