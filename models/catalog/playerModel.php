<?php

function getPlayersWithAvailableSneakers(PDO $db): array
{
    $sql = 'SELECT pl.id, pl.first_name, pl.last_name, pl.image, pl.image_pub, t.name AS team_name
            FROM players pl LEFT JOIN teams t ON t.id = pl.team_id
            WHERE EXISTS (SELECT 1 FROM products p WHERE p.player_id = pl.id AND p.is_active = 1 AND p.stock > 0)
            ORDER BY pl.last_name, pl.first_name LIMIT 3';
    return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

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

function getPlayersByCatalogSearch(PDO $db, string $searchTerm): array
{
    $searchTerm = trim($searchTerm);
    if ($searchTerm === '') {
        return getAllPlayers($db);
    }

    $likeTerm = '%' . $searchTerm . '%';
    $sql = 'SELECT players.id, players.first_name, players.last_name,
                   players.image, players.image_pub, teams.name AS team_name
            FROM players
            LEFT JOIN teams ON teams.id = players.team_id
            WHERE players.first_name LIKE :firstName
               OR players.last_name LIKE :lastName
               OR CONCAT_WS(CHAR(32), players.first_name, players.last_name) LIKE :playerName
               OR teams.name LIKE :teamName
            ORDER BY players.last_name, players.first_name';

    $stmt = $db->prepare($sql);
    $stmt->execute([
        'firstName' => $likeTerm,
        'lastName' => $likeTerm,
        'playerName' => $likeTerm,
        'teamName' => $likeTerm,
    ]);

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
