<?php // Ouvre la partie PHP de la page.
session_start(); // Récupère les demandes gardées dans la session du navigateur.
require_once __DIR__ . '/../config/database.php'; // Charge la connexion à la base de données.
require_once __DIR__ . '/../services/certificatePdf.php'; // Charge la fonction de génération des PDF.

if (!isset($_SESSION['expertises'])) { // Vérifie si la session contient une liste de demandes.
    $_SESSION['expertises'] = []; // Crée une liste vide si nécessaire.
} // Termine l'initialisation de la liste.

function e($texte) // Déclare une fonction pour protéger les textes affichés.
{ // Ouvre la fonction.
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8'); // Échappe les caractères spéciaux HTML.
} // Termine la fonction.

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mettre_a_jour') { // Vérifie si le formulaire de traitement a été envoyé.
    $id = (int) ($_POST['id'] ?? 0); // Récupère l'identifiant de la demande.
    $statut = $_POST['statut'] ?? ''; // Récupère le statut choisi par l'expert.
    $observations = trim($_POST['observations'] ?? ''); // Récupère le rapport saisi par l'expert.
    $resultat = $_POST['resultat'] ?? ''; // Récupère la conclusion de l'expertise.
    $statutsPossibles = ['Demande reçue', 'Paire reçue', 'Expertise en cours', 'Expertise terminée']; // Liste les statuts autorisés dans le formulaire.
    $resultatsPossibles = ['Authentique', 'Non authentique']; // Liste les conclusions autorisées.

    if ( // Commence la vérification des données du formulaire.
        isset($_SESSION['expertises'][$id]) // Vérifie que cette demande existe dans la session.
        && in_array($statut, $statutsPossibles, true) // Vérifie que le statut est autorisé.
        && in_array($resultat, $resultatsPossibles, true) // Vérifie que la conclusion est autorisée.
        && $observations !== '' // Vérifie que l'expert a écrit un rapport.
    ) { // Continue si toutes les vérifications réussissent.
        $expertise = &$_SESSION['expertises'][$id]; // Récupère la demande afin de modifier ses informations.
        $expertise['statut'] = $statut; // Enregistre le statut dans la session.
        $expertise['observations'] = $observations; // Enregistre le rapport de l'expert.
        $expertise['resultat'] = $resultat; // Enregistre la conclusion.
        $expertise['date_resultat'] = date('d/m/Y'); // Enregistre la date du résultat pour l'affichage.

        $statutsBase = [ // Associe les libellés de la page aux valeurs acceptées par la base.
            'Demande reçue' => 'pending', // Associe la demande reçue au statut pending.
            'Paire reçue' => 'in_progress', // Associe la paire reçue au statut en cours.
            'Expertise en cours' => 'in_progress', // Associe l'expertise en cours au statut en cours.
            'Expertise terminée' => 'completed', // Associe l'expertise terminée au statut terminé.
        ]; // Termine la liste des correspondances.
        $miseAJour = $db->prepare('UPDATE expertise SET status = :status WHERE id = :id'); // Prépare la mise à jour du statut en base.
        $miseAJour->execute(['status' => $statutsBase[$statut], 'id' => $id]); // Met à jour la ligne de cette demande.

        if ($resultat === 'Authentique') { // Génère un certificat uniquement si la paire est authentique.
            $numeroCertificat = 'SS-' . date('Y') . '-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT); // Crée un numéro avec l'année et l'identifiant.
            $expertise['numero_certificat'] = $numeroCertificat; // Garde le numéro pour les autres pages.

            $verifier = $db->prepare( // Prépare la recherche d'un certificat déjà créé.
                'SELECT id, pdf_path FROM certificates WHERE certificate_number = :number LIMIT 1'
            ); // Termine la requête de recherche.
            $verifier->execute(['number' => $numeroCertificat]); // Cherche ce numéro dans la table certificates.
            $certificatEnBase = $verifier->fetch(); // Récupère le certificat s'il existe.

            $nomPdf = $numeroCertificat . '.pdf'; // Crée le nom du fichier à partir du numéro.
            $cheminFichierPdf = __DIR__ . '/../public/certificates/' . $nomPdf; // Définit l'emplacement du fichier sur le serveur.
            $cheminPdfEnBase = '../public/certificates/' . $nomPdf; // Définit le chemin qui sera enregistré dans la base.

            if ($certificatEnBase === false || $certificatEnBase['pdf_path'] === '' || !is_file($cheminFichierPdf)) { // Regénère le PDF s'il manque ou si son chemin est vide.
                createCertificatePdf($cheminFichierPdf, [ // Crée un PDF avec les informations de l'expertise.
                    'Numero : ' . $numeroCertificat, // Ajoute le numéro du certificat au PDF.
                    'Marque : ' . $expertise['marque'], // Ajoute la marque de la paire au PDF.
                    'Modele : ' . $expertise['modele'], // Ajoute le modèle de la paire au PDF.
                    'Pointure : ' . $expertise['pointure'], // Ajoute la pointure au PDF.
                    'Conclusion : Authentique', // Ajoute la conclusion au PDF.
                    'Date : ' . $expertise['date_resultat'], // Ajoute la date du résultat au PDF.
                ]); // Termine la génération du PDF.

                if ($certificatEnBase === false) { // Vérifie si le certificat n'existe pas encore en base.
                    $inserer = $db->prepare( // Prépare l'ajout du certificat.
                        'INSERT INTO certificates (pdf_path, certificate_number)
                         VALUES (:pdf_path, :number)'
                    ); // Termine la requête d'insertion.
                    $inserer->execute(['pdf_path' => $cheminPdfEnBase, 'number' => $numeroCertificat]); // Enregistre le chemin et le numéro du PDF.
                } else { // Met à jour la ligne si le certificat existe déjà.
                    $mettreAJour = $db->prepare('UPDATE certificates SET pdf_path = :path WHERE id = :id'); // Prépare la mise à jour du chemin du PDF.
                    $mettreAJour->execute(['path' => $cheminPdfEnBase, 'id' => $certificatEnBase['id']]); // Enregistre le nouveau chemin.
                } // Termine l'ajout ou la mise à jour du certificat.
            } // Termine la vérification et la création du PDF.
        } else { // Traite le cas où l'expertise conclut que la paire n'est pas authentique.
            $expertise['numero_certificat'] = ''; // Retire le numéro de certificat éventuel.
            $_SESSION['message'] = 'Le résultat non authentique a été enregistré. Vérifiez le message avant son envoi au client.'; // Prépare une information pour la page suivante.
            header('Location: nogood.php?id=' . $id); // Ouvre la page où le message destiné au client peut être vérifié.
            exit; // Arrête le script après la redirection.
        } // Termine le traitement du résultat.

        $_SESSION['message'] = 'Le rapport et le résultat de l’expertise ont été enregistrés.'; // Prépare la confirmation de mise à jour.
    } else { // Traite les données invalides ou incomplètes.
        $_SESSION['message'] = 'Choisissez un statut, un résultat et saisissez les observations.'; // Explique ce qui doit être complété.
    } // Termine la vérification du formulaire.

    header('Location: validation.php'); // Recharge la page de suivi après le traitement.
    exit; // Arrête le script après la redirection.
} // Termine le traitement du formulaire de l'expert.

