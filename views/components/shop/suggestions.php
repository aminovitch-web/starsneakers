<?php if (!empty($suggestions)): ?>
<section class="shop-suggestions" aria-labelledby="shop-suggestions-title">
    <div class="shop-suggestions-heading"><h2 id="shop-suggestions-title">À découvrir également</h2><a href="?page=allCatalog">Toute la collection →</a></div>
    <div class="shop-suggestions-grid">
        <?php foreach ($suggestions as $suggestion): ?>
            <a class="shop-suggestion" href="?page=sneakerDetail&amp;id=<?= (int) $suggestion['id'] ?>"><span class="shop-suggestion-photo"><img src="<?= htmlspecialchars($suggestion['image'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" alt="" loading="lazy" decoding="async"></span><strong><?= htmlspecialchars($suggestion['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong><span><?= number_format((float) $suggestion['price'], 2, ',', ' ') ?> €</span></a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
