<?php
session_start(); // Démarre la session pour garder les demandes pendant la navigation.


require_once __DIR__ . '/../config/database.php';// Charge la configuration de la base de données.
require_once __DIR__ . '/../services/certificatePdf.php'; // Charge le générateur PDF des certificats.

if (!isset($_SESSION['expertises'])) { // Vérifie si cette session contient déjà des demandes.
    $_SESSION['expertises'] = []; // Crée une liste vide lors de la première visite.
}

function e($texte) { // Crée une fonction pour protéger les textes affichés dans le HTML.
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8'); // Échappe les caractères HTML spéciaux.
}

$message = $_SESSION['message'] ?? ''; // Récupère le message laissé par l'action précédente, s'il existe.
unset($_SESSION['message']); // Supprime le message de la session pour ne l'afficher qu'une seule fois.

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Traite les actions uniquement après l'envoi d'un formulaire.
    $action = $_POST['action'] ?? ''; // Lit l'action envoyée, ou une chaîne vide si elle manque.

    if ($action === 'demander') { // Vérifie si le formulaire de demande a été envoyé.
        $marque = trim($_POST['marque'] ?? ''); // Lit et nettoie la marque saisie.
        $modele = trim($_POST['modele'] ?? ''); // Lit et nettoie le modèle saisi.
        $pointure = trim($_POST['pointure'] ?? ''); // Lit et nettoie la pointure saisie.
        $description = trim($_POST['description'] ?? ''); // Lit et nettoie les détails facultatifs.

        if ($marque !== '' && $modele !== '' && $pointure !== '') { // Les trois champs principaux sont obligatoires.
            $requete = $db->prepare(
                'INSERT INTO expertise (brand, model, size, description, status)
                 VALUES (:brand, :model, :size, :description, :status)'
            ); // Prépare une insertion sécurisée dans la table expertise.
            $requete->execute([
                'brand' => $marque,
                'model' => $modele,
                'size' => $pointure,
                'description' => $description,
                'status' => 'pending',
            ]); // Enregistre les valeurs du formulaire dans la base.

            $id = (int) $db->lastInsertId(); // Récupère l'identifiant généré par MySQL.
            $_SESSION['expertises'][$id] = [ // Enregistre la demande dans la session du navigateur.
                'id' => $id, // Garde le numéro de la demande.
                'marque' => $marque, // Garde la marque de la paire.
                'modele' => $modele, // Garde le modèle de la paire.
                'pointure' => $pointure, // Garde la pointure de la paire.
                'description' => $description, // Garde les informations fournies par le client.
                'statut' => 'Demande reçue', // Affiche le statut initial correspondant à pending en base.
                'observations' => '', // Prépare les observations que l'expert écrira plus tard.
                'resultat' => '', // Prépare la conclusion qui sera enregistrée après examen.
                'date_resultat' => '', // Prépare la date de la conclusion.
                'numero_certificat' => '', // Aucun certificat n'existe avant une conclusion authentique.
            ]; // Termine l'enregistrement de la nouvelle demande.
            $message = 'La demande d’expertise a été enregistrée.'; // Informe le client que sa demande existe.
        } else { // Ce bloc s'exécute si un champ obligatoire est manquant.
            $message = 'La marque, le modèle et la pointure sont obligatoires.'; // Explique comment corriger le formulaire.
        } // Termine la vérification des champs obligatoires.
    } // Termine le traitement de la demande d'expertise.

    if ($action === 'mettre_a_jour') { // Vérifie si un expert a envoyé le formulaire de traitement.
        $id = (int) ($_POST['id'] ?? 0); // Convertit le numéro de demande en entier.
        $statut = $_POST['statut'] ?? ''; // Lit l'étape de traitement choisie.
        $observations = trim($_POST['observations'] ?? ''); // Lit et nettoie le rapport d'expertise.
        $resultat = $_POST['resultat'] ?? ''; // Lit la conclusion choisie par l'expert.
        $statutsPossibles = ['Demande reçue', 'Paire reçue', 'Expertise en cours', 'Expertise terminée']; // Liste les étapes autorisées.
        $resultatsPossibles = ['Authentique', 'Non authentique']; // Liste les conclusions possibles.

        if (isset($_SESSION['expertises'][$id]) && in_array($statut, $statutsPossibles, true) && in_array($resultat, $resultatsPossibles, true) && $observations !== '') { // Vérifie la demande et les valeurs du formulaire.
            $_SESSION['expertises'][$id]['statut'] = $statut; // Enregistre l'étape actuelle.
            $_SESSION['expertises'][$id]['observations'] = $observations; // Enregistre le rapport de l'expert.
            $_SESSION['expertises'][$id]['resultat'] = $resultat; // Enregistre la conclusion de l'examen.
            $_SESSION['expertises'][$id]['date_resultat'] = date('d/m/Y'); // Enregistre la date de la conclusion.

            if ($resultat === 'Authentique') { // Un certificat est créé uniquement pour une paire authentique.
                $_SESSION['expertises'][$id]['numero_certificat'] = 'SS-' . date('Y') . '-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT); // Crée un numéro lisible et unique dans cette session.
                $numeroCertificat = $_SESSION['expertises'][$id]['numero_certificat'];

                $verifierCertificat = $db->prepare(
                    'SELECT id, pdf_path FROM certificates WHERE certificate_number = :certificate_number LIMIT 1'
                ); // Évite de créer plusieurs lignes pour le même certificat.
                $verifierCertificat->execute(['certificate_number' => $numeroCertificat]);
                $certificatEnBase = $verifierCertificat->fetch();

                $nomPdf = $numeroCertificat . '.pdf';
                $cheminFichierPdf = __DIR__ . '/../public/certificates/' . $nomPdf;
                $cheminPdfEnBase = '../public/certificates/' . $nomPdf;

                if ($certificatEnBase === false || $certificatEnBase['pdf_path'] === '' || !is_file($cheminFichierPdf)) {
                    createCertificatePdf($cheminFichierPdf, [
                        'Numero : ' . $numeroCertificat,
                        'Marque : ' . $_SESSION['expertises'][$id]['marque'],
                        'Modele : ' . $_SESSION['expertises'][$id]['modele'],
                        'Pointure : ' . $_SESSION['expertises'][$id]['pointure'],
                        'Conclusion : Authentique',
                        'Date : ' . $_SESSION['expertises'][$id]['date_resultat'],
                    ]);

                    if ($certificatEnBase === false) {
                        $insererCertificat = $db->prepare(
                            'INSERT INTO certificates (pdf_path, certificate_number)
                             VALUES (:pdf_path, :certificate_number)'
                        ); // accepted et date utilisent leurs valeurs par défaut dans la table.
                        $insererCertificat->execute([
                            'pdf_path' => $cheminPdfEnBase,
                            'certificate_number' => $numeroCertificat,
                        ]);
                    } else {
                        $mettreAJourCertificat = $db->prepare(
                            'UPDATE certificates SET pdf_path = :pdf_path WHERE id = :id'
                        );
                        $mettreAJourCertificat->execute([
                            'pdf_path' => $cheminPdfEnBase,
                            'id' => $certificatEnBase['id'],
                        ]);
                    }
                }
            } else { // Ce bloc s'exécute si la paire n'est pas authentique.
                $_SESSION['expertises'][$id]['numero_certificat'] = ''; // Retire un ancien certificat si la conclusion a changé.
            } // Termine la création conditionnelle du certificat.

            $message = 'Le rapport et le résultat de l’expertise ont été enregistrés.'; // Confirme la mise à jour.
        } else { // Ce bloc s'exécute si des données sont manquantes ou invalides.
            $message = 'Choisissez un statut, un résultat et saisissez les observations.'; // Explique les champs à compléter.
        } // Termine la validation de la mise à jour.
    } // Termine le traitement du rapport d'expertise.

    $_SESSION['message'] = $message; // Garde le message le temps que la page soit rechargée.
    header('Location: certificatgen.php'); // Recharge la page pour éviter de renvoyer le formulaire en actualisant.
    exit; // Arrête le script après la redirection.
} // Termine le traitement des formulaires.

