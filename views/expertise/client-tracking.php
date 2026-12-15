<?php
// Les filtres portent uniquement sur les demandes déjà chargées pour le client.
$query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
$resultFilter = is_string($_GET['result'] ?? null) ? $_GET['result'] : '';
$sort = ($_GET['sort'] ?? '') === 'asc' ? 'asc' : 'desc';
$status = isset($statusLabels[$status]) ? $status : '';
$resultFilter = in_array($resultFilter, ['authentic', 'not_authentic', 'unavailable'], true) ? $resultFilter : '';
$inProgress = count(array_filter($expertises, static fn ($item) => $item['status'] === 'in_progress'));
$completed = count(array_filter($expertises, static fn ($item) => $item['status'] === 'completed'));
$filtered = array_values(array_filter($expertises, static function ($item) use ($query, $status, $resultFilter) {
    $name = $item['brand'] . ' ' . $item['model'];
    $result = $item['status'] === 'completed' ? ($item['result'] ?? '') : '';
    $numberQuery = ltrim($query, '#');
    return ($query === '' || stripos($name, $query) !== false || ($numberQuery !== '' && str_contains((string) $item['id'], $numberQuery)))
        && ($status === '' || $item['status'] === $status)
        && ($resultFilter === '' || ($resultFilter === 'unavailable' ? !in_array($result, ['authentic', 'not_authentic'], true) : $result === $resultFilter));
}));
usort($filtered, static fn ($a, $b) => $sort === 'asc' ? (int) $a['id'] <=> (int) $b['id'] : (int) $b['id'] <=> (int) $a['id']);
$totalResults = count($filtered);
$pageCount = max(1, (int) ceil($totalResults / 10));
$requestedPage = filter_var($_GET['p'] ?? 1, FILTER_VALIDATE_INT);
$currentPage = max(1, min($pageCount, $requestedPage ?: 1));
$visible = array_slice($filtered, ($currentPage - 1) * 10, 10);
$pageUrl = static function (int $page) use ($query, $status, $resultFilter, $sort): string {
    return '?' . http_build_query(['page' => 'expertiseTracking', 'q' => $query, 'status' => $status, 'result' => $resultFilter, 'sort' => $sort, 'p' => $page]);
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mes expertises - Star Sneakers</title>
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>
<link rel="stylesheet" href="<?= $sitePublicPath ?>style/expertise-dashboard.css?v=2">
<main class="expertise-dashboard">
    <header class="dashboard-heading">
        <div><p class="dashboard-kicker">Espace client</p><h1>Mes expertises</h1><p>Suivez vos demandes d’authentification.</p></div>
        <a class="dashboard-primary" href="?page=expertiseRequest">+ Nouvelle demande</a>
    </header>
    <?php if ($successMessage !== ''): ?><p class="dashboard-notice" role="status"><?= $escape($successMessage) ?></p><?php endif; ?>
    <section class="dashboard-stats" aria-label="Statistiques de vos demandes">
        <div><span>Total des demandes</span><strong><?= count($expertises) ?></strong></div>
        <div><span>En cours</span><strong><?= $inProgress ?></strong></div>
        <div><span>Terminées</span><strong><?= $completed ?></strong></div>
    </section>
    <section class="dashboard-list" aria-labelledby="dashboard-list-title">
        <h2 id="dashboard-list-title">Mes demandes</h2>
        <form class="dashboard-filters" method="get">
            <input type="hidden" name="page" value="expertiseTracking">
            <label>Rechercher<input type="search" name="q" value="<?= $escape($query) ?>" placeholder="Sneaker ou n° de demande"></label>
            <label>Statut<select name="status"><option value="">Tous les statuts</option><?php foreach ($statusLabels as $key => $label): ?><option value="<?= $escape($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= $escape($label) ?></option><?php endforeach; ?></select></label>
            <label>Résultat<select name="result"><option value="">Tous les résultats</option><option value="authentic" <?= $resultFilter === 'authentic' ? 'selected' : '' ?>>Authentique</option><option value="not_authentic" <?= $resultFilter === 'not_authentic' ? 'selected' : '' ?>>Non authentique</option><option value="unavailable" <?= $resultFilter === 'unavailable' ? 'selected' : '' ?>>Indisponible</option></select></label>
            <label>Ordre<select name="sort"><option value="desc" <?= $sort === 'desc' ? 'selected' : '' ?>>Plus récentes</option><option value="asc" <?= $sort === 'asc' ? 'selected' : '' ?>>Plus anciennes</option></select></label>
            <button type="submit">Filtrer</button><a class="dashboard-reset" href="?page=expertiseTracking">Réinitialiser</a>
        </form>
        <?php if ($visible === []): ?>
            <p class="dashboard-empty"><?= $expertises === [] ? 'Vous n’avez pas encore de demande d’expertise.' : 'Aucune demande ne correspond à vos filtres.' ?></p>
        <?php else: ?>
        <div class="dashboard-table-wrap"><table class="dashboard-table">
            <thead><tr><th scope="col">Demande</th><th scope="col">Sneaker</th><th scope="col">Pointure</th><th scope="col">Statut</th><th scope="col">Résultat</th><th scope="col">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($visible as $item):
                $id = (int) $item['id'];
                $result = $item['status'] === 'completed' ? ($item['result'] ?? '') : '';
                $statusClass = array_key_exists($item['status'], $statusLabels) ? $item['status'] : 'unavailable';
                $resultClass = isset($resultLabels[$result]) ? $result : 'unavailable';
                $hasCertificate = $item['status'] === 'completed' && $result !== 'not_authentic' && isset($certificatesByExpertise[$id]);
            ?>
                <tr>
                    <td data-label="Demande"><strong>#<?= $id ?></strong></td>
                    <td data-label="Sneaker"><?= $escape($item['brand'] . ' ' . $item['model']) ?></td>
                    <td data-label="Pointure"><?= $escape($item['size']) ?></td>
                    <td data-label="Statut"><span class="dashboard-badge badge-<?= $escape($statusClass) ?>"><?= $escape($statusLabels[$item['status']] ?? 'Inconnu') ?></span></td>
                    <td data-label="Résultat"><span class="dashboard-badge badge-<?= $escape($resultClass) ?>"><?= $escape($resultLabels[$result] ?? 'Indisponible') ?></span></td>
                    <td data-label="Actions" class="dashboard-actions"><button type="button" class="dashboard-icon" data-dialog="expertise-detail-<?= $id ?>" aria-label="Voir les détails de la demande n° <?= $id ?>" title="Voir les détails">&#128065;</button><?php if ($hasCertificate): ?><a class="dashboard-icon" href="?page=expertiseCertificate&amp;id=<?= $id ?>" aria-label="Consulter le certificat de la demande n° <?= $id ?>" title="Consulter le certificat">&#128196;</a><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
            <?php foreach ($visible as $item):
                $id = (int) $item['id'];
                $result = $item['status'] === 'completed' ? ($item['result'] ?? '') : '';
                $hasCertificate = $item['status'] === 'completed' && $result !== 'not_authentic' && isset($certificatesByExpertise[$id]);
            ?>
            <dialog class="expertise-dialog" id="expertise-detail-<?= $id ?>" aria-labelledby="expertise-title-<?= $id ?>">
                <div class="dialog-heading"><h2 id="expertise-title-<?= $id ?>">Demande n° <?= $id ?></h2><button type="button" class="dialog-close" aria-label="Fermer">&times;</button></div>
                <dl><dt>Sneaker</dt><dd><?= $escape($item['brand'] . ' ' . $item['model']) ?></dd><dt>Pointure</dt><dd><?= $escape($item['size']) ?></dd><dt>Description</dt><dd><?= nl2br($escape($item['description'])) ?></dd><dt>Statut</dt><dd><?= $escape($statusLabels[$item['status']] ?? 'Inconnu') ?></dd><dt>Résultat</dt><dd><?= $escape($resultLabels[$result] ?? 'Indisponible') ?></dd><dt>Observations de l’expert</dt><dd><?= ($item['status'] === 'completed' && !empty($item['observations'])) ? nl2br($escape($item['observations'])) : 'Aucune observation disponible.' ?></dd></dl>
                <?php if ($hasCertificate): ?><a class="dashboard-primary" href="?page=expertiseCertificate&amp;id=<?= $id ?>">Consulter le certificat</a><?php endif; ?>
            </dialog>
            <?php endforeach; ?>
        <?php endif; ?>
        <nav class="dashboard-pagination" aria-label="Pagination des expertises">
            <span><?= $totalResults === 0 ? '0 résultat' : (($currentPage - 1) * 10 + 1) . '–' . (($currentPage - 1) * 10 + count($visible)) . ' sur ' . $totalResults . ' résultat(s)' ?></span>
            <div><?php if ($currentPage > 1): ?><a href="<?= $escape($pageUrl($currentPage - 1)) ?>">Précédent</a><?php endif; ?>
            <?php for ($i = 1; $i <= $pageCount; $i++): ?><?php if ($i === 1 || $i === $pageCount || abs($i - $currentPage) <= 2): ?><a href="<?= $escape($pageUrl($i)) ?>" <?= $i === $currentPage ? 'aria-current="page"' : '' ?>><?= $i ?></a><?php elseif (abs($i - $currentPage) === 3): ?><span>…</span><?php endif; ?><?php endfor; ?>
            <?php if ($currentPage < $pageCount): ?><a href="<?= $escape($pageUrl($currentPage + 1)) ?>">Suivant</a><?php endif; ?></div>
        </nav>
    </section>
    <p><a href="?page=home">Retour à l’accueil</a></p>
</main>
<script src="<?= $sitePublicPath ?>js/expertise-dashboard.js?v=1" defer></script>
</body></html>
