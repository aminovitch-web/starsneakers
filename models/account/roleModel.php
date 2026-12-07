<?php

// Recherche un rôle par son nom.
function getRoleByName(PDO $db, string $name): array|false
{
    $sql = "SELECT id, name
            FROM roles
            WHERE name = :name";

    $stmt = $db->prepare($sql);

    $stmt->execute([
        'name' => $name
    ]);

    return $stmt->fetch();
}