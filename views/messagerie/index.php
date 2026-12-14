<?php // Ouvre la vue PHP de la messagerie.
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); // Prépare une fonction pour échapper les textes affichés.
?>
<!DOCTYPE html> <!-- Déclare le type de document HTML. -->
<html lang="fr"> <!-- Définit le français comme langue de la page. -->
<head> <!-- Ouvre les métadonnées de la page. -->
    <meta charset="UTF-8"> <!-- Définit l'encodage des caractères. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- Adapte la page aux écrans mobiles. -->
    <title>Messagerie - Star Sneakers</title> <!-- Définit le titre de l'onglet. -->
</head> <!-- Ferme les métadonnées de la page. -->
<body> <!-- Ouvre le contenu visible de la page. -->
<?php require __DIR__ . '/../layouts/header.php'; // Affiche l'en-tête et la navigation du site. ?>
<main class="messagerie-page"> <!-- Regroupe le contenu principal de la messagerie. -->
    <h1>Messagerie</h1> <!-- Affiche le titre de la page. -->
    <?php if ($successMessage !== ''): // Affiche une confirmation après un envoi réussi. ?>
        <p role="status"><?= $escape($successMessage) ?></p> <!-- Échappe et annonce la confirmation. -->
    <?php endif; // Termine l'affichage de la confirmation. ?>
    <?php if ($errorMessage !== ''): // Affiche les erreurs de saisie ou d'envoi. ?>
        <p role="alert"><?= $escape($errorMessage) ?></p> <!-- Échappe et annonce l'erreur. -->
    <?php endif; // Termine l'affichage de l'erreur. ?>
    <?php if ($role === 'client'): // Montre le formulaire de nouvelle demande aux clients. ?>
        <section aria-labelledby="new-message-title"> <!-- Crée la zone de dépôt d'une demande. -->
            <h2 id="new-message-title">Déposer une demande</h2> <!-- Nomme le formulaire de demande. -->
            <form method="post" action="?page=messagerie"> <!-- Envoie la demande au contrôleur de messagerie. -->
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>"> <!-- Protège l'envoi contre les requêtes CSRF. -->
                <input type="hidden" name="action" value="create"> <!-- Indique au contrôleur qu'il faut créer une conversation. -->
                <p> <!-- Regroupe le champ du sujet. -->
                    <label for="message-subject">Sujet</label><br> <!-- Associe un libellé au sujet. -->
                    <input id="message-subject" name="subject" type="text" maxlength="255" value="<?= $escape($subject) ?>" required> <!-- Saisit le sujet de la demande. -->
                </p> <!-- Termine le champ du sujet. -->
                <p> <!-- Regroupe le champ du message. -->
                    <label for="message-body">Votre demande</label><br> <!-- Associe un libellé au message. -->
                    <textarea id="message-body" name="body" rows="6" maxlength="5000" required><?= $escape($body) ?></textarea> <!-- Saisit le texte de la demande. -->
                </p> <!-- Termine le champ du message. -->
                <button type="submit">Envoyer la demande</button> <!-- Envoie la demande au serveur. -->
            </form> <!-- Termine le formulaire de demande. -->
        </section> <!-- Termine la zone de dépôt d'une demande. -->
    <?php endif; // Termine le formulaire réservé aux clients. ?>
    <section aria-labelledby="conversations-title"> <!-- Crée la liste des conversations accessibles. -->
        <h2 id="conversations-title"><?= $role === 'client' ? 'Mes demandes' : 'Demandes des clients' ?></h2> <!-- Adapte le titre selon le rôle. -->
        <?php if ($conversations === []): // Vérifie si aucune demande n'est disponible. ?>
            <p>Aucune conversation à afficher.</p> <!-- Informe qu'il n'y a pas encore de demande. -->
        <?php else: // Affiche les conversations disponibles. ?>
            <?php foreach ($conversations as $conversation): // Parcourt chaque conversation autorisée. ?>
                <article aria-labelledby="conversation-<?= (int) $conversation['id'] ?>"> <!-- Regroupe un sujet et son fil de messages. -->
                    <h3 id="conversation-<?= (int) $conversation['id'] ?>"><?= $escape($conversation['subject']) ?></h3> <!-- Affiche le sujet en échappant le texte. -->
                    <?php if ($role !== 'client'): // Montre le propriétaire au personnel autorisé. ?>
                        <p>Client : <?= $escape($conversation['first_name'] . ' ' . $conversation['last_name']) ?> (<?= $escape($conversation['email']) ?>)</p> <!-- Affiche l'identité du client. -->
                    <?php endif; // Termine l'affichage réservé au personnel. ?>
                    <p>Statut : <?= $escape($conversation['status']) ?> · <?= $escape($conversation['created_at']) ?></p> <!-- Affiche le statut et la date d'ouverture. -->
                    <ol> <!-- Présente les messages dans l'ordre chronologique. -->
                        <?php foreach ($conversation['messages'] as $message): // Parcourt les messages du fil. ?>
                            <li> <!-- Crée une entrée pour un message. -->
                                <p><strong><?= $escape($message['first_name'] . ' ' . $message['last_name']) ?></strong> (<?= $escape($message['sender_role']) ?>) · <?= $escape($message['created_at']) ?></p> <!-- Affiche l'auteur, son rôle et la date. -->
                                <p><?= nl2br($escape($message['body'])) ?></p> <!-- Échappe le contenu et conserve ses retours à la ligne. -->
                            </li> <!-- Termine l'entrée du message. -->
                        <?php endforeach; // Termine la liste des messages. ?>
                    </ol> <!-- Termine le fil de discussion. -->
                    <?php if (in_array($role, ['expert', 'content_creator'], true) && $conversation['status'] === 'open'): // Réserve la réponse aux experts et créateurs de contenu. ?>
                        <form method="post" action="?page=messagerie"> <!-- Envoie une réponse au contrôleur. -->
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>"> <!-- Protège la réponse contre les requêtes CSRF. -->
                            <input type="hidden" name="action" value="reply"> <!-- Indique au contrôleur qu'il faut répondre. -->
                            <input type="hidden" name="conversation_id" value="<?= (int) $conversation['id'] ?>"> <!-- Lie la réponse à cette conversation. -->
                            <label for="reply-<?= (int) $conversation['id'] ?>">Répondre au client</label><br> <!-- Associe un libellé à la réponse. -->
                            <textarea id="reply-<?= (int) $conversation['id'] ?>" name="body" rows="4" maxlength="5000" required></textarea><br> <!-- Saisit le texte de la réponse. -->
                            <button type="submit">Envoyer la réponse</button> <!-- Envoie la réponse au serveur. -->
                        </form> <!-- Termine le formulaire de réponse. -->
                        <form method="post" action="?page=messagerie"> <!-- Envoie la demande de fermeture au contrôleur. -->
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>"> <!-- Protège la fermeture contre les requêtes CSRF. -->
                            <input type="hidden" name="action" value="close"> <!-- Indique au contrôleur qu'il faut fermer la conversation. -->
                            <input type="hidden" name="conversation_id" value="<?= (int) $conversation['id'] ?>"> <!-- Identifie la conversation à fermer. -->
                            <button type="submit">Fermer la conversation</button> <!-- Ferme le fil et bloque les réponses suivantes. -->
                        </form> <!-- Termine le formulaire de fermeture. -->
                    <?php elseif ($conversation['status'] === 'closed'): // Informe que le fil ne peut plus recevoir de réponse. ?>
                        <p role="status">Conversation fermée : aucun nouveau message ne peut être envoyé dans ce fil.</p> <!-- Affiche l'état fermé à tous les participants. -->
                    <?php endif; // Termine le formulaire réservé au support. ?>
                    <hr> <!-- Sépare les conversations dans la liste. -->
                </article> <!-- Termine la conversation. -->
            <?php endforeach; // Termine la liste des conversations. ?>
        <?php endif; // Termine le cas où la liste est vide. ?>
    </section> <!-- Termine la liste des conversations. -->
    <p><a href="?page=home">Retour à l’accueil</a></p> <!-- Propose un lien vers l'accueil. -->
</main> <!-- Termine le contenu principal. -->
</body> <!-- Termine le contenu visible. -->
</html> <!-- Termine le document HTML. -->
