<?php 
function getAllSneakers(PDO $db):array {
    $query = "SELECT image FROM products";
    $stmt = $db->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
function getSneakerById(PDO $db, int $id): ?array {
    $query = "SELECT * FROM products WHERE :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

?>