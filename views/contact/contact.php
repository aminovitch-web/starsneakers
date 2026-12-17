
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Contact - StarSneakers</title>

    <link rel="stylesheet" href="style/commun.css">
    <link rel="stylesheet" href="style/contact.css">
</head>

<body class="page-contact">

    <?php require __DIR__ . '/../layouts/header.php'; ?>

    <main class="contact">

        <!-- TITRE -->

        <section class="titre-contact">

            <h1>Contactez-nous</h1>

            <p>
                Une passion commune, une équipe à votre écoute.
            </p>

            <div class="trait-blanc"></div>

        </section>


        <?php if ($successMessage !== ''): ?>
            <p class="contact-feedback contact-success" role="status">
                <?= htmlspecialchars($successMessage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                <?php if ($contactIdentityLocked): ?>
                    <a href="?page=messagerie">Consulter mes demandes</a>
                <?php endif; ?>
            </p>
        <?php endif; ?>
        <?php if ($errorMessage !== ''): ?>
            <p class="contact-feedback contact-error" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        <?php endif; ?>

        <div class="conteneur-contact">

            <!-- PARTIE GAUCHE -->

            <section class="informations-contact">

                <img
                    src="images/sneakers/rodrigue-beaubois.webp"
                    alt="Sneaker de Rodrigue Beaubois"
                    class="image-contact"
                >

                <div class="texte-contact">

                    <h2>Parlons sneakers.</h2>

                    <div class="petit-trait"></div>

                    <p>
                        Que vous soyez passionné ou collectionneur,
                        notre équipe est là pour répondre à vos questions.
                    </p>

                    <p>
                        Une question sur une paire, une commande
                        ou une demande d'expertise ?
                        N'hésitez pas à nous contacter.
                    </p>

                    <div class="services-contact">

                        <div class="service-contact">

                            <svg width="20" height="20"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5">

                                <rect x="3" y="5"
                                    width="18" height="14" rx="2"/>

                                <path d="M3 7l9 6 9-6"/>

                            </svg>

                            <span>Service client StarSneakers</span>

                        </div>

                        <div class="service-contact">

                            <svg width="20" height="20"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5">

                                <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/>

                                <path d="M9 12l2 2 4-4"/>

                            </svg>

                            <span>Expertise et authenticité</span>

                        </div>

                    </div>

                </div>

            </section>


            <!-- FORMULAIRE À DROITE -->

            <section class="formulaire-contact">

                <h2>Écrivez-nous</h2>

                <form action="<?= htmlspecialchars(($siteBasePath ?? '') . '/contact', ENT_QUOTES, 'UTF-8') ?>" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

                    <div class="ligne-formulaire">

                        <div class="champ">

                            <label for="nom">Nom</label>

                            <input
                                type="text"
                                id="nom"
                                name="nom"
                                placeholder="Votre nom"
                                value="<?= htmlspecialchars($contactData['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                <?= $contactIdentityLocked ? 'readonly' : '' ?>
                                required
                            >

                        </div>

                        <div class="champ">

                            <label for="prenom">Prénom</label>

                            <input
                                type="text"
                                id="prenom"
                                name="prenom"
                                placeholder="Votre prénom"
                                value="<?= htmlspecialchars($contactData['prenom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                                <?= $contactIdentityLocked ? 'readonly' : '' ?>
                                required
                            >

                        </div>

                    </div>


                    <div class="champ">

                        <label for="email">Adresse e-mail</label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="Votre adresse e-mail"
                            value="<?= htmlspecialchars($contactData['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                            <?= $contactIdentityLocked ? 'readonly' : '' ?>
                            required
                        >

                    </div>


                    <div class="champ">

                        <label for="sujet">Sujet</label>

                        <select id="sujet" name="sujet" required>

                            <option value="">
                                Sélectionnez un sujet
                            </option>

                            <option value="commande" <?= $contactData['sujet'] === 'commande' ? 'selected' : '' ?>>
                                Ma commande
                            </option>

                            <option value="sneakers" <?= $contactData['sujet'] === 'sneakers' ? 'selected' : '' ?>>
                                Informations sur une paire
                            </option>

                            <option value="expertise" <?= $contactData['sujet'] === 'expertise' ? 'selected' : '' ?>>
                                Expertise et authentification
                            </option>

                            <option value="certificat" <?= $contactData['sujet'] === 'certificat' ? 'selected' : '' ?>>
                                Certificat d'authenticité
                            </option>

                            <option value="remboursement" <?= $contactData['sujet'] === 'remboursement' ? 'selected' : '' ?>>
                                Retour et remboursement
                            </option>

                            <option value="autre" <?= $contactData['sujet'] === 'autre' ? 'selected' : '' ?>>
                                Autre demande
                            </option>

                        </select>

                    </div>


                    <div class="champ">

                        <label for="message">Votre message</label>

                        <textarea
                            id="message"
                            name="message"
                            placeholder="Écrivez votre message..."
                            rows="5"
                            required
                        ><?= htmlspecialchars($contactData['message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>

                    </div>


                    <div class="confidentialite-contact">

                        <input
                            type="checkbox"
                            id="confidentialite"
                            name="confidentialite"
                            value="1"
                            required
                        >

                        <label for="confidentialite">

                            J'ai pris connaissance des informations
                            relatives à la protection des données
                            dans les

                            <a href="?page=legalnotice">
                                mentions légales.
                            </a>

                        </label>

                    </div>


                    <button type="submit" class="bouton-envoyer">

                        Envoyer le message →

                    </button>

                </form>

            </section>

        </div>

    </main>

    <?php require __DIR__ . '/../layouts/footer.php'; ?>

</body>

</html>
