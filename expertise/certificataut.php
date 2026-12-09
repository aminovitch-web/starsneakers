<?php // Démarre le code PHP de la page.
session_start(); // Récupère les données conservées pour ce navigateur.
require_once __DIR__ . '/../config/database.php'; // Charge la connexion à la base de données.
require_once __DIR__ . '/../services/mail.php'; // Charge la fonction qui envoie les e-mails.

function e($texte) // Déclare une fonction qui sécurise les textes affichés en HTML.
{ // Ouvre la fonction e.
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8'); // Protège les caractères spéciaux contre l'interprétation comme code HTML.
} // Termine la fonction e.

$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0); // Récupère l'identifiant transmis par le formulaire ou l'adresse de la page.
$expertise = $_SESSION['expertises'][$id] ?? null; // Cherche la demande correspondante dans la session.
$certificat = null; // Initialise le certificat comme absent.
$messageStatut = $_SESSION['message'] ?? ''; // Récupère un éventuel message temporaire.
unset($_SESSION['message']); // Supprime ce message pour qu'il ne s'affiche qu'une fois.
$erreur = ''; // Prépare une variable pour afficher une erreur éventuelle.
$email = ''; // Prépare l'adresse e-mail du client.
$corps = ''; // Prépare le texte du message à envoyer.

if ($expertise !== null && ($expertise['resultat'] ?? '') === 'Authentique' && ($expertise['numero_certificat'] ?? '') !== '') { // Vérifie qu'une expertise authentique avec numéro existe.
    $requete = $db->prepare( // Prépare une recherche sécurisée dans la base.
        'SELECT certificate_number, `date`, accepted, pdf_path
         FROM certificates
         WHERE certificate_number = :certificate_number
         LIMIT 1'
    ); // Termine la requête qui cherche le certificat.
    $requete->execute(['certificate_number' => $expertise['numero_certificat']]); // Lance la recherche avec le numéro de certificat.
    $certificat = $requete->fetch(); // Récupère la ligne trouvée dans la table.
} // Termine la vérification du certificat.

$certificatDisponible = $certificat !== false && $certificat !== null; // Indique si un certificat a été trouvé en base.

if ($certificatDisponible) { // Prépare le message uniquement si le certificat existe.
    $email = trim($_POST['email'] ?? $expertise['email'] ?? ''); // Récupère l'adresse saisie ou celle gardée dans la session.
    $corps = trim($_POST['corps'] ?? ( // Récupère le texte modifié ou construit un message par défaut.
        "Bonjour,\n\nAprès expertise, nous vous confirmons que votre paire " // Commence le message avec la confirmation d'authenticité.
        . $expertise['marque'] . ' ' . $expertise['modele'] // Ajoute la marque et le modèle de la paire.
        . " (pointure " . $expertise['pointure'] . ") a été reconnue authentique.\n\n" // Ajoute la pointure et le résultat.
        . 'Votre certificat d’authenticité porte le numéro : ' // Annonce le numéro du certificat.
        . $certificat['certificate_number'] // Insère le numéro trouvé dans la base.
        . "\nDate du certificat : " . $certificat['date'] // Ajoute la date d'émission du certificat.
        . "\n\nCordialement,\nL’équipe Star Sneakers" // Termine le message avec une formule de politesse.
    )); // Termine la préparation du message.

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'envoyer') { // Vérifie que le formulaire d'envoi a été soumis.
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { // Vérifie que l'adresse e-mail a un format valide.
            $erreur = 'Saisissez une adresse e-mail valide avant l’envoi.'; // Demande une adresse correcte.
        } elseif ($corps === '') { // Vérifie que le texte du message n'est pas vide.
            $erreur = 'Le message ne peut pas être vide.'; // Demande un message à envoyer.
        } else { // Continue si l'adresse et le message sont valides.
            $_SESSION['expertises'][$id]['email'] = $email; // Garde la dernière adresse utilisée dans la session.
            try { // Commence un bloc qui peut gérer les erreurs d'envoi.
                $envoye = sendEmail($email, 'Votre paire a été authentifiée — Star Sneakers', nl2br(e($corps), false)); // Envoie le message en convertissant les retours à la ligne en HTML.
                $messageStatut = $envoye // Vérifie si le service d'e-mail confirme l'envoi.
                    ? 'Le message de confirmation a été envoyé au client.' // Prépare le message de réussite.
                    : 'L’envoi a échoué. Vérifiez la configuration Brevo et réessayez.'; // Prépare le message d'échec.
            } catch (Throwable $exception) { // Intercepte une erreur levée pendant la configuration ou l'envoi.
                error_log('Échec de l’envoi de la confirmation d’authenticité par e-mail.'); // Écrit un détail technique dans le journal du serveur.
                $messageStatut = 'L’envoi a échoué. Vérifiez la configuration e-mail et réessayez.'; // Affiche une explication simple à l'utilisateur.
            } // Termine la gestion de l'erreur d'envoi.
        } // Termine la validation de l'adresse et du texte.
    } // Termine le traitement du formulaire d'envoi.
} // Termine la préparation du certificat et du message.
?>
<!DOCTYPE html> <!-- Indique au navigateur que la page utilise HTML5. -->
<html lang="fr"> <!-- Définit le français comme langue de la page. -->
<head> <!-- Commence les informations de la page. -->
    <meta charset="UTF-8"> <!-- Permet d'afficher correctement les accents. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- Adapte la page aux téléphones et tablettes. -->
    <title>Certificat d’authenticité</title> <!-- Définit le titre de l'onglet. -->
    <link rel="stylesheet" href="../public/style/style.css">
