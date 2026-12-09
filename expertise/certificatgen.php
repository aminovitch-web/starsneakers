<?php // Ouvre la partie PHP du fichier.
session_start(); // Ouvre ou reprend la session de ce navigateur.
require_once __DIR__ . '/../config/database.php'; // Charge la connexion à la base de données.
require_once __DIR__ . '/../services/mail.php'; // Charge la fonction d'envoi d'e-mail.

if (!isset($_SESSION['expertises'])) { // Vérifie si la session contient déjà des demandes.
    $_SESSION['expertises'] = []; // Crée une liste vide pour commencer.
} // Termine l'initialisation de la liste.

function e($texte) // Déclare une fonction de protection des textes affichés.
{ // Ouvre la fonction.
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8'); // Échappe les caractères spéciaux HTML.
} // Termine la fonction.

$message = $_SESSION['message'] ?? ''; // Récupère un message temporaire s'il existe.
unset($_SESSION['message']); // Supprime le message pour qu'il ne s'affiche qu'une fois.

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'demander') { // Vérifie que le formulaire de demande a été envoyé.
    $marque = trim($_POST['marque'] ?? ''); // Lit la marque et retire les espaces autour.
    $modele = trim($_POST['modele'] ?? ''); // Lit le modèle et retire les espaces autour.
    $pointure = trim($_POST['pointure'] ?? ''); // Lit la pointure et retire les espaces autour.
    $description = trim($_POST['description'] ?? ''); // Lit les détails supplémentaires.
    $email = trim($_POST['email'] ?? ''); // Lit l'adresse e-mail du client.

    if ($marque !== '' && $modele !== '' && $pointure !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) { // Vérifie les champs et le format de l'adresse.
        $requete = $db->prepare( // Prépare une requête SQL sécurisée.
            'INSERT INTO expertise (brand, model, size, description, status)
             VALUES (:brand, :model, :size, :description, :status)'
        ); // Termine la préparation de la requête.
        $requete->execute([ // Envoie les valeurs à la base de données.
            'brand' => $marque, // Associe la marque au paramètre SQL :brand.
            'model' => $modele, // Associe le modèle au paramètre SQL :model.
            'size' => $pointure, // Associe la pointure au paramètre SQL :size.
            'description' => $description, // Associe les détails au paramètre SQL :description.
            'status' => 'pending', // Définit le statut initial de la demande.
        ]); // Termine l'insertion en base.

        $id = (int) $db->lastInsertId(); // Récupère l'identifiant créé par MySQL.
        $_SESSION['expertises'][$id] = [ // Garde aussi la demande en session pour les pages du parcours.
            'id' => $id, // Enregistre l'identifiant de la demande.
            'marque' => $marque, // Enregistre la marque pour l'affichage.
            'modele' => $modele, // Enregistre le modèle pour l'affichage.
            'pointure' => $pointure, // Enregistre la pointure pour l'affichage.
            'description' => $description, // Enregistre les détails fournis.
            'email' => $email, // Garde l'adresse pour envoyer les résultats par e-mail.
            'statut' => 'Demande reçue', // Définit le texte de statut affiché.
            'observations' => '', // Prépare le champ pour le rapport de l'expert.
            'resultat' => '', // Prépare le champ pour le résultat de l'expertise.
            'date_resultat' => '', // Prépare le champ pour la date du résultat.
            'numero_certificat' => '', // Aucun certificat n'existe encore.
        ]; // Termine l'enregistrement de la demande dans la session.
        $messageEmail = '<p>Bonjour,</p>'
            . '<p>Votre demande d’expertise pour la paire <strong>' . e($marque) . ' ' . e($modele) . '</strong> a bien été prise en compte.</p>'
            . '<p>Nous vous informerons de la suite après réception et examen de la paire.</p>'
            . '<p>Cordialement,<br>L’équipe Star Sneakers</p>'; // Prépare le courriel de confirmation.

        try { // Tente d'envoyer le courriel après l'enregistrement de la demande.
            $emailEnvoye = sendEmail($email, 'Votre demande d’expertise a bien été prise en compte', $messageEmail); // Envoie le courriel au client.
            $_SESSION['message'] = $emailEnvoye
                ? 'La demande est enregistrée et un e-mail de confirmation a été envoyé.'
                : 'La demande est enregistrée, mais l’e-mail de confirmation n’a pas pu être envoyé.'; // Informe le client du résultat de l'envoi.
        } catch (Throwable $exception) { // Intercepte les erreurs de configuration ou d'envoi.
            error_log('Échec de l’envoi de l’e-mail de confirmation de demande d’expertise.'); // Ajoute une indication au journal du serveur.
            $_SESSION['message'] = 'La demande est enregistrée, mais l’e-mail de confirmation n’a pas pu être envoyé.'; // Confirme l'enregistrement même si l'e-mail échoue.
        } // Termine la tentative d'envoi du courriel.
    } else { // Traite le cas où une valeur est manquante ou incorrecte.
        $_SESSION['message'] = 'La marque, le modèle, la pointure et une adresse e-mail valide sont obligatoires.'; // Explique les champs à corriger.
    } // Termine la validation de la demande.

    header('Location: certificatgen.php'); // Recharge la page pour éviter un nouvel envoi en actualisant.
    exit; // Arrête le script après la redirection.
} // Termine le traitement du formulaire.
?>
<!DOCTYPE html> <!-- Indique au navigateur que la page utilise HTML5. -->
<html lang="fr"> <!-- Définit le français comme langue de la page. -->
<head> <!-- Commence les informations de la page. -->
    <meta charset="UTF-8"> <!-- Permet d'afficher correctement les accents. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- Adapte la page aux téléphones et tablettes. -->
    <title>Demander une expertise</title> <!-- Définit le titre de l'onglet. -->
    <link rel="stylesheet" href="../public/style/style.css">
