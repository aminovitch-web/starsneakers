<?php

require_once __DIR__ . '/../../models/catalog/sneakerModel.php';
require_once __DIR__ . '/../../models/catalog/playerModel.php';
require_once __DIR__ . '/../../models/catalog/teamModel.php';
require_once __DIR__ . '/../../models/review/reviewModel.php';

function handleHome(PDO $db): void
{
    $teams = getAllTeams($db);
    $featuredSneakers = getFeaturedSneakers($db, $_SESSION['user_id'] ?? null);
    $featuredPlayers = getPlayersWithAvailableSneakers($db);
    $customerReviews = getRecentCustomerReviews($db);
    $csrfToken = getCatalogCsrfToken();
    require __DIR__ . '/../../views/home.php';
}

function handleCatalog(PDO $db): void
{
    $searchTerm = isset($_GET['search']) && is_string($_GET['search'])
        ? trim($_GET['search'])
        : '';
    $selectedCategory = isset($_GET['category']) && is_string($_GET['category'])
        ? $_GET['category']
        : 'all';

    if (!in_array($selectedCategory, ['all', 'teams', 'players', 'sneakers'], true)) {
        $selectedCategory = 'all';
    }

    $teams = in_array($selectedCategory, ['all', 'teams'], true)
        ? getTeamsByCatalogSearch($db, $searchTerm)
        : [];
    $players = in_array($selectedCategory, ['all', 'players'], true)
        ? getPlayersByCatalogSearch($db, $searchTerm)
        : [];
    $sneakers = in_array($selectedCategory, ['all', 'sneakers'], true)
        ? getSneakersByCatalogSearch($db, $searchTerm, $_SESSION['user_id'] ?? null)
        : [];
    $csrfToken = getCatalogCsrfToken();
    require __DIR__ . '/../../views/catalog/AllCatalog.php';
}

function handleSneakers(PDO $db): void
{
    $sneakers = getAllSneakers($db);
    $csrfToken = getCatalogCsrfToken();
    require __DIR__ . '/../../views/catalog/sneakers.php';
}

function handleSneakerDetail(PDO $db, int $id): void
{
    $sneaker = getSneakerById($db, $id);
    $csrfToken = getCatalogCsrfToken();
    require __DIR__ . '/../../views/catalog/productdetail.php';
}

function handlePlayers(PDO $db): void
{
    $players = getAllPlayers($db);
    require __DIR__ . '/../../views/catalog/players.php';
}

function handleTeams(PDO $db): void
{
    $teams = getAllTeams($db);
    require __DIR__ . '/../../views/catalog/teams.php';
}

function handleTeamPlayers(PDO $db, int $teamId): void
{
    $team = getTeamById($db, $teamId);
    $players = $team === null ? [] : getPlayersByTeamId($db, $teamId);
    require __DIR__ . '/../../views/catalog/teamPlayers.php';
}

function handleAllSneakersbyPlayerId(PDO $db, int $playerId): void
{
    $player = getPlayerById($db, $playerId);
    $sneakers = getAllSneakersByPlayerId($db, $playerId);
    $csrfToken = getCatalogCsrfToken();
    require __DIR__ . '/../../views/catalog/playerModel.php';
}
