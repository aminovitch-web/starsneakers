<?php

function getAllTeams(PDO $db): array
{
    $sql = 'SELECT id, name, image
            FROM teams
            ORDER BY name';

    $stmt = $db->prepare($sql);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getTeamsByCatalogSearch(PDO $db, string $searchTerm): array
{
    $searchTerm = trim($searchTerm);
    if ($searchTerm === '') {
        return getAllTeams($db);
    }

    $stmt = $db->prepare(
        'SELECT id, name, image
         FROM teams
         WHERE name LIKE :teamName
         ORDER BY name'
    );
    $stmt->execute(['teamName' => '%' . $searchTerm . '%']);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getTeamById(PDO $db, int $teamId): ?array
{
    $sql = 'SELECT id, name, image
            FROM teams
            WHERE id = :teamId';

    $stmt = $db->prepare($sql);
    $stmt->execute(['teamId' => $teamId]);

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function getPlayersByTeamId(PDO $db, int $teamId): array
{
    $sql = 'SELECT id, first_name, last_name, image
            FROM players
            WHERE team_id = :teamId
            ORDER BY last_name, first_name';

    $stmt = $db->prepare($sql);
    $stmt->execute(['teamId' => $teamId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
