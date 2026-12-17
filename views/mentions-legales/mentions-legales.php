
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mentions légales - StarSneakers</title>

    <link rel="stylesheet" href="style/commun.css">
    <link rel="stylesheet" href="style/mention-legales.css">
</head>

<body class="page-mentions">

    <?php require __DIR__ . '/../layouts/header.php'; ?>

    <main class="mentions-legales">

        <!-- TITRE -->

        <div class="titre-mentions">

            <h1>Mentions légales</h1>

            <p>Transparence et informations juridiques</p>

            <div class="trait-blanc"></div>

        </div>


        <div class="grille-legale">

            <!-- INFORMATIONS GÉNÉRALES -->

            <section class="carte-legale">

                <h2>Informations générales</h2>

                <details>

                    <summary>Éditeur du site</summary>

                    <div class="texte-legal">

                        <p>Nom du site : StarSneakers</p>

                        <p>Éditeur : Équipe StarSneakers</p>

                        <p>
                            Site réalisé dans le cadre
                            d'un projet pédagogique.
                        </p>

                    </div>

                </details>

                <details>

                    <summary>Conditions générales de vente</summary>

                    <div class="texte-legal">

                        <p>
                            StarSneakers est spécialisé dans
                            la vente de sneakers dédicacées.
                        </p>

                        <p>
                            Les conditions de vente et les
                            modalités de paiement devront être
                            précisées avant toute vente réelle.
                        </p>

                    </div>

                </details>

            </section>


            <!-- CONFIDENTIALITÉ -->

            <section class="carte-legale">

                <h2>Confidentialité</h2>

                <details>

                    <summary>Données personnelles</summary>

                    <div class="texte-legal">

                        <p>
                            Les données personnelles peuvent être
                            collectées lors de la création d'un compte,
                            d'une demande de contact ou d'expertise.
                        </p>

                        <p>
                            Leur traitement doit respecter
                            le Règlement général sur la
                            protection des données (RGPD).
                        </p>

                        <p>
                            Les utilisateurs disposent notamment
                            de droits d'accès, de rectification
                            et de suppression de leurs données.
                        </p>

                    </div>

                </details>

                <details>

                    <summary>Cookies</summary>

                    <div class="texte-legal">

                        <p>
                            Le site peut utiliser des cookies
                            nécessaires à son fonctionnement.
                        </p>

                        <p>
                            Les cookies nécessitant un consentement
                            sont soumis à l'accord de l'utilisateur.
                        </p>

                    </div>

                </details>

            </section>


            <!-- AUTHENTIFICATION -->

            <section class="carte-legale">

                <h2>Authentification</h2>

                <details>

                    <summary>Service d'expertise</summary>

                    <div class="texte-legal">

                        <p>
                            Notre service d'expertise permet
                            d'examiner les sneakers et leurs
                            dédicaces.
                        </p>

                        <p>
                            Aucun paiement n'est demandé
                            à l'avance.
                        </p>

                        <p>
                            Le paiement s'effectue sur place,
                            uniquement si l'authenticité
                            est confirmée.
                        </p>

                        <p>
                            Dans le cas contraire,
                            aucun paiement n'est demandé.
                        </p>

                    </div>

                </details>

                <details>

                    <summary>Certificat d'authenticité</summary>

                    <div class="texte-legal">

                        <p>
                            Un certificat d'authenticité
                            peut être délivré lorsqu'une paire
                            est reconnue comme authentique
                            à l'issue de l'expertise.
                        </p>

                    </div>

                </details>

            </section>


            <!-- ACHATS ET SERVICES -->

            <section class="carte-legale">

                <h2>Achats et services</h2>

                <details>

                    <summary>Remise des produits</summary>

                    <div class="texte-legal">

                        <p>
                            Les modalités de remise des produits
                            sont communiquées au client
                            lors de son achat.
                        </p>

                    </div>

                </details>

                <details>

                    <summary>Retours et remboursements</summary>

                    <div class="texte-legal">

                        <p>
                            Les conditions de retour et de
                            remboursement doivent respecter
                            la législation applicable.
                        </p>

                        <p>
                            Les garanties légales et le droit
                            de rétractation, lorsqu'il s'applique,
                            restent préservés.
                        </p>

                    </div>

                </details>

            </section>

        </div>


        <!-- CONTACT -->

        <section class="contact-legal">

            <p>Besoin d'informations complémentaires ?</p>

            <a href="?page=contact" class="bouton-contact">
                Nous contacter →
            </a>

        </section>

    </main>

    <?php require __DIR__ . '/../layouts/footer.php'; ?>

</body>

</html>
