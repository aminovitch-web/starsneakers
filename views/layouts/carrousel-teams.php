<?php
$dossierImages = __DIR__ . '/../../public/images/playersteam';
$equipes = glob($dossierImages . '/*', GLOB_ONLYDIR) ?: [];
?>
<h2>Teams</h2>
<div class="carousel">
    <button class="bouton-carousel" type="button" onclick="defiler('equipes', -1)" aria-label="Défiler les équipes vers la gauche">&#10094;</button>
    <div class="carousel-track" id="equipes">
        <?php foreach ($equipes as $dossierEquipe):
            $nomEquipe = basename($dossierEquipe);
            $logos = glob($dossierEquipe . '/*/*.png') ?: [];
            if (!$logos) continue;
            $logo = $logos[0];
            $portraits = glob(dirname($logo) . '/*.svg') ?: [];
            if (!$portraits) continue;
            $nomJoueur = pathinfo($portraits[0], PATHINFO_FILENAME);
            $urlLogo = '../public/images/playersteam/' . rawurlencode($nomEquipe) . '/'
                . rawurlencode(basename(dirname($logo))) . '/' . rawurlencode(basename($logo));
            $lienJoueur = 'player.php?' . http_build_query(['nom' => $nomJoueur]);
        ?>
            <article class="carousel-card">
                <a href="<?= htmlspecialchars($lienJoueur, ENT_QUOTES, 'UTF-8') ?>" aria-label="Voir la fiche de <?= htmlspecialchars($nomJoueur, ENT_QUOTES, 'UTF-8') ?>">
                    <img src="<?= htmlspecialchars($urlLogo, ENT_QUOTES, 'UTF-8') ?>" alt="Logo des <?= htmlspecialchars($nomEquipe, ENT_QUOTES, 'UTF-8') ?>">
                </a>
                <h3><?= htmlspecialchars($nomEquipe, ENT_QUOTES, 'UTF-8') ?></h3>
            </article>
        <?php endforeach; ?>
    </div>
    <button class="bouton-carousel" type="button" onclick="defiler('equipes', 1)" aria-label="Défiler les équipes vers la droite">&#10095;</button>
</div>
