<?php 
function getAllSneakers(PDO $db): array
{
    $query = "SELECT id, image, name FROM products WHERE is_active = 1 ORDER BY name";
    $stmt = $db->prepare($query);
    $stmt->execute();

    $sneakers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return $sneakers;
}

function getSneakersByCatalogSearch(PDO $db, string $searchTerm): array
{
    $searchTerm = trim($searchTerm);
    if ($searchTerm === '') {
        return getAllSneakers($db);
    }

    $sql = 'SELECT p.id, p.image, p.name
            FROM products AS p
            LEFT JOIN players AS pl ON pl.id = p.player_id
            LEFT JOIN teams AS t ON t.id = pl.team_id
            WHERE p.is_active = 1
              AND (
                    p.name LIKE :productName
                    OR p.brand LIKE :brand
                    OR p.description LIKE :description
                    OR pl.first_name LIKE :firstName
                    OR pl.last_name LIKE :lastName
                    OR CONCAT_WS(CHAR(32), pl.first_name, pl.last_name) LIKE :playerName
                    OR t.name LIKE :teamName
              )
            ORDER BY p.name';

    $likeTerm = '%' . $searchTerm . '%';
    $stmt = $db->prepare($sql);
    $stmt->execute([
        'productName' => $likeTerm,
        'brand' => $likeTerm,
        'description' => $likeTerm,
        'firstName' => $likeTerm,
        'lastName' => $likeTerm,
        'playerName' => $likeTerm,
        'teamName' => $likeTerm,
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getSneakerById(PDO $db, int $id): ?array {
    $query = 'SELECT p.*,
                     pl.first_name AS player_first_name,
                     pl.last_name AS player_last_name,
                     pl.image AS player_image,
                     t.name AS team_name
              FROM products AS p
              LEFT JOIN players AS pl ON pl.id = p.player_id
              LEFT JOIN teams AS t ON t.id = pl.team_id
              WHERE p.id = :id';
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

?>
