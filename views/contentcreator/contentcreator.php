<?php require __DIR__ . '/../layouts/header.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un joueur et un produit</title>
    <style>
        .creator-page { width: min(900px, 92%); margin: 2rem auto; }
        .creator-form { display: grid; gap: 1.25rem; }
        .creator-form fieldset { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .9rem; padding: 1rem; border: 1px solid #ccc; border-radius: 10px; }
        .creator-form legend { padding: 0 .4rem; font-weight: 700; }
        .creator-form label { display: grid; gap: .35rem; }
        .creator-form input, .creator-form select, .creator-form textarea { box-sizing: border-box; width: 100%; padding: .6rem; font: inherit; }
        .creator-form textarea { min-height: 120px; resize: vertical; }
        .creator-form .full-width { grid-column: 1 / -1; }
        .creator-form button { justify-self: start; padding: .7rem 1rem; cursor: pointer; }
        .creator-error, .creator-success { padding: .8rem; border-radius: 8px; }
        .creator-error { background: #fff0f0; }
        .creator-success { background: #eff8ef; }
        @media (max-width: 600px) { .creator-form fieldset { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<main class="creator-page">
    <h1>Ajouter un joueur et son produit</h1>
    <p>Les images acceptées sont JPG, PNG ou WEBP, avec une taille maximale de 5 Mo chacune.</p>

    <?php if ($errorMessage !== ''): ?>
        <p class="creator-error" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <?php if ($successMessage !== ''): ?>
        <p class="creator-success" role="status"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form class="creator-form" method="post" action="<?= htmlspecialchars(($siteBasePath ?? '') . '/ajouter-produit', ENT_QUOTES, 'UTF-8') ?>" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <fieldset>
            <legend>Joueur</legend>
            <label class="full-width" for="player_id">Joueur associé
                <select id="player_id" name="player_id">
                    <option value="">Créer un nouveau joueur</option>
                    <?php foreach ($players as $existingPlayer): ?>
                        <option value="<?= (int) $existingPlayer['id'] ?>" <?= (string) $existingPlayer['id'] === $formData['player_id'] ? 'selected' : '' ?>><?= htmlspecialchars($existingPlayer['first_name'] . ' ' . $existingPlayer['last_name'] . (!empty($existingPlayer['team_name']) ? ' — ' . $existingPlayer['team_name'] : ''), ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="full-width" id="new-player-fields">
            <div class="creator-form" style="grid-template-columns: repeat(2, minmax(0, 1fr));">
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
            <label for="player_image">Image du joueur
                <input id="player_image" type="file" name="player_image" accept="image/jpeg,image/png,image/webp" required>
            </label>
            <label class="full-width" for="player_image_pub">Image publicitaire du joueur (image_pub)
                <input id="player_image_pub" type="file" name="player_image_pub" accept="image/jpeg,image/png,image/webp" required>
            </label>
            </div>
            </div>
        </fieldset>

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
            <label for="product_image">Image du produit
                <input id="product_image" type="file" name="product_image" accept="image/jpeg,image/png,image/webp" required>
            </label>
            <label class="full-width" for="description">Description
                <textarea id="description" name="description" maxlength="60000"><?= htmlspecialchars($formData['description'], ENT_QUOTES, 'UTF-8') ?></textarea>
            </label>
        </fieldset>

        <button type="submit">Ajouter la sneaker</button>
    </form>
    <p><a href="?page=contentcreatorEdit">Modifier un joueur ou un produit existant</a></p>
</main>
<script>
    const playerSelector = document.getElementById('player_id');
    const newPlayerFields = document.getElementById('new-player-fields');
    const playerOnlyInputs = newPlayerFields.querySelectorAll('input, select');

    function updatePlayerFields() {
        const creatingPlayer = playerSelector.value === '';
        newPlayerFields.hidden = !creatingPlayer;
        playerOnlyInputs.forEach((field) => {
            field.required = creatingPlayer;
        });
    }

    playerSelector.addEventListener('change', updatePlayerFields);
    updatePlayerFields();
</script>
</body>
</html>
