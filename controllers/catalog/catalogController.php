<?php

require_once __DIR__ . '/../../models/catalog/sneakerModel.php';
require_once __DIR__ . '/../../models/catalog/playerModel.php';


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
function handlePlayers(PDO $db): void
{
    $players = getAllPlayers($db);
    require __DIR__ . '/../../views/catalog/players.php';
}
function handleAllSneakersbyPlayerId(PDO $db, int $playerId): void
{
    $player = getPlayerById($db, $playerId);
    $sneakers = getAllSneakersByPlayerId($db, $playerId);
    require __DIR__ . '/../../views/catalog/playerModel.php';
}
