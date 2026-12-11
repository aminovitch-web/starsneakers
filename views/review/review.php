<?php require __DIR__ . '/../layouts/header.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avis sur une commande</title>
    <style>
        .review-page { width: min(760px, 92%); margin: 2rem auto; }
        .review-form { display: grid; gap: .75rem; max-width: 620px; margin: 1.5rem 0; }
        .review-form textarea { min-height: 180px; padding: .75rem; font: inherit; }
        .review-form select { width: fit-content; padding: .55rem; font: inherit; }
        .review-form button { justify-self: start; padding: .65rem 1rem; cursor: pointer; }
        .review-comment { padding: 1rem; border: 1px solid #ddd; border-radius: 8px; white-space: pre-wrap; }
        .review-success { padding: .75rem; border-radius: 8px; background: #eff8ef; }
        .review-rating { color: #b77900; font-size: 1.4rem; letter-spacing: .1rem; }
    </style>
</head>
<body>
<main class="review-page">
    <h1>Avis sur une commande</h1>

    <?php if ($sent): ?>
        <p class="review-success" role="status">Merci, ton avis a été enregistré.</p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if ($order === null): ?>
        <p>Cette commande n’existe pas, ne t’appartient pas ou son statut ne permet pas encore de laisser un avis.</p>
    <?php else: ?>
        <p>Commande <strong><?= htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8') ?></strong></p>

        <?php if ($review !== null): ?>
            <h2>Ton avis</h2>
            <?php if ($review['rating'] !== null): ?>
                <p class="review-rating" aria-label="Note : <?= (int) $review['rating'] ?> sur 5">
                    <?= str_repeat('★', (int) $review['rating']) ?><?= str_repeat('☆', 5 - (int) $review['rating']) ?>
                </p>
                <p class="review-comment"><?= htmlspecialchars($review['comment'], ENT_QUOTES, 'UTF-8') ?></p>
                <p>Publié le <?= htmlspecialchars($review['date'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php else: ?>
                <p>Ajoute une note à ton ancien avis. Le commentaire peut aussi être modifié.</p>
            <?php endif; ?>
        <?php else: ?>
            <p>Laisse un commentaire et une note de 1 à 5. Un seul avis est autorisé par commande.</p>
        <?php endif; ?>

        <?php if ($review === null || $review['rating'] === null): ?>
            <form class="review-form" method="post" action="?page=review&amp;id=<?= (int) $order['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                <label for="review-rating">Ta note</label>
                <select id="review-rating" name="rating" required>
                    <option value="">Choisir une note</option>
                    <?php for ($ratingOption = 1; $ratingOption <= 5; $ratingOption++): ?>
                        <option value="<?= $ratingOption ?>" <?= $submittedRating === $ratingOption ? 'selected' : '' ?>><?= $ratingOption ?> / 5</option>
                    <?php endfor; ?>
                </select>
                <label for="review-comment">Ton commentaire (5000 caractères maximum)</label>
                <textarea id="review-comment" name="comment" maxlength="5000" required><?= htmlspecialchars($submittedComment, ENT_QUOTES, 'UTF-8') ?></textarea>
                <button type="submit">Envoyer mon avis</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>

    <p><a href="?page=commande">Retour à mes commandes</a></p>
</main>
</body>
</html>