$message = $_SESSION['message'] ?? ''; // Récupère un message temporaire à afficher.
unset($_SESSION['message']); // Supprime le message après sa récupération.
$expertises = $_SESSION['expertises']; // Récupère la liste des demandes gardées dans la session.
?>
<!DOCTYPE html> <!-- Indique au navigateur que la page utilise HTML5. -->
<html lang="fr"> <!-- Définit le français comme langue de la page. -->
<head> <!-- Commence les informations de la page. -->
    <meta charset="UTF-8"> <!-- Permet d'afficher correctement les accents. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- Adapte la page aux téléphones et tablettes. -->
    <title>Suivi et traitement des demandes</title> <!-- Définit le titre de l'onglet. -->
</head> <!-- Termine les informations de la page. -->
<body> <!-- Commence le contenu visible de la page. -->
    <?php
    $sitePublicPath = '../public/';
    require __DIR__ . '/../views/layouts/header.php';
    ?>
    <h1>Suivi et traitement des demandes</h1> <!-- Affiche le titre de la page. -->

    <?php if ($message !== ''): ?> <!-- Vérifie si un message doit être affiché. -->
        <p><?= e($message) ?></p> <!-- Affiche le message de façon sécurisée. -->
    <?php endif; ?> <!-- Termine l'affichage du message. -->

    <p><a href="certificatgen.php">Demander une expertise</a></p> <!-- Renvoie au formulaire de demande. -->

    <?php if (count($expertises) === 0): ?> <!-- Vérifie si aucune demande n'est présente dans la session. -->
        <p>Aucune demande pour le moment.</p> <!-- Affiche un message si la liste est vide. -->
    <?php else: ?> <!-- Affiche la liste quand au moins une demande existe. -->
        <?php foreach ($expertises as $expertise): ?> <!-- Parcourt les demandes une par une. -->
            <section> <!-- Regroupe les informations d'une demande. -->
                <h2>Demande n°<?= e($expertise['id']) ?> — <?= e($expertise['marque']) ?> <?= e($expertise['modele']) ?></h2> <!-- Affiche le numéro, la marque et le modèle. -->
                <p>Pointure : <?= e($expertise['pointure']) ?></p> <!-- Affiche la pointure demandée. -->
                <p>Informations : <?= e($expertise['description'] ?: 'Aucune') ?></p> <!-- Affiche les détails ou indique qu'il n'y en a pas. -->
                <p>Statut : <?= e($expertise['statut']) ?></p> <!-- Affiche l'étape actuelle de la demande. -->

                <?php if ($expertise['resultat'] !== ''): ?> <!-- Vérifie si l'expertise a déjà un résultat. -->
                    <p>Résultat : <?= e($expertise['resultat']) ?></p> <!-- Affiche la conclusion enregistrée. -->
                    <p>Rapport : <?= e($expertise['observations']) ?></p> <!-- Affiche les observations de l'expert. -->
                    <p>Date du résultat : <?= e($expertise['date_resultat']) ?></p> <!-- Affiche la date de la conclusion. -->
                <?php endif; ?> <!-- Termine l'affichage du résultat existant. -->

                <h3>Traitement par l’expert</h3> <!-- Affiche le titre du formulaire de traitement. -->
                <form method="post" action="validation.php"> <!-- Envoie le traitement à cette même page. -->
                    <input type="hidden" name="action" value="mettre_a_jour"> <!-- Indique au PHP qu'il faut mettre à jour la demande. -->
                    <input type="hidden" name="id" value="<?= e($expertise['id']) ?>"> <!-- Transmet l'identifiant de la demande. -->
                    <p><label>Statut : <select name="statut" required> <!-- Affiche le menu pour choisir un statut. -->
                        <?php foreach (['Demande reçue', 'Paire reçue', 'Expertise en cours', 'Expertise terminée'] as $statutPossible): ?> <!-- Parcourt les statuts proposés. -->
                            <option value="<?= e($statutPossible) ?>" <?= $expertise['statut'] === $statutPossible ? 'selected' : '' ?>><?= e($statutPossible) ?></option> <!-- Affiche le statut et sélectionne celui déjà enregistré. -->
                        <?php endforeach; ?> <!-- Termine la liste des statuts. -->
                    </select></label></p> <!-- Termine le menu des statuts. -->
                    <p><label>Résultat : <select name="resultat" required> <!-- Affiche le menu pour choisir la conclusion. -->
                        <option value="Authentique" <?= $expertise['resultat'] === 'Authentique' ? 'selected' : '' ?>>Authentique</option> <!-- Propose la conclusion authentique. -->
                        <option value="Non authentique" <?= $expertise['resultat'] === 'Non authentique' ? 'selected' : '' ?>>Non authentique</option> <!-- Propose la conclusion non authentique. -->
                    </select></label></p> <!-- Termine le menu des résultats. -->
                    <p><label>Observations de l’expert :<br><textarea name="observations" rows="4" cols="40" required><?= e($expertise['observations']) ?></textarea></label></p> <!-- Demande le rapport écrit de l'expert. -->
                    <button type="submit">Enregistrer le rapport</button> <!-- Envoie les choix et observations. -->
                </form> <!-- Termine le formulaire de traitement. -->

                <?php if ($expertise['numero_certificat'] !== ''): ?> <!-- Vérifie si un certificat a été créé pour cette demande. -->
                    <p><a href="certificataut.php?id=<?= e($expertise['id']) ?>">Consulter le certificat d’authenticité</a></p> <!-- Ouvre la page du certificat. -->
                <?php endif; ?> <!-- Termine l'affichage conditionnel du lien. -->
            </section> <!-- Termine le bloc de la demande. -->
            <hr> <!-- Sépare cette demande de la suivante. -->
        <?php endforeach; ?> <!-- Termine le parcours des demandes. -->
    <?php endif; ?> <!-- Termine l'affichage de la liste. -->
</body> <!-- Termine le contenu visible de la page. -->
</html> <!-- Termine le document HTML. -->
