<?php // Ouvre la partie PHP de la page.
session_start(); // Récupère les données de l'expertise conservées dans la session.
require_once __DIR__ . '/../services/mail.php';
require_once __DIR__ . '/../config/database.php'; // Charge la connexion a la base.

function e($texte) // Déclare une fonction qui sécurise les textes affichés.
{ // Ouvre la fonction.
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8'); // Échappe les caractères spéciaux HTML.
} // Termine la fonction.

$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0); // Récupère l'identifiant transmis par le formulaire ou l'URL.
$expertise = $_SESSION['expertises'][$id] ?? null; // Cherche la demande correspondante dans la session.
$messageStatut = $_SESSION['message'] ?? ''; // Récupère un message temporaire s'il existe.
unset($_SESSION['message']); // Supprime le message temporaire après sa récupération.
$erreur = ''; // Prépare une variable pour les erreurs à afficher.
$corps = '';

// Une demande terminee sans certificat correspond a une expertise refusee.
$requeteRefusees = $db->query(
    "SELECT e.id, e.brand, e.model, e.size, e.description
     FROM expertise AS e
     LEFT JOIN certificates AS c
       ON c.certificate_number LIKE CONCAT('SS-%-', LPAD(e.id, 4, '0'))
     WHERE e.status = 'completed' AND c.id IS NULL
     ORDER BY e.id DESC"
);
$demandesRefusees = $requeteRefusees->fetchAll(); // Prépare le texte du message destiné au client.

if ($expertise === null || ($expertise['resultat'] ?? '') !== 'Non authentique') { // Vérifie que cette demande a bien un résultat non authentique.
    http_response_code(404); // Signale que la demande de notification est introuvable ou invalide.
    $erreur = 'Cette demande n’a pas de résultat non authentique à notifier.'; // Prépare l'explication affichée à l'écran.
} else { // Prépare le message si l'expertise est bien non authentique.
    $email = trim($_POST['email'] ?? $expertise['email'] ?? ''); // Récupère l'adresse saisie ou celle gardée en session.
    $corps = trim($_POST['corps'] ?? ( // Récupère le message modifié ou construit son texte par défaut.
        "Bonjour,\n\nAprès examen, la paire " . $expertise['marque'] . ' ' . $expertise['modele'] // Commence le message et indique la paire.
        . " (pointure " . $expertise['pointure'] . ") n’a pas pu être certifiée authentique.\n\n" // Explique le résultat et donne la pointure.
        . "Observations de l’expert : " . $expertise['observations'] // Ajoute les observations de l'expert.
        . "\n\nNous restons à votre disposition pour toute question.\n\nCordialement,\nL’équipe Star Sneakers" // Termine le message avec une formule de politesse.
    )); // Termine la préparation du message.

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'envoyer') { // Vérifie que l'utilisateur a confirmé l'envoi.
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { // Vérifie le format de l'adresse e-mail.
            $erreur = 'Saisissez une adresse e-mail valide avant l’envoi.'; // Demande une adresse correcte.
        } elseif ($corps === '') { // Vérifie que le texte du message n'est pas vide.
            $erreur = 'Le message ne peut pas être vide.'; // Demande de saisir un message.
        } else { // Envoie le message si les champs sont valides.
            $_SESSION['expertises'][$id]['email'] = $email; // Garde cette adresse pour les prochaines notifications.
            $messageHtml = nl2br(e($corps), false); // Protège le texte et transforme les retours à la ligne en HTML.

            try { // Commence un bloc pour intercepter les erreurs d'envoi.
                $envoye = sendEmail($email, 'Résultat de votre expertise Star Sneakers', $messageHtml); // Demande au service d'envoyer l'e-mail.
                $messageStatut = $envoye // Choisit le texte à afficher selon le résultat de l'envoi.
                    ? 'Le message a été envoyé au client.' // Confirme la réussite de l'envoi.
                    : 'L’envoi a échoué. Vérifiez la configuration Brevo et réessayez.'; // Signale que le service n'a pas confirmé l'envoi.
            } catch (Throwable $exception) { // Intercepte les erreurs levées par le service d'e-mail.
                error_log('Échec de l’envoi du résultat d’expertise par e-mail.'); // Écrit une indication dans le journal du serveur.
                $messageStatut = 'L’envoi a échoué. Vérifiez la configuration e-mail et réessayez.'; // Affiche une explication compréhensible.
            } // Termine la gestion de l'erreur.
        } // Termine la vérification des champs.
    } // Termine le traitement du formulaire d'envoi.
} // Termine la préparation de la page.
?>
<!DOCTYPE html> <!-- Indique au navigateur que la page utilise HTML5. -->
<html lang="fr"> <!-- Définit le français comme langue de la page. -->
<head> <!-- Commence les informations de la page. -->
    <meta charset="UTF-8"> <!-- Permet d'afficher correctement les accents. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- Adapte la page aux téléphones et tablettes. -->
    <title>Notifier le client</title> <!-- Définit le titre de l'onglet. -->
