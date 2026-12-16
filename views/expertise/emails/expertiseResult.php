<?php
$escape = static fn ($value): string => htmlspecialchars(
    (string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'
);
$expertise = $data['expertise'];
$certificate = $data['certificate'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Résultat de votre expertise</title>
</head>
<body style="margin:0;padding:0;background-color:#090909;font-family:Arial,Helvetica,sans-serif;color:#f4f3ef;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;background-color:#090909;">
        <tr>
            <td align="center" style="padding:32px 14px;">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;border:1px solid #343434;border-radius:14px;background-color:#111111;">
                    <tr>
                        <td align="center" style="padding:28px 24px 20px;border-bottom:1px solid #343434;">
                            <img src="<?= $escape($data['logo_url']) ?>" width="190" alt="Star Sneakers" style="display:block;width:190px;max-width:80%;height:auto;border:0;">
                            <p style="margin:14px 0 0;color:#d7b66b;font-size:12px;font-weight:bold;letter-spacing:2px;text-transform:uppercase;">Expertise · Authenticité · Collection</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:30px 32px 12px;">
                            <p style="margin:0 0 10px;color:#d7b66b;font-size:12px;font-weight:bold;letter-spacing:1.5px;text-transform:uppercase;">Résultat de votre expertise</p>
                            <h1 style="margin:0 0 20px;color:#f1d996;font-size:26px;line-height:1.25;">Votre paire est authentique</h1>
                            <p style="margin:0 0 14px;color:#e5e5e5;font-size:16px;line-height:1.6;">Bonjour <?= $escape($data['first_name']) ?>,</p>
                            <p style="margin:0 0 24px;color:#c9c9c9;font-size:15px;line-height:1.7;">L’expertise de votre paire est terminée : son authenticité a été confirmée par notre expert.</p>
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;border:1px solid #343434;border-radius:10px;background-color:#0d0d0d;">
                                <tr><td style="padding:17px 18px;border-bottom:1px solid #292929;color:#aaaaaa;font-size:13px;">Marque et modèle</td><td align="right" style="padding:17px 18px;border-bottom:1px solid #292929;color:#f4f3ef;font-size:14px;font-weight:bold;"><?= $escape($expertise['brand']) ?> <?= $escape($expertise['model']) ?></td></tr>
                                <tr><td style="padding:15px 18px;border-bottom:1px solid #292929;color:#aaaaaa;font-size:13px;">Pointure</td><td align="right" style="padding:15px 18px;border-bottom:1px solid #292929;color:#f4f3ef;font-size:14px;"><?= $escape($expertise['size']) ?></td></tr>
                                <tr><td style="padding:15px 18px;color:#aaaaaa;font-size:13px;">N° du certificat</td><td align="right" style="padding:15px 18px;color:#d7b66b;font-size:14px;font-weight:bold;"><?= $escape($certificate['certificate_number']) ?></td></tr>
                            </table>
                            <p style="margin:24px 0;color:#c9c9c9;font-size:15px;line-height:1.7;">Votre certificat est disponible dans la rubrique <a href="<?= $escape($data['expertise_url']) ?>" style="color:#f1d996;font-weight:bold;text-decoration:underline;">Mes expertises</a> de votre compte Star Sneakers.</p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:20px 24px 26px;border-top:1px solid #343434;">
                            <p style="margin:0 0 7px;color:#f1d996;font-size:15px;font-weight:bold;">Bien plus qu’une paire, une histoire.</p>
                            <p style="margin:0;color:#888888;font-size:12px;">L’équipe Star Sneakers</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
