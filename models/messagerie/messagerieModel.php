<?php

function createMessagingConversation(
    PDO $db,
    ?int $clientUserId,
    string $subject,
    string $body,
    ?string $guestName = null,
    ?string $guestEmail = null
): int {
    if ($clientUserId === null && ($guestName === null || $guestEmail === null)) {
        throw new InvalidArgumentException('Les coordonnées du contact sont requises.');
    }

    $db->beginTransaction();
    try {
        $conversationStatement = $db->prepare(
            'INSERT INTO conversations (client_user_id, guest_name, guest_email, subject)
             VALUES (:client_user_id, :guest_name, :guest_email, :subject)'
        );
        $conversationStatement->execute([
            'client_user_id' => $clientUserId,
            'guest_name' => $clientUserId === null ? $guestName : null,
            'guest_email' => $clientUserId === null ? $guestEmail : null,
            'subject' => $subject,
        ]);
        $conversationId = (int) $db->lastInsertId();

        $messageStatement = $db->prepare(
            'INSERT INTO messages (conversation_id, sender_user_id, sender_name, body)
             VALUES (:conversation_id, :sender_user_id, :sender_name, :body)'
        );
        $messageStatement->execute([
            'conversation_id' => $conversationId,
            'sender_user_id' => $clientUserId,
            'sender_name' => $clientUserId === null ? $guestName : null,
            'body' => $body,
        ]);

        $db->commit();
        return $conversationId;
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $exception;
    }
}

function getMessagingConversations(PDO $db, ?int $clientUserId = null): array
{
    $sql = 'SELECT c.id, c.client_user_id, c.subject, c.status, c.created_at, c.updated_at,
                   COALESCE(u.first_name, c.guest_name) AS first_name,
                   COALESCE(u.last_name, \'\') AS last_name,
                   COALESCE(u.email, c.guest_email) AS email
            FROM conversations AS c
            LEFT JOIN users AS u ON u.id = c.client_user_id';
    $parameters = [];
    if ($clientUserId !== null) {
        $sql .= ' WHERE c.client_user_id = :client_user_id';
        $parameters['client_user_id'] = $clientUserId;
    }
    $sql .= ' ORDER BY c.updated_at DESC, c.id DESC';
    $statement = $db->prepare($sql);
    $statement->execute($parameters);
    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

function getMessagingMessages(PDO $db, int $conversationId): array
{
    $sql = 'SELECT m.id, m.conversation_id, m.sender_user_id, m.body, m.created_at,
                   COALESCE(u.first_name, m.sender_name) AS first_name,
                   COALESCE(u.last_name, \'\') AS last_name,
                   COALESCE(r.name, \'visiteur\') AS sender_role
            FROM messages AS m
            LEFT JOIN users AS u ON u.id = m.sender_user_id
            LEFT JOIN roles AS r ON r.id = u.role_id
            WHERE m.conversation_id = :conversation_id
            ORDER BY m.created_at, m.id';
    $statement = $db->prepare($sql);
    $statement->execute(['conversation_id' => $conversationId]);
    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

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
            'checked_conversation_id' => $conversationId,
        ]);
        if ($statement->rowCount() !== 1) {
            $db->rollBack();
            return false;
        }

        $replyId = (int) $db->lastInsertId();
        $updateStatement = $db->prepare(
            'UPDATE conversations SET updated_at = CURRENT_TIMESTAMP WHERE id = :conversation_id'
        );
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

function closeMessagingConversation(PDO $db, int $conversationId): bool
{
    $statement = $db->prepare(
        "UPDATE conversations SET status = 'closed' WHERE id = :conversation_id AND status = 'open'"
    );
    $statement->execute(['conversation_id' => $conversationId]);
    return $statement->rowCount() === 1;
}

function getMessagingReplyNotification(PDO $db, int $replyId): array|false
{
    $sql = 'SELECT c.id AS ticket_id, c.client_user_id, c.subject,
                   COALESCE(u.first_name, c.guest_name) AS first_name,
                   COALESCE(u.email, c.guest_email) AS email,
                   reply.body AS reply_body,
                   COALESCE(sender.first_name, reply.sender_name) AS sender_first_name,
                   COALESCE(sender.last_name, \'\') AS sender_last_name,
                   (SELECT m.body
                    FROM messages AS m
                    WHERE m.conversation_id = c.id
                      AND (m.sender_user_id = c.client_user_id OR (m.sender_user_id IS NULL AND c.client_user_id IS NULL))
                    ORDER BY m.id
                    LIMIT 1) AS initial_message
            FROM messages AS reply
            INNER JOIN conversations AS c ON c.id = reply.conversation_id
            LEFT JOIN users AS u ON u.id = c.client_user_id
            LEFT JOIN users AS sender ON sender.id = reply.sender_user_id
            WHERE reply.id = :reply_id
              AND (c.client_user_id IS NULL OR reply.sender_user_id <> c.client_user_id)
              AND (u.id IS NULL OR u.email_verification_date IS NOT NULL)';

    $statement = $db->prepare($sql);
    $statement->execute(['reply_id' => $replyId]);
    return $statement->fetch(PDO::FETCH_ASSOC);
}
