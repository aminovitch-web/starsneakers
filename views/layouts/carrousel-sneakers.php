<?php
$dossierImages = __DIR__ . '/../../public/images/playersteam';
$equipes = glob($dossierImages . '/*', GLOB_ONLYDIR) ?: [];
$sneakers = [];
foreach ($equipes as $dossierEquipe) {
    $nomEquipe = basename($dossierEquipe);
    foreach (glob($dossierEquipe . '/*', GLOB_ONLYDIR) ?: [] as $dossierJoueur) {
        $portraits = glob($dossierJoueur . '/*.svg') ?: [];
        $chaussure = $dossierJoueur . '/chaussure.webp';
        if (!$portraits || !is_file($chaussure)) continue;
        $nomJoueur = pathinfo($portraits[0], PATHINFO_FILENAME);
        $sneakers[] = [
            'nom' => $nomJoueur,
            'equipe' => $nomEquipe,
            'image' => '../public/images/playersteam/' . rawurlencode($nomEquipe) . '/'
                . rawurlencode(basename($dossierJoueur)) . '/chaussure.webp',
            'lien' => 'player.php?' . http_build_query(['nom' => $nomJoueur]),
        ];
    }
}
?>
<h2>Sneakers</h2>
<div class="carousel">
    <button class="bouton-carousel" type="button" onclick="defiler('sneakers', -1)" aria-label="Défiler les sneakers vers la gauche">&#10094;</button>
    <div class="carousel-track" id="sneakers">
        <?php if (!$sneakers): ?>
            <p>Aucune chaussure n'est disponible.</p>
        <?php else: foreach ($sneakers as $sneaker): ?>
            <article class="carousel-card">
                <a href="<?= htmlspecialchars($sneaker['lien'], ENT_QUOTES, 'UTF-8') ?>" aria-label="Voir la sneaker de <?= htmlspecialchars($sneaker['nom'], ENT_QUOTES, 'UTF-8') ?>">
                    <img src="<?= htmlspecialchars($sneaker['image'], ENT_QUOTES, 'UTF-8') ?>" alt="Chaussure associée à <?= htmlspecialchars($sneaker['nom'], ENT_QUOTES, 'UTF-8') ?>">
                </a>
                <h3><?= htmlspecialchars($sneaker['nom'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p>Équipe : <?= htmlspecialchars($sneaker['equipe'], ENT_QUOTES, 'UTF-8') ?></p>
            </article>
        <?php endforeach; endif; ?>
    </div>
    <button class="bouton-carousel" type="button" onclick="defiler('sneakers', 1)" aria-label="Défiler les sneakers vers la droite">&#10095;</button>
</div>
