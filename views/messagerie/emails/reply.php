<?php
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$senderName = trim($ticket['sender_first_name'] . ' ' . $ticket['sender_last_name']);
$isGuestTicket = ($ticket['client_user_id'] ?? null) === null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Nouvelle réponse à votre demande</title>
</head>
<body style="margin:0;padding:0;background:#f4f5f7;color:#172033;font-family:Arial,sans-serif;line-height:1.55;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4f5f7;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background:#ffffff;">
                    <tr>
                        <td style="padding:20px 24px;background:#172033;color:#ffffff;font-size:18px;font-weight:bold;">
                            Star Sneakers
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px;">
                            <p style="margin:0 0 4px;color:#4b5565;font-size:14px;">Ticket n° <?= $ticketId ?></p>
                            <h1 style="margin:0 0 20px;font-size:24px;line-height:1.25;overflow-wrap:anywhere;"><?= $escape($ticket['subject']) ?></h1>

                            <p style="margin:0 0 16px;">Bonjour <?= $escape($ticket['first_name']) ?>,</p>
                            <p style="margin:0 0 16px;"><?= $isGuestTicket ? 'Le service client a répondu à votre message.' : 'Une nouvelle réponse est disponible dans votre messagerie.' ?></p>

                            <div style="padding:16px;background:#eef3fb;border-left:4px solid #244e87;">
                                <h2 style="margin:0 0 4px;font-size:18px;">Dernière réponse</h2>
                                <p style="margin:0 0 8px;color:#4b5565;font-size:14px;"><?= $escape($senderName) ?></p>
                                <p style="margin:0;overflow-wrap:anywhere;"><?= nl2br($escape($ticket['reply_body'])) ?></p>
                            </div>

                            <?php if ($ticket['initial_message'] !== null): ?>
                                <h2 style="margin:24px 0 8px;font-size:17px;">Rappel de votre demande</h2>
                                <p style="margin:0;overflow-wrap:anywhere;"><?= nl2br($escape($ticket['initial_message'])) ?></p>
                            <?php endif; ?>

                            <p style="margin:24px 0 0;">
                                <a href="<?= $escape($ticketUrl) ?>" style="display:inline-block;padding:11px 16px;background:#244e87;color:#ffffff;text-decoration:none;font-weight:bold;"><?= $isGuestTicket ? 'Contacter le service client' : 'Ouvrir mon ticket' ?></a>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