$expertises = $_SESSION['expertises']; // Copie la liste pour l'utiliser dans l'affichage HTML.
?>
<!DOCTYPE html> <!-- Indique au navigateur que la page utilise HTML5. -->
<html lang="fr"> <!-- Définit le français comme langue de la page. -->
<head> <!-- Contient les informations de la page. -->
    <meta charset="UTF-8"> <!-- Permet d'afficher correctement les accents. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- Adapte la page à la largeur de l'écran. -->
    <title>Expertise et certificat</title> <!-- Définit le titre de l'onglet. -->
</head> <!-- Termine les informations de la page. -->
<body> <!-- Commence le contenu visible. -->
    <h1>Service Sneaker Check</h1> <!-- Présente le service d'expertise. -->
    <p>Une expertise nécessite l’envoi physique de la paire. Le résultat est enregistré après son examen.</p> <!-- Explique le parcours décrit dans le document fonctionnel. -->

    <?php if ($message !== ''): ?> <!-- Affiche un message uniquement lorsqu'il existe. -->
        <p><?= e($message) ?></p> <!-- Affiche le message en échappant le HTML. -->
    <?php endif; ?> <!-- Termine l'affichage conditionnel du message. -->

    <h2>Demander une expertise</h2> <!-- Titre du formulaire client. -->
    <form method="post" action="certificatgen.php"> <!-- Envoie les champs à cette même page en POST. -->
        <input type="hidden" name="action" value="demander"> <!-- Indique au PHP qu'il faut créer une demande. -->
        <p><label for="marque">Marque :</label> <input id="marque" name="marque" required></p> <!-- Demande la marque de la sneaker. -->
        <p><label for="modele">Modèle :</label> <input id="modele" name="modele" required></p> <!-- Demande le modèle de la sneaker. -->
        <p><label for="pointure">Pointure :</label> <input id="pointure" name="pointure" required></p> <!-- Demande la pointure de la sneaker. -->
        <p><label for="description">Informations fournies :</label><br><textarea id="description" name="description" rows="4" cols="40"></textarea></p> <!-- Permet au client d'ajouter des détails utiles. -->
        <button type="submit">Envoyer la demande</button> <!-- Envoie la demande au script PHP. -->
    </form> <!-- Termine le formulaire client. -->

    <h2>Suivi et traitement des demandes</h2> <!-- Titre de la liste de suivi et de l'espace de traitement simplifié. -->
    <?php if (count($expertises) === 0): ?> <!-- Vérifie si aucune demande n'a encore été créée. -->
        <p>Aucune demande pour le moment.</p> <!-- Affiche un texte lorsque la liste est vide. -->
    <?php else: ?> <!-- Affiche les demandes lorsqu'il y en a. -->
        <?php foreach ($expertises as $expertise): ?> <!-- Parcourt les demandes une par une. -->
            <section> <!-- Regroupe les informations d'une demande. -->
                <h3>Demande n°<?= e($expertise['id']) ?> — <?= e($expertise['marque']) ?> <?= e($expertise['modele']) ?></h3> <!-- Affiche le numéro et le nom de la paire. -->
                <p>Pointure : <?= e($expertise['pointure']) ?></p> <!-- Affiche la pointure reçue. -->
                <p>Informations : <?= e($expertise['description'] ?: 'Aucune') ?></p> <!-- Affiche les informations données par le client. -->
                <p>Statut : <?= e($expertise['statut']) ?></p> <!-- Affiche l'étape actuelle de l'expertise. -->

                <?php if ($expertise['resultat'] !== ''): ?> <!-- Vérifie si l'expert a déjà enregistré sa conclusion. -->
                    <p>Résultat : <?= e($expertise['resultat']) ?></p> <!-- Affiche la conclusion enregistrée. -->
                    <p>Rapport : <?= e($expertise['observations']) ?></p> <!-- Affiche les observations de l'expert. -->
                    <p>Date du résultat : <?= e($expertise['date_resultat']) ?></p> <!-- Affiche la date de la conclusion. -->
                <?php endif; ?> <!-- Termine l'affichage des détails du résultat. -->

                <h4>Traitement par l’expert</h4> <!-- Titre du formulaire que l'expert utilise après l'examen physique. -->
                <form method="post" action="certificatgen.php"> <!-- Envoie le rapport à la même page. -->
                    <input type="hidden" name="action" value="mettre_a_jour"> <!-- Indique au PHP qu'il faut mettre à jour l'expertise. -->
                    <input type="hidden" name="id" value="<?= e($expertise['id']) ?>"> <!-- Identifie la demande à mettre à jour. -->
                    <p><label>Statut : <select name="statut" required> <!-- Permet de choisir l'étape de traitement. -->
                        <?php foreach (['Demande reçue', 'Paire reçue', 'Expertise en cours', 'Expertise terminée'] as $statutPossible): ?> <!-- Parcourt les étapes autorisées. -->
                            <option value="<?= e($statutPossible) ?>" <?= $expertise['statut'] === $statutPossible ? 'selected' : '' ?>><?= e($statutPossible) ?></option> <!-- Affiche une étape et sélectionne l'étape actuelle. -->
                        <?php endforeach; ?> <!-- Termine la liste des étapes. -->
                    </select></label></p> <!-- Termine le choix du statut. -->
                    <p><label>Résultat : <select name="resultat" required> <!-- Permet à l'expert de saisir une conclusion. -->
                        <option value="Authentique" <?= $expertise['resultat'] === 'Authentique' ? 'selected' : '' ?>>Authentique</option> <!-- Choisit la conclusion authentique. -->
                        <option value="Non authentique" <?= $expertise['resultat'] === 'Non authentique' ? 'selected' : '' ?>>Non authentique</option> <!-- Choisit la conclusion non authentique. -->
                    </select></label></p> <!-- Termine le choix du résultat. -->
                    <p><label>Observations de l’expert :<br><textarea name="observations" rows="4" cols="40" required><?= e($expertise['observations']) ?></textarea></label></p> <!-- Demande le rapport écrit de l'examen. -->
                    <button type="submit">Enregistrer le rapport</button> <!-- Enregistre statut, observations et résultat. -->
                </form> <!-- Termine le formulaire expert. -->

                <?php if ($expertise['numero_certificat'] !== ''): ?> <!-- Un certificat n'est proposé qu'après un résultat authentique. -->
                    <p><a href="certificataut.php?id=<?= e($expertise['id']) ?>">Consulter le certificat d’authenticité</a></p> <!-- Ouvre la page séparée qui contient uniquement le certificat. -->
                <?php endif; ?> <!-- Termine l'affichage conditionnel du certificat. -->
            </section> <!-- Termine le bloc de cette demande. -->
            <hr> <!-- Sépare les demandes avec une ligne HTML simple. -->
        <?php endforeach; ?> <!-- Termine le parcours des demandes. -->
    <?php endif; ?> <!-- Termine l'affichage conditionnel de la liste. -->
</body> <!-- Termine le contenu visible de la page. -->
</html> <!-- Termine le document HTML. -->
