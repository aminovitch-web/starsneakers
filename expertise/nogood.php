<?php
session_start();
require_once __DIR__ . '/../services/mail.php';

function e($texte)
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
$expertise = $_SESSION['expertises'][$id] ?? null;
$messageStatut = $_SESSION['message'] ?? '';
unset($_SESSION['message']);
$erreur = '';
$corps = '';

if ($expertise === null || ($expertise['resultat'] ?? '') !== 'Non authentique') {
    http_response_code(404);
    $erreur = 'Cette demande n’a pas de résultat non authentique à notifier.';
} else {
    $email = trim($_POST['email'] ?? $expertise['email'] ?? '');
    $corps = trim($_POST['corps'] ?? (
        "Bonjour,\n\nAprès examen, la paire " . $expertise['marque'] . ' ' . $expertise['modele']
        . " (pointure " . $expertise['pointure'] . ") n’a pas pu être certifiée authentique.\n\n"
        . "Observations de l’expert : " . $expertise['observations']
        . "\n\nNous restons à votre disposition pour toute question.\n\nCordialement,\nL’équipe Star Sneakers"
    ));

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'envoyer') {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreur = 'Saisissez une adresse e-mail valide avant l’envoi.';
        } elseif ($corps === '') {
            $erreur = 'Le message ne peut pas être vide.';
        } else {
            $_SESSION['expertises'][$id]['email'] = $email;
            $messageHtml = nl2br(e($corps), false);

            try {
                $envoye = sendEmail($email, 'Résultat de votre expertise Star Sneakers', $messageHtml);
                $messageStatut = $envoye
                    ? 'Le message a été envoyé au client.'
                    : 'L’envoi a échoué. Vérifiez la configuration Brevo et réessayez.';
            } catch (Throwable $exception) {
                error_log('Échec de l’envoi du résultat d’expertise par e-mail.');
                $messageStatut = 'L’envoi a échoué. Vérifiez la configuration e-mail et réessayez.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifier le client</title>
</head>
<body>
    <h1>Notifier le client</h1>

    <?php if ($messageStatut !== ''): ?>
        <p><?= e($messageStatut) ?></p>
    <?php endif; ?>
    <?php if ($erreur !== ''): ?>
        <p><?= e($erreur) ?></p>
    <?php endif; ?>

    <?php if ($expertise !== null && ($expertise['resultat'] ?? '') === 'Non authentique'): ?>
        <p>Demande n°<?= e($id) ?> — <?= e($expertise['marque']) ?> <?= e($expertise['modele']) ?></p>
        <form method="post" action="nogood.php">
            <input type="hidden" name="action" value="envoyer">
            <input type="hidden" name="id" value="<?= e($id) ?>">
            <p><label for="email">Adresse e-mail du client :</label>
                <input id="email" name="email" type="email" value="<?= e($email) ?>" required>
            </p>
            <p><label for="corps">Message :</label><br>
                <textarea id="corps" name="corps" rows="12" cols="70" required><?= e($corps) ?></textarea>
            </p>
            <button type="submit">Valider et envoyer le message</button>
        </form>
    <?php endif; ?>

    <p><a href="validation.php">Retour au suivi des demandes</a></p>
</body>
</html>
