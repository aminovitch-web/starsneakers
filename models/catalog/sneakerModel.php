<?php 
function getAllSneakers(PDO $db): array
{
    $query = "SELECT id, image, name FROM products WHERE is_active = 1 ORDER BY name";
    $stmt = $db->prepare($query);
    $stmt->execute();

    $sneakers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return $sneakers;
}
function getSneakerById(PDO $db, int $id): ?array {
    $query = "SELECT * FROM products WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

?>
