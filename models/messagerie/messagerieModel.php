<?php // Ouvre le fichier PHP du modèle de messagerie.

function createMessagingConversation(PDO $db, int $clientUserId, string $subject, string $body): int // Crée une demande et son premier message.
{ // Ouvre la fonction de création.
    $db->beginTransaction(); // Garantit que la conversation et le premier message sont enregistrés ensemble.
    try { // Démarre la tentative d'enregistrement.
        $conversationStatement = $db->prepare('INSERT INTO conversations (client_user_id, subject) VALUES (:client_user_id, :subject)'); // Prépare la création de la conversation.
        $conversationStatement->execute(['client_user_id' => $clientUserId, 'subject' => $subject]); // Enregistre le client et le sujet.
        $conversationId = (int) $db->lastInsertId(); // Récupère l'identifiant créé.
        $messageStatement = $db->prepare('INSERT INTO messages (conversation_id, sender_user_id, body) VALUES (:conversation_id, :sender_user_id, :body)'); // Prépare le premier message.
        $messageStatement->execute(['conversation_id' => $conversationId, 'sender_user_id' => $clientUserId, 'body' => $body]); // Enregistre le texte envoyé par le client.
        $db->commit(); // Valide les deux insertions.
        return $conversationId; // Renvoie l'identifiant de la conversation.
    } catch (Throwable $exception) { // Intercepte toute erreur de base de données.
        if ($db->inTransaction()) { // Vérifie que la transaction est toujours ouverte.
            $db->rollBack(); // Annule la conversation si l'un des enregistrements a échoué.
        } // Termine la vérification de transaction.
        throw $exception; // Laisse le contrôleur gérer l'erreur.
    } // Termine la gestion de l'erreur.
} // Termine la fonction de création.

function getMessagingConversations(PDO $db, ?int $clientUserId = null): array // Charge les conversations visibles par le rôle connecté.
{ // Ouvre la fonction de lecture des conversations.
    $sql = 'SELECT c.id, c.client_user_id, c.subject, c.status, c.created_at, c.updated_at, u.first_name, u.last_name, u.email FROM conversations AS c INNER JOIN users AS u ON u.id = c.client_user_id'; // Prépare la liste avec le nom du client.
    $parameters = []; // Initialise les valeurs associées aux paramètres SQL.
    if ($clientUserId !== null) { // Restreint la liste si l'acteur est un client.
        $sql .= ' WHERE c.client_user_id = :client_user_id'; // Limite la requête aux conversations du client.
        $parameters['client_user_id'] = $clientUserId; // Ajoute l'identifiant du client à la requête préparée.
    } // Termine le filtrage par client.
    $sql .= ' ORDER BY c.updated_at DESC, c.id DESC'; // Affiche les conversations les plus récentes en premier.
    $statement = $db->prepare($sql); // Prépare la requête SQL.
    $statement->execute($parameters); // Exécute la requête avec les paramètres sûrs.
    return $statement->fetchAll(PDO::FETCH_ASSOC); // Renvoie les conversations sous forme de tableau.
} // Termine la fonction de lecture des conversations.

function getMessagingMessages(PDO $db, int $conversationId): array // Charge les messages d'une conversation.
{ // Ouvre la fonction de lecture des messages.
    $sql = 'SELECT m.id, m.conversation_id, m.sender_user_id, m.body, m.created_at, u.first_name, u.last_name, r.name AS sender_role FROM messages AS m INNER JOIN users AS u ON u.id = m.sender_user_id INNER JOIN roles AS r ON r.id = u.role_id WHERE m.conversation_id = :conversation_id ORDER BY m.created_at, m.id'; // Récupère les messages et leur auteur dans l'ordre.
    $statement = $db->prepare($sql); // Prépare la requête SQL.
    $statement->execute(['conversation_id' => $conversationId]); // Charge uniquement le fil demandé.
    return $statement->fetchAll(PDO::FETCH_ASSOC); // Renvoie les messages pour la vue.
} // Termine la fonction de lecture des messages.

function createMessagingReply(PDO $db, int $conversationId, int $senderUserId, string $body): int|false
{
    $db->beginTransaction();
    try {
        $sql = "INSERT INTO messages (conversation_id, sender_user_id, body)
                SELECT :conversation_id, :sender_user_id, :body
                FROM conversations
                WHERE id = :checked_conversation_id AND status = 'open'";
        $statement = $db->prepare($sql);
        $statement->execute([
            'conversation_id' => $conversationId,
            'sender_user_id' => $senderUserId,
            'body' => $body,
            'checked_conversation_id' => $conversationId
        ]);
        if ($statement->rowCount() !== 1) {
            $db->rollBack();
            return false;
        }

        $replyId = (int) $db->lastInsertId();
        $updateStatement = $db->prepare('UPDATE conversations SET updated_at = CURRENT_TIMESTAMP WHERE id = :conversation_id');
        $updateStatement->execute(['conversation_id' => $conversationId]);
        $db->commit();
        return $replyId;
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $exception;
    }
}

function closeMessagingConversation(PDO $db, int $conversationId): bool // Ferme une conversation encore ouverte.
{ // Ouvre la fonction de fermeture.
    $statement = $db->prepare("UPDATE conversations SET status = 'closed' WHERE id = :conversation_id AND status = 'open'"); // Ferme uniquement une conversation ouverte.
    $statement->execute(['conversation_id' => $conversationId]); // Applique la fermeture à la conversation demandée.
    return $statement->rowCount() === 1; // Indique si une conversation a effectivement été fermée.
} // Termine la fonction de fermeture.

// Récupère le destinataire confirmé, la demande d’origine et la réponse enregistrée.
function getMessagingReplyNotification(PDO $db, int $replyId): array|false
{
    $sql = 'SELECT c.id AS ticket_id, c.subject, u.first_name, u.email,
                   reply.body AS reply_body,
                   sender.first_name AS sender_first_name, sender.last_name AS sender_last_name,
                   (SELECT m.body
                    FROM messages AS m
                    WHERE m.conversation_id = c.id AND m.sender_user_id = c.client_user_id
                    ORDER BY m.id
                    LIMIT 1) AS initial_message
            FROM messages AS reply
            INNER JOIN conversations AS c ON c.id = reply.conversation_id
            INNER JOIN users AS u ON u.id = c.client_user_id
            INNER JOIN users AS sender ON sender.id = reply.sender_user_id
            WHERE reply.id = :reply_id
              AND reply.sender_user_id <> c.client_user_id
              AND u.email_verification_date IS NOT NULL';

    $statement = $db->prepare($sql);
    $statement->execute(['reply_id' => $replyId]);

    return $statement->fetch(PDO::FETCH_ASSOC);
}