</head> <!-- Termine les informations de la page. -->
<body> <!-- Commence le contenu visible de la page. -->
    <h1>Notifier le client</h1> <!-- Affiche le titre de la page de notification. -->

    <?php if ($messageStatut !== ''): ?> <!-- Vérifie si un résultat d'envoi doit être affiché. -->
        <p><?= e($messageStatut) ?></p> <!-- Affiche le résultat de façon sécurisée. -->
    <?php endif; ?> <!-- Termine l'affichage du résultat d'envoi. -->
    <?php if ($erreur !== ''): ?> <!-- Vérifie si une erreur doit être affichée. -->
        <p><?= e($erreur) ?></p> <!-- Affiche l'erreur de façon sécurisée. -->
    <?php endif; ?> <!-- Termine l'affichage de l'erreur. -->

    <?php if ($expertise !== null && ($expertise['resultat'] ?? '') === 'Non authentique'): ?> <!-- Affiche le formulaire seulement pour une conclusion non authentique. -->
        <p>Demande n°<?= e($id) ?> — <?= e($expertise['marque']) ?> <?= e($expertise['modele']) ?></p> <!-- Affiche le numéro et le modèle concernés. -->
        <form method="post" action="nogood.php"> <!-- Envoie le message à cette même page. -->
            <input type="hidden" name="action" value="envoyer"> <!-- Indique au PHP que l'envoi doit être effectué. -->
            <input type="hidden" name="id" value="<?= e($id) ?>"> <!-- Transmet l'identifiant de la demande. -->
            <p><label for="email">Adresse e-mail du client :</label> <!-- Associe un texte au champ de destinataire. -->
                <input id="email" name="email" type="email" value="<?= e($email) ?>" required> <!-- Affiche et exige l'adresse du client. -->
            </p> <!-- Termine le paragraphe de l'adresse. -->
            <p><label for="corps">Message :</label><br> <!-- Présente la zone de texte du message. -->
                <textarea id="corps" name="corps" rows="12" cols="70" required><?= e($corps) ?></textarea> <!-- Affiche le message prérempli et modifiable. -->
            </p> <!-- Termine le paragraphe du message. -->
            <button type="submit">Valider et envoyer le message</button> <!-- Confirme et déclenche l'envoi de l'e-mail. -->
        </form> <!-- Termine le formulaire d'envoi. -->
    <?php endif; ?> <!-- Termine l'affichage conditionnel du formulaire. -->

    <p><a href="validation.php">Retour au suivi des demandes</a></p> <!-- Permet de revenir à la page de suivi. -->
    <section>
        <h2>Demandes refus&eacute;es</h2>
        <?php if (!$demandesRefusees): ?>
            <p>Aucune demande refus&eacute;e.</p>
        <?php else: ?>
            <?php foreach ($demandesRefusees as $demandeRefusee): ?>
                <article>
                    <h3>Demande n&deg;<?= e($demandeRefusee['id']) ?> &mdash; <?= e($demandeRefusee['brand']) ?> <?= e($demandeRefusee['model']) ?></h3>
                    <p>Pointure : <?= e($demandeRefusee['size']) ?></p>
                    <p>Informations : <?= e($demandeRefusee['description'] ?: 'Aucune') ?></p>
                    <p>Statut : Non authentique</p>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</body> <!-- Termine le contenu visible de la page. -->
</html> <!-- Termine le document HTML. -->
