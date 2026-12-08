<?php
$dossierImages = __DIR__ . '/../../public/images/playersteam';
$equipes = glob($dossierImages . '/*', GLOB_ONLYDIR) ?: [];
$joueurs = [];
foreach ($equipes as $dossierEquipe) {
    $nomEquipe = basename($dossierEquipe);
    foreach (glob($dossierEquipe . '/*', GLOB_ONLYDIR) ?: [] as $dossierJoueur) {
        $portraits = glob($dossierJoueur . '/*.svg') ?: [];
        if (!$portraits) continue;
        $portrait = $portraits[0];
        $nomJoueur = pathinfo($portrait, PATHINFO_FILENAME);
        $joueurs[] = [
            'nom' => $nomJoueur,
            'equipe' => $nomEquipe,
            'image' => '../public/images/playersteam/' . rawurlencode($nomEquipe) . '/'
                . rawurlencode(basename($dossierJoueur)) . '/' . rawurlencode(basename($portrait)),
            'lien' => 'player.php?' . http_build_query(['nom' => $nomJoueur]),
        ];
    }
}
?>
<h2>Players</h2>
<div class="carousel">
    <button class="bouton-carousel" type="button" onclick="defiler('joueurs', -1)" aria-label="Défiler les joueurs vers la gauche">&#10094;</button>
    <div class="carousel-track" id="joueurs">
        <?php foreach ($joueurs as $joueur): ?>
            <a class="carousel-card" href="<?= htmlspecialchars($joueur['lien'], ENT_QUOTES, 'UTF-8') ?>">
                <img src="<?= htmlspecialchars($joueur['image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($joueur['nom'], ENT_QUOTES, 'UTF-8') ?>">
                <h3><?= htmlspecialchars($joueur['nom'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p>Équipe : <?= htmlspecialchars($joueur['equipe'], ENT_QUOTES, 'UTF-8') ?></p>
            </a>
        <?php endforeach; ?>
    </div>
    <button class="bouton-carousel" type="button" onclick="defiler('joueurs', 1)" aria-label="Défiler les joueurs vers la droite">&#10095;</button>
</div>
