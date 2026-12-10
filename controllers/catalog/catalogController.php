<?php

require_once __DIR__ . '/../../models/catalog/sneakerModel.php';
require_once __DIR__ . '/../../models/catalog/sneakerModel.php';

function handleCatalog(PDO $db): void
{
    $sneakers = getAllSneakers($db);
    require __DIR__ . '/../../views/catalog/sneakers.php';
}

function handleSneakerDetail(PDO $db, int $id): void
{
    $sneaker = getSneakerById($db, $id);
    require __DIR__ . '/../../views/catalog/productdetail.php';
}

?>