<?php require __DIR__ . '/../layouts/header.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier un joueur et un produit</title>
    <link rel="stylesheet" href="style/modificontentcreator.css">
</head>
<body>
<main class="creator-page">
    <h1>Modifier un joueur et son produit</h1>
    <p>Choisis un produit. Tu pourras modifier son joueur associé, son équipe et ses informations. Les images actuelles seront conservées.</p>

    <?php if ($errorMessage !== ''): ?>
        <p class="creator-message creator-error" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <?php if ($successMessage !== ''): ?>
        <p class="creator-message creator-success" role="status"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if ($products === []): ?>
        <p>Aucun produit n’est disponible pour modification.</p>
    <?php else: ?>
        <form class="product-picker" method="get" action="">
            <input type="hidden" name="page" value="contentcreatorEdit">
            <label for="product-choice">Produit
                <select id="product-choice" name="id" required>
                    <option value="">Choisir un produit</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?= (int) $product['id'] ?>" <?= $selectedProductId === (int) $product['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($product['name'] . ' — ' . $product['first_name'] . ' ' . $product['last_name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit">Charger le produit</button>
        </form>
    <?php endif; ?>

    <?php if ($selectedProduct !== null): ?>
        <div class="current-images" aria-label="Images actuelles">
            <?php foreach ([
                'Portrait du joueur' => $selectedProduct['player_image'],
                'Publicité du joueur' => $selectedProduct['player_image_pub'],
                'Image du produit' => $selectedProduct['product_image'],
            ] as $imageLabel => $imagePath): ?>
                <?php if ($imagePath !== null && $imagePath !== ''): ?>
                    <figure>
                        <img src="<?= htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($imageLabel, ENT_QUOTES, 'UTF-8') ?>">
                        <figcaption><?= htmlspecialchars($imageLabel, ENT_QUOTES, 'UTF-8') ?></figcaption>
                    </figure>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <form class="creator-form" method="post" enctype="multipart/form-data" action="<?= htmlspecialchars(($siteBasePath ?? '') . '/modifier-produit', ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="product_id" value="<?= (int) $selectedProductId ?>">

            <fieldset>
                <legend>Joueur</legend>
                <label for="first_name">Prénom
                    <input id="first_name" name="first_name" maxlength="100" value="<?= htmlspecialchars($formData['first_name'], ENT_QUOTES, 'UTF-8') ?>" required>
                </label>
                <label for="last_name">Nom
                    <input id="last_name" name="last_name" maxlength="100" value="<?= htmlspecialchars($formData['last_name'], ENT_QUOTES, 'UTF-8') ?>" required>
                </label>
                <label for="team_id">Équipe
                    <select id="team_id" name="team_id" required>
                        <option value="">Choisir une équipe</option>
                        <?php foreach ($teams as $team): ?>
                            <option value="<?= (int) $team['id'] ?>" <?= (string) $team['id'] === $formData['team_id'] ? 'selected' : '' ?>><?= htmlspecialchars($team['name'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </fieldset>

                <label for="player_image">Nouvelle image du joueur (facultatif, JPG, PNG ou WEBP, 5 Mo max.)
                    <input id="player_image" type="file" name="player_image" accept="image/jpeg,image/png,image/webp">
                </label>
                <label for="player_image_pub">Nouvelle image publicitaire du joueur (facultatif)
                    <input id="player_image_pub" type="file" name="player_image_pub" accept="image/jpeg,image/png,image/webp">
                </label>
            <fieldset>
                <legend>Produit / sneaker</legend>
                <label for="name">Nom du produit
                    <input id="name" name="name" maxlength="150" value="<?= htmlspecialchars($formData['name'], ENT_QUOTES, 'UTF-8') ?>" required>
                </label>
                <label for="brand">Marque
                    <input id="brand" name="brand" maxlength="100" value="<?= htmlspecialchars($formData['brand'], ENT_QUOTES, 'UTF-8') ?>" required>
                </label>
                <label for="size">Pointure
                    <input id="size" name="size" maxlength="20" value="<?= htmlspecialchars($formData['size'], ENT_QUOTES, 'UTF-8') ?>" required>
                </label>
                <label for="color">Couleur
                    <input id="color" name="color" maxlength="80" value="<?= htmlspecialchars($formData['color'], ENT_QUOTES, 'UTF-8') ?>" required>
                </label>
                <label for="condition">État
                    <select id="condition" name="condition" required>
                        <option value="excellent" <?= $formData['condition'] === 'excellent' ? 'selected' : '' ?>>Excellent</option>
                        <option value="good" <?= $formData['condition'] === 'good' ? 'selected' : '' ?>>Bon</option>
                        <option value="used" <?= $formData['condition'] === 'used' ? 'selected' : '' ?>>Usagé</option>
                    </select>
                </label>
                <label for="price">Prix (€)
                    <input id="price" type="number" name="price" min="0.01" max="99999999.99" step="0.01" value="<?= htmlspecialchars($formData['price'], ENT_QUOTES, 'UTF-8') ?>" required>
                </label>
                <label for="stock">Stock
                    <input id="stock" type="number" name="stock" min="0" step="1" value="<?= htmlspecialchars($formData['stock'], ENT_QUOTES, 'UTF-8') ?>" required>
                </label>
                <label class="full-width" for="description">Description
                    <textarea id="description" name="description" maxlength="60000"><?= htmlspecialchars($formData['description'], ENT_QUOTES, 'UTF-8') ?></textarea>
                </label>
            </fieldset>

                <label for="product_image">Nouvelle image de la sneaker (JPG, PNG, WEBP, 5 Mo max.)
                    <input id="product_image" type="file" name="product_image" accept="image/jpeg,image/png,image/webp">
                </label>
            <button type="submit">Enregistrer les modifications</button>
        </form>

        <section class="delete-actions" aria-labelledby="delete-title">
            <h2 id="delete-title">Supprimer</h2>
            <p>Un produit présent dans une commande ne peut pas être supprimé. La suppression du joueur retire aussi ses produits associés, ses favoris et les lignes de paniers ouverts.</p>
            <div class="delete-forms">
                <form method="post" action="<?= htmlspecialchars(($siteBasePath ?? '') . '/modifier-produit', ENT_QUOTES, 'UTF-8') ?>" onsubmit="return confirm('Supprimer ce produit ? Les lignes de paniers ouverts et favoris associés seront également retirés.');">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="product_id" value="<?= (int) $selectedProductId ?>">
                    <input type="hidden" name="action" value="delete_product">
                    <button type="submit">Supprimer ce produit</button>
                </form>
                <form method="post" action="<?= htmlspecialchars(($siteBasePath ?? '') . '/modifier-produit', ENT_QUOTES, 'UTF-8') ?>" onsubmit="return confirm('Supprimer ce joueur ainsi que tous ses produits associés ? Les lignes de paniers ouverts et favoris liés seront également retirés.');">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="product_id" value="<?= (int) $selectedProductId ?>">
                    <input type="hidden" name="action" value="delete_player">
                    <button type="submit">Supprimer ce joueur et ses produits</button>
                </form>
            </div>
        </section>
    <?php endif; ?>

    <p><a href="?page=contentcreator">Ajouter un nouveau joueur et produit</a></p>
</main>
</body>
</html>
