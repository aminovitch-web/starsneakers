<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['expertises'])) {
    $_SESSION['expertises'] = [];
}

function e($texte)
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'demander') {
    $marque = trim($_POST['marque'] ?? '');
    $modele = trim($_POST['modele'] ?? '');
    $pointure = trim($_POST['pointure'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($marque !== '' && $modele !== '' && $pointure !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $requete = $db->prepare(
            'INSERT INTO expertise (brand, model, size, description, status)
             VALUES (:brand, :model, :size, :description, :status)'
        );
        $requete->execute([
            'brand' => $marque,
            'model' => $modele,
            'size' => $pointure,
            'description' => $description,
            'status' => 'pending',
        ]);

        $id = (int) $db->lastInsertId();
        $_SESSION['expertises'][$id] = [
            'id' => $id,
            'marque' => $marque,
            'modele' => $modele,
            'pointure' => $pointure,
            'description' => $description,
            'email' => $email,
            'statut' => 'Demande reçue',
            'observations' => '',
            'resultat' => '',
            'date_resultat' => '',
            'numero_certificat' => '',
        ];
        $_SESSION['message'] = 'La demande d’expertise a été enregistrée.';
    } else {
        $_SESSION['message'] = 'La marque, le modèle, la pointure et une adresse e-mail valide sont obligatoires.';
    }

    header('Location: certificatgen.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demander une expertise</title>
</head>
<body>
    <h1>Service Sneaker Check</h1>
    <p>Une expertise nécessite l’envoi physique de la paire. Le résultat est enregistré après son examen.</p>

    <?php if ($message !== ''): ?>
        <p><?= e($message) ?></p>
    <?php endif; ?>

    <h2>Demander une expertise</h2>
    <form method="post" action="certificatgen.php">
        <input type="hidden" name="action" value="demander">
        <p><label for="marque">Marque :</label> <input id="marque" name="marque" required></p>
        <p><label for="modele">Modèle :</label> <input id="modele" name="modele" required></p>
        <p><label for="pointure">Pointure :</label> <input id="pointure" name="pointure" required></p>
        <p><label for="email">Adresse e-mail du client :</label> <input id="email" name="email" type="email" required></p>
        <p><label for="description">Informations fournies :</label><br><textarea id="description" name="description" rows="4" cols="40"></textarea></p>
        <button type="submit">Envoyer la demande</button>
    </form>

    <p><a href="validation.php">Suivi et traitement des demandes</a></p>
</body>
</html>
