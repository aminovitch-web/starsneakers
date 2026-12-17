<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<link rel="stylesheet" href="style/profile.css?v=1">
<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="profile-page" aria-labelledby="profile-title">
    <header class="profile-heading">
        <p class="profile-eyebrow">Espace personnel</p>
        <h1 id="profile-title">Mon compte</h1>
        <p>Gérez vos coordonnées et la sécurité de votre compte.</p>
    </header>

    <?php if ($successMessage !== ''): ?>
        <p class="profile-message profile-success" role="status" aria-live="polite"><?= $escape($successMessage) ?></p>
    <?php endif; ?>

    <?php if ($errorMessage !== ''): ?>
        <p class="profile-message profile-error" role="alert"><?= $escape($errorMessage) ?></p>
    <?php endif; ?>

    <?php if ($confirmationToken !== null): ?>
        <section class="profile-email-notice" aria-labelledby="email-confirmation-title">
            <div>
                <p class="profile-eyebrow">Confirmation requise</p>
                <h2 id="email-confirmation-title">Confirmez votre nouvelle adresse</h2>
                <p>Nouvelle adresse : <strong><?= $escape($pendingEmail['new_email']) ?></strong></p>
            </div>
            <form method="POST" action="<?= $escape(($siteBasePath ?? '') . '/mon-compte') ?>">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <input type="hidden" name="action" value="confirm_email">
                <input type="hidden" name="email_token" value="<?= $escape($confirmationToken) ?>">
                <button type="submit">Confirmer l’adresse e-mail</button>
            </form>
        </section>
    <?php elseif ($pendingEmail !== null): ?>
        <p class="profile-message profile-email-notice" role="status">
            Un lien de confirmation a été envoyé à <strong><?= $escape($pendingEmail['new_email']) ?></strong>.
            Ouvrez-le dans ce navigateur en restant connecté.
        </p>
    <?php endif; ?>

    <form id="profile-edit" class="profile-form" method="POST" action="<?= $escape(($siteBasePath ?? '') . '/mon-compte') ?>">
        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">

        <section class="profile-card" aria-labelledby="profile-details-title">
            <div class="profile-card-heading">
                <span class="profile-card-number" aria-hidden="true">01</span>
                <div>
                    <h2 id="profile-details-title">Informations personnelles</h2>
                    <p>Ces informations servent à identifier votre compte.</p>
                </div>
            </div>

            <div class="profile-fields">
                <p class="profile-field">
                    <label for="profile-first-name">Prénom</label>
                    <input type="text" id="profile-first-name" name="first_name" autocomplete="given-name"
                           value="<?= $escape($firstName) ?>" maxlength="100" required>
                </p>

                <p class="profile-field">
                    <label for="profile-last-name">Nom</label>
                    <input type="text" id="profile-last-name" name="last_name" autocomplete="family-name"
                           value="<?= $escape($lastName) ?>" maxlength="100" required>
                </p>

                <p class="profile-field profile-field-full">
                    <label for="profile-email">Adresse e-mail</label>
                    <input type="email" id="profile-email" name="email" autocomplete="email"
                           value="<?= $escape($email) ?>" maxlength="254" required>
                    <span>Une nouvelle adresse devra être confirmée par e-mail.</span>
                </p>
            </div>
        </section>

        <section class="profile-card" aria-labelledby="profile-password-title">
            <div class="profile-card-heading">
                <span class="profile-card-number" aria-hidden="true">02</span>
                <div>
                    <h2 id="profile-password-title">Sécurité</h2>
                    <p>Gardez votre mot de passe à jour pour protéger votre compte.</p>
                </div>
            </div>

            <fieldset class="profile-password-fields">
                <legend>Changer mon mot de passe <span>(facultatif)</span></legend>
                <div class="profile-fields">
                    <p class="profile-field">
                        <label for="password-new">Nouveau mot de passe</label>
                        <input type="password" id="password-new" name="new_password" autocomplete="new-password"
                               aria-describedby="password-requirements" minlength="12">
                        <span id="password-requirements">Au moins 12 caractères, sans espaces.</span>
                    </p>

                    <p class="profile-field">
                        <label for="password-confirm">Confirmer le nouveau mot de passe</label>
                        <input type="password" id="password-confirm" name="confirm_password"
                               autocomplete="new-password" minlength="12">
                    </p>
                </div>
            </fieldset>

            <p class="profile-field profile-current-password">
                <label for="profile-password">Mot de passe actuel <span>(requis pour enregistrer)</span></label>
                <input type="password" id="profile-password" name="current_password"
                       autocomplete="current-password" required>
            </p>

            <div class="profile-form-actions">
                <button type="submit" name="action" value="update">Enregistrer les modifications</button>
            </div>
        </section>
    </form>

    <section class="profile-danger-zone" aria-labelledby="delete-account-heading">
        <div>
            <p class="profile-eyebrow">Zone sensible</p>
            <h2 id="delete-account-heading">Supprimer mon compte</h2>
            <p>La suppression est définitive. Votre mot de passe actuel sera demandé.</p>
        </div>
        <div class="profile-danger-actions">
            <label for="confirm-delete">
                <input id="confirm-delete" type="checkbox" name="confirm_delete" value="1" form="profile-edit">
                Je confirme la suppression de mon compte.
            </label>
            <button type="submit" name="action" value="delete" form="profile-edit" formnovalidate>
                Supprimer mon compte
            </button>
        </div>
    </section>
</main>