</head> <!-- Termine les informations de la page. -->
<body> <!-- Commence le contenu visible de la page. -->

     <?php include __DIR__ . '/../views/layouts/header.php'; ?> 
     <?php include __DIR__ . '/../views/layouts/navbar.php'; ?>
     <?php include __DIR__ . '/../views/layouts/footer.php'; ?>

    <h1>Service Sneaker Check</h1> <!-- Affiche le nom du service. -->
    <p>Une expertise nécessite l’envoi physique de la paire. Le résultat est enregistré après son examen.</p> <!-- Explique le fonctionnement de l'expertise. -->

    <?php if ($message !== ''): ?> <!-- Vérifie si un message doit être affiché. -->
        <p><?= e($message) ?></p> <!-- Affiche le message de façon sécurisée. -->
    <?php endif; ?> <!-- Termine l'affichage du message temporaire. -->

    <h2>Demander une expertise</h2> <!-- Affiche le titre du formulaire. -->
    <form method="post" action="certificatgen.php"> <!-- Envoie le formulaire à cette même page. -->
        <input type="hidden" name="action" value="demander"> <!-- Indique au PHP qu'il s'agit d'une nouvelle demande. -->
        <p><label for="marque">Marque :</label> <input id="marque" name="marque" required></p> <!-- Demande la marque de la paire. -->
        <p><label for="modele">Modèle :</label> <input id="modele" name="modele" required></p> <!-- Demande le modèle de la paire. -->
        <p><label for="pointure">Pointure :</label> <input id="pointure" name="pointure" required></p> <!-- Demande la pointure de la paire. -->
        <p><label for="email">Adresse e-mail du client :</label> <input id="email" name="email" type="email" required></p> <!-- Demande l'adresse pour transmettre le résultat. -->
        <p><label for="description">Informations fournies :</label><br><textarea id="description" name="description" rows="4" cols="40"></textarea></p> <!-- Permet d'ajouter des informations facultatives. -->
        <button type="submit">Envoyer la demande</button> <!-- Envoie les données du formulaire. -->
    </form> <!-- Termine le formulaire de demande. -->

    <p><a href="validation.php">Suivi et traitement des demandes</a></p> <!-- Ouvre la page de suivi des demandes. -->
</body> <!-- Termine le contenu visible de la page. -->
</html> <!-- Termine le document HTML. -->
