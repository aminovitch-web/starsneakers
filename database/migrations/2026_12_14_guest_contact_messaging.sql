-- Allow the public contact form to create conversations in the existing support inbox.
ALTER TABLE conversations
    MODIFY client_user_id INT(10) UNSIGNED NULL,
    ADD COLUMN guest_name VARCHAR(201) NULL AFTER client_user_id,
    ADD COLUMN guest_email VARCHAR(254) NULL AFTER guest_name,
    ADD KEY idx_conversations_guest_email (guest_email);

ALTER TABLE messages
    MODIFY sender_user_id INT(10) UNSIGNED NULL,
    ADD COLUMN sender_name VARCHAR(201) NULL AFTER sender_user_id;
