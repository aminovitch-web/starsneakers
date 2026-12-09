<?php
require_once __DIR__ . '/../../config/database.php';

$requeteEquipes = $db->query('SELECT id, name, image FROM teams ORDER BY name');
$equipes = $requeteEquipes->fetchAll();
?>
<h2>Teams</h2>
<div class="carousel">
    <button class="bouton-carousel" type="button" onclick="defiler('equipes', -1)" aria-label="Défiler les équipes vers la gauche">&#10094;</button>
    <div class="carousel-track" id="equipes">
        <?php foreach ($equipes as $equipe):
            $cheminLogo = trim(str_replace('\\', '/', (string) ($equipe['image'] ?? '')), '/');
            $urlLogo = $cheminLogo === '' ? '' : '../public/' . $cheminLogo;
            $lienEquipe = 'team.php?' . http_build_query(['id' => $equipe['id']]);
        ?>
            <article class="carousel-card">
                <a href="<?= htmlspecialchars($lienEquipe, ENT_QUOTES, 'UTF-8') ?>" aria-label="Voir les joueurs de <?= htmlspecialchars($equipe['name'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php if ($urlLogo !== ''): ?>
                        <img src="<?= htmlspecialchars($urlLogo, ENT_QUOTES, 'UTF-8') ?>" alt="Logo des <?= htmlspecialchars($equipe['name'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                    <h3><?= htmlspecialchars($equipe['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                </a>
            </article>
        <?php endforeach; ?>
    </div>
    <button class="bouton-carousel" type="button" onclick="defiler('equipes', 1)" aria-label="Défiler les équipes vers la droite">&#10095;</button>
</div>
