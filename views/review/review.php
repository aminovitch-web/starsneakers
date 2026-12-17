<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avis sur une commande — Star Sneakers</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(getApplicationBasePath(), ENT_QUOTES, 'UTF-8') ?>/style/review.css">
</head>
<body>
<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="review-page">
    <p class="review-eyebrow">Votre expérience</p>
    <h1>Avis sur une commande</h1>

    <?php if ($sent): ?>
        <p class="review-success" role="status">Merci, ton avis a été enregistré.</p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p class="review-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if ($order === null): ?>
        <p class="review-message">Cette commande n’existe pas, ne t’appartient pas ou son statut ne permet pas encore de laisser un avis.</p>
    <?php else: ?>
        <p class="review-order">Commande <strong><?= htmlspecialchars($order['order_number'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>

        <?php if ($review !== null): ?>
            <section class="existing-review" aria-labelledby="existing-review-title">
                <h2 id="existing-review-title">Ton avis</h2>
                <?php if ($review['rating'] !== null): ?>
                    <?php $savedRating = (int) $review['rating']; ?>
                    <p class="review-rating" aria-label="Note : <?= $savedRating ?> sur 5">
                        <span aria-hidden="true"><?= str_repeat('&#9733;', $savedRating) ?><?= str_repeat('&#9734;', 5 - $savedRating) ?></span>
                    </p>
                    <p class="review-comment"><?= htmlspecialchars($review['comment'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <p class="review-date">Publié le <?= htmlspecialchars($review['date'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <?php else: ?>
                    <p>Ajoute une note à ton ancien avis. Tu peux aussi modifier le commentaire.</p>
                <?php endif; ?>
            </section>
        <?php else: ?>
            <p class="review-message">Partage ton expérience avec une note et un commentaire. Un seul avis est autorisé par commande.</p>
        <?php endif; ?>

        <?php if ($review === null || $review['rating'] === null): ?>
            <form class="review-form" method="post" action="<?= htmlspecialchars(($siteBasePath ?? '') . '/commandes/' . (int) $order['id'] . '/avis', ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">

                <fieldset class="rating-fieldset">
                    <legend>Ta note</legend>
                    <div class="rating-stars" role="group" aria-label="Choisir une note sur cinq">
                        <?php for ($ratingOption = 1; $ratingOption <= 5; $ratingOption++): ?>
                            <input
                                class="rating-option"
                                type="radio"
                                id="review-rating-<?= $ratingOption ?>"
                                name="rating"
                                value="<?= $ratingOption ?>"
                                aria-label="<?= $ratingOption ?> étoile<?= $ratingOption > 1 ? 's' : '' ?> sur 5"
                                <?= $submittedRating === $ratingOption ? 'checked' : '' ?>
                                required
                            >
                            <label for="review-rating-<?= $ratingOption ?>" title="<?= $ratingOption ?> étoile<?= $ratingOption > 1 ? 's' : '' ?> sur 5">
                                <span aria-hidden="true">&#9733;</span>
                            </label>
                        <?php endfor; ?>
                    </div>
                    <p class="rating-hint">Clique sur une étoile pour choisir ta note de 1 à 5.</p>
                </fieldset>

                <label class="review-comment-label" for="review-comment">Ton commentaire <span>(5000 caractères maximum)</span></label>
                <textarea id="review-comment" name="comment" maxlength="5000" required><?= htmlspecialchars($submittedComment, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                <button type="submit">Envoyer mon avis</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>

    <p class="review-back"><a href="?page=commande">Retour à mes commandes</a></p>
</main>
</body>
</html>
