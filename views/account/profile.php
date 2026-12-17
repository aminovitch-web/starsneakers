<?php require __DIR__ . '/../layouts/header.php'; ?>

<main>
    <h1>Mon profil</h1>

    <?php if ($successMessage !== ''): ?>
        <p role="status"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if ($errorMessage !== ''): ?>
        <p role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if ($confirmationToken !== null): ?>
        <form method="POST" action="<?= htmlspecialchars(($siteBasePath ?? '') . '/mon-compte', ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="confirm_email">
            <input type="hidden" name="email_token" value="<?= htmlspecialchars($confirmationToken, ENT_QUOTES, 'UTF-8') ?>">
            <p>Nouvelle adresse à confirmer
                <strong><?= htmlspecialchars($pendingEmail['new_email'], ENT_QUOTES, 'UTF-8') ?></strong>
            </p>
            <button type="submit">Confirmer mon adresse e-mail</button>
        </form>
    <?php elseif ($pendingEmail !== null): ?>
        <p>Pour confirmer <?= htmlspecialchars($pendingEmail['new_email'], ENT_QUOTES, 'UTF-8') ?>,
            ouvrez le lien reçu par e-mail dans ce navigateur en restant connecté.</p>
    <?php endif; ?>

    <form id="profile-edit" method="POST" action="<?= htmlspecialchars(($siteBasePath ?? '') . '/mon-compte', ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <p>
            <label for="profile-first-name">Prénom</label>
            <input type="text" id="profile-first-name" name="first_name" autocomplete="given-name"
                   value="<?= htmlspecialchars($firstName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                   maxlength="100" required>
        </p>

        <p>
            <label for="profile-last-name">Nom</label>
            <input type="text" id="profile-last-name" name="last_name" autocomplete="family-name"
                   value="<?= htmlspecialchars($lastName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                   maxlength="100" required>
        </p>

        <p>
            <label for="profile-email">Adresse e-mail</label>
            <input type="email" id="profile-email" name="email" autocomplete="email"
                   value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                   maxlength="254" required>
        </p>

        <fieldset>
            <legend>Changer mon mot de passe (facultatif)</legend>
            <p>
                <label for="password-new">Nouveau mot de passe</label>
                <input type="password" id="password-new" name="new_password" autocomplete="new-password"
                       aria-describedby="password-requirements" minlength="12">
                <span id="password-requirements">Au moins 12 caractères, sans espaces.</span>
            </p>

            <p>
                <label for="password-confirm">Confirmer le nouveau mot de passe</label>
                <input type="password" id="password-confirm" name="confirm_password"
                       autocomplete="new-password" minlength="12">
            </p>
        </fieldset>

        <p>
            <label for="profile-password">Mot de passe actuel</label>
            <input type="password" id="profile-password" name="current_password"
                   autocomplete="current-password" required>
        </p>

        <button type="submit" name="action" value="update">Enregistrer les modifications</button>
    </form>

    <section aria-labelledby="delete-account-heading">
        <h2 id="delete-account-heading">Supprimer mon compte</h2>
        <p>Cette action est définitive. Renseignez le champ « Mot de passe actuel » ci-dessus.</p>

        <p>
            <label>
                <input type="checkbox" name="confirm_delete" value="1" form="profile-edit">
                Je confirme la suppression de mon compte.
            </label>
        </p>

        <button type="submit" name="action" value="delete" form="profile-edit" formnovalidate>
            Supprimer définitivement mon compte
        </button>
    </section>
</main>
