<?php $actionProductId = (int) ($productId ?? 0); ?>
<?php if ($actionProductId > 0): ?>
    <div class="product-actions">
        <form method="post" action="?page=wishlist">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?= $actionProductId ?>">
            <button type="submit">Ajouter aux favoris</button>
        </form>
        <form method="post" action="?page=cart">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?= $actionProductId ?>">
            <button type="submit">Ajouter au panier</button>
        </form>
    </div>
<?php endif; ?>