</head> <!-- Termine les informations de la page. -->
<body> <!-- Commence le contenu visible de la page. -->
    <?php include __DIR__ . '/../views/layouts/header.php'; ?> <!-- Affiche l'en-tête commun à toutes les pages. -->   
    <?php if ($messageStatut !== ''): ?> <!-- Vérifie s'il y a un message de réussite ou d'échec à afficher. -->
        <p><?= e($messageStatut) ?></p> <!-- Affiche ce message en protégeant son contenu. -->
    <?php endif; ?> <!-- Termine l'affichage du message temporaire. -->
    <?php if ($erreur !== ''): ?> <!-- Vérifie si une erreur de saisie est présente. -->
        <p><?= e($erreur) ?></p> <!-- Affiche l'erreur de manière sécurisée. -->
    <?php endif; ?> <!-- Termine l'affichage de l'erreur. -->

    <?php if ($certificatDisponible): ?> <!-- Affiche le certificat uniquement s'il existe dans la base. -->
        <h1>Certificat d’authenticité</h1> <!-- Affiche le titre du certificat. -->
        <p>Numéro : <?= e($certificat['certificate_number']) ?></p> <!-- Affiche le numéro enregistré en base. -->
        <p>Modèle certifié : <?= e($expertise['marque'] . ' ' . $expertise['modele']) ?></p> <!-- Affiche la marque et le modèle examinés. -->
        <p>Pointure : <?= e($expertise['pointure']) ?></p> <!-- Affiche la pointure de la paire. -->
        <p>Conclusion : Authentique</p> <!-- Affiche le résultat positif de l'expertise. -->
        <p>Date : <?= e($certificat['date']) ?></p> <!-- Affiche la date venant de la base de données. -->
        <?php if ($certificat['pdf_path'] !== ''): ?> <!-- Vérifie qu'un chemin vers le PDF est enregistré. -->
            <p><a href="<?= e($certificat['pdf_path']) ?>">Télécharger le certificat PDF</a></p> <!-- Affiche le lien de téléchargement du PDF. -->
        <?php endif; ?> <!-- Termine la vérification du fichier PDF. -->
        <button type="button" onclick="window.print()">Imprimer ou enregistrer en PDF</button> <!-- Ouvre la fenêtre d'impression du navigateur. -->

        <h2>Envoyer la confirmation au client</h2> <!-- Présente le formulaire d'envoi de l'e-mail. -->
        <form method="post" action="certificataut.php"> <!-- Envoie le formulaire à cette même page. -->
            <input type="hidden" name="action" value="envoyer"> <!-- Indique au PHP qu'il faut envoyer le message. -->
            <input type="hidden" name="id" value="<?= e($id) ?>"> <!-- Transmet l'identifiant de la demande. -->
            <p><label for="email">Adresse e-mail du client :</label> <!-- Associe un texte explicatif au champ e-mail. -->
                <input id="email" name="email" type="email" value="<?= e($email) ?>" required> <!-- Affiche et exige l'adresse du destinataire. -->
            </p> <!-- Termine le paragraphe contenant l'adresse. -->
            <p><label for="corps">Message :</label><br> <!-- Présente la zone où le message peut être modifié. -->
                <textarea id="corps" name="corps" rows="12" cols="70" required><?= e($corps) ?></textarea> <!-- Affiche le texte généré et permet de le modifier. -->
            </p> <!-- Termine le paragraphe contenant le message. -->
            <button type="submit">Valider et envoyer le message</button> <!-- Envoie l'e-mail après validation. -->
        </form> <!-- Termine le formulaire d'envoi. -->
    <?php else: ?> <!-- Affiche un message si aucun certificat n'est disponible. -->
        <h1>Certificat indisponible</h1> <!-- Indique que le certificat ne peut pas être consulté. -->
        <p>Cette demande n’a pas de certificat d’authenticité disponible.</p> <!-- Explique pourquoi le certificat n'est pas affiché. -->
    <?php endif; ?> <!-- Termine le choix entre certificat présent et absent. -->

    <p><a href="validation.php">Retour au suivi des demandes</a></p> <!-- Permet de revenir à la page de suivi. -->
</body> <!-- Termine le contenu visible de la page. -->
</html> <!-- Termine le document HTML. -->
