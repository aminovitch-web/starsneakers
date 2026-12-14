<div class="carousel">
    <button
        class="bouton-carousel"
        type="button"
        onclick="defiler('allplayers', -1)"
        aria-label="Défiler vers la gauche"
    >&#10094;</button>

    <div class="carousel-track" id="allplayers">
        <?php if (empty($players)): ?>
            <p>Aucun joueur disponible.</p>
        <?php else: ?>
            <?php foreach ($players as $player): ?>
                <?php $playerName = $player['first_name'] . ' ' . $player['last_name']; ?>
                <article class="carousel-card">
                    <a href="?page=sneakersbyplayer&amp;id=<?= (int) $player['id'] ?>">
                        <img
                            src="<?= htmlspecialchars($player['image_pub'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                            alt="Portrait de <?= htmlspecialchars($playerName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                        >
                        <h2><?= htmlspecialchars($playerName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
                        <p>Équipe : <?= htmlspecialchars($player['team_name'] ?? 'Non renseignée', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    </a>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <button
        class="bouton-carousel"
        type="button"
        onclick="defiler('allplayers', 1)"
        aria-label="Défiler vers la droite"
    >&#10095;</button>
</div>