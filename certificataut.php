<?php
session_start(); // Récupère les demandes enregistrées dans la session par certificatgen.php.

function e($texte) { // Crée une fonction pour protéger les textes affichés dans la page.
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8'); // Convertit les caractères spéciaux pour empêcher leur interprétation comme HTML.
} // Termine la fonction de protection des textes.

$id = (int) ($_GET['id'] ?? 0); // Lit le numéro de demande transmis dans l'adresse de la page.
$expertise = $_SESSION['expertises'][$id] ?? null; // Cherche cette demande dans la session, ou renvoie null si elle n'existe pas.
$certificatDisponible = $expertise !== null && $expertise['resultat'] === 'Authentique' && $expertise['numero_certificat'] !== ''; // Vérifie qu'un certificat a réellement été délivré pour une paire authentique.
?>
<!DOCTYPE html> <!-- Indique au navigateur que la page utilise HTML5. -->
<html lang="fr"> <!-- Définit le français comme langue de la page. -->
<head> <!-- Commence les informations générales de la page. -->
    <meta charset="UTF-8"> <!-- Permet d'afficher correctement les accents. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- Adapte l'affichage à la largeur de l'écran. -->
    <title>Certificat d’authenticité</title> <!-- Définit le titre de l'onglet et du document. -->
</head> <!-- Termine les informations générales de la page. -->
<body> <!-- Commence le contenu de la page. -->
    <?php if ($certificatDisponible): ?> <!-- Affiche le certificat seulement si son existence a été vérifiée. -->
        <h1>Certificat d’authenticité</h1> <!-- Affiche le titre du certificat. -->
        <p>Numéro : <?= e($expertise['numero_certificat']) ?></p> <!-- Affiche le numéro unique du certificat. -->
        <p>Modèle certifié : <?= e($expertise['marque'] . ' ' . $expertise['modele']) ?></p> <!-- Affiche la marque et le modèle examinés. -->
        <p>Pointure : <?= e($expertise['pointure']) ?></p> <!-- Affiche la pointure de la paire certifiée. -->
        <p>Conclusion : Authentique</p> <!-- Affiche la conclusion qui a permis de créer le certificat. -->
        <p>Date : <?= e($expertise['date_resultat']) ?></p> <!-- Affiche la date à laquelle l'expert a enregistré son résultat. -->
        <button type="button" onclick="window.print()">Imprimer ou enregistrer en PDF</button> <!-- Ouvre l'impression de cette page, qui ne contient que le certificat. -->
    <?php else: ?> <!-- Affiche une explication si le certificat n'existe pas ou si son numéro est invalide. -->
        <h1>Certificat indisponible</h1> <!-- Indique que le certificat ne peut pas être affiché. -->
        <p>Cette demande n’a pas de certificat d’authenticité disponible.</p> <!-- Explique que seul un résultat authentique donne un certificat. -->
    <?php endif; ?> <!-- Termine le choix entre certificat disponible et message d'indisponibilité. -->
</body> <!-- Termine le contenu de la page. -->
</html> <!-- Termine le document HTML. -->
