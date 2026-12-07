<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/certificatePdf.php';

if (!isset($_SESSION['expertises'])) {
    $_SESSION['expertises'] = [];
}

function e($texte)
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mettre_a_jour') {
    $id = (int) ($_POST['id'] ?? 0);
    $statut = $_POST['statut'] ?? '';
    $observations = trim($_POST['observations'] ?? '');
    $resultat = $_POST['resultat'] ?? '';
    $statutsPossibles = ['Demande reçue', 'Paire reçue', 'Expertise en cours', 'Expertise terminée'];
    $resultatsPossibles = ['Authentique', 'Non authentique'];

    if (
        isset($_SESSION['expertises'][$id])
        && in_array($statut, $statutsPossibles, true)
        && in_array($resultat, $resultatsPossibles, true)
        && $observations !== ''
    ) {
        $expertise = &$_SESSION['expertises'][$id];
        $expertise['statut'] = $statut;
        $expertise['observations'] = $observations;
        $expertise['resultat'] = $resultat;
        $expertise['date_resultat'] = date('d/m/Y');

        $statutsBase = [
            'Demande reçue' => 'pending',
            'Paire reçue' => 'in_progress',
            'Expertise en cours' => 'in_progress',
            'Expertise terminée' => 'completed',
        ];
        $miseAJour = $db->prepare('UPDATE expertise SET status = :status WHERE id = :id');
        $miseAJour->execute(['status' => $statutsBase[$statut], 'id' => $id]);

        if ($resultat === 'Authentique') {
            $numeroCertificat = 'SS-' . date('Y') . '-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
            $expertise['numero_certificat'] = $numeroCertificat;

            $verifier = $db->prepare(
                'SELECT id, pdf_path FROM certificates WHERE certificate_number = :number LIMIT 1'
            );
            $verifier->execute(['number' => $numeroCertificat]);
            $certificatEnBase = $verifier->fetch();

            $nomPdf = $numeroCertificat . '.pdf';
            $cheminFichierPdf = __DIR__ . '/../public/certificates/' . $nomPdf;
            $cheminPdfEnBase = '../public/certificates/' . $nomPdf;

            if ($certificatEnBase === false || $certificatEnBase['pdf_path'] === '' || !is_file($cheminFichierPdf)) {
                createCertificatePdf($cheminFichierPdf, [
                    'Numero : ' . $numeroCertificat,
                    'Marque : ' . $expertise['marque'],
                    'Modele : ' . $expertise['modele'],
                    'Pointure : ' . $expertise['pointure'],
                    'Conclusion : Authentique',
                    'Date : ' . $expertise['date_resultat'],
                ]);

                if ($certificatEnBase === false) {
                    $inserer = $db->prepare(
                        'INSERT INTO certificates (pdf_path, certificate_number)
                         VALUES (:pdf_path, :number)'
                    );
                    $inserer->execute(['pdf_path' => $cheminPdfEnBase, 'number' => $numeroCertificat]);
                } else {
                    $mettreAJour = $db->prepare('UPDATE certificates SET pdf_path = :path WHERE id = :id');
                    $mettreAJour->execute(['path' => $cheminPdfEnBase, 'id' => $certificatEnBase['id']]);
                }
            }
        } else {
            $expertise['numero_certificat'] = '';
            $_SESSION['message'] = 'Le résultat non authentique a été enregistré. Vérifiez le message avant son envoi au client.';
            header('Location: nogood.php?id=' . $id);
            exit;
        }

        $_SESSION['message'] = 'Le rapport et le résultat de l’expertise ont été enregistrés.';
    } else {
        $_SESSION['message'] = 'Choisissez un statut, un résultat et saisissez les observations.';
    }

    header('Location: validation.php');
    exit;
}

$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);
$expertises = $_SESSION['expertises'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suivi et traitement des demandes</title>
</head>
<body>
    <h1>Suivi et traitement des demandes</h1>

    <?php if ($message !== ''): ?>
        <p><?= e($message) ?></p>
    <?php endif; ?>

    <p><a href="certificatgen.php">Demander une expertise</a></p>

    <?php if (count($expertises) === 0): ?>
        <p>Aucune demande pour le moment.</p>
    <?php else: ?>
        <?php foreach ($expertises as $expertise): ?>
            <section>
                <h2>Demande n°<?= e($expertise['id']) ?> — <?= e($expertise['marque']) ?> <?= e($expertise['modele']) ?></h2>
                <p>Pointure : <?= e($expertise['pointure']) ?></p>
                <p>Informations : <?= e($expertise['description'] ?: 'Aucune') ?></p>
                <p>Statut : <?= e($expertise['statut']) ?></p>

                <?php if ($expertise['resultat'] !== ''): ?>
                    <p>Résultat : <?= e($expertise['resultat']) ?></p>
                    <p>Rapport : <?= e($expertise['observations']) ?></p>
                    <p>Date du résultat : <?= e($expertise['date_resultat']) ?></p>
                <?php endif; ?>

                <h3>Traitement par l’expert</h3>
                <form method="post" action="validation.php">
                    <input type="hidden" name="action" value="mettre_a_jour">
                    <input type="hidden" name="id" value="<?= e($expertise['id']) ?>">
                    <p><label>Statut : <select name="statut" required>
                        <?php foreach (['Demande reçue', 'Paire reçue', 'Expertise en cours', 'Expertise terminée'] as $statutPossible): ?>
                            <option value="<?= e($statutPossible) ?>" <?= $expertise['statut'] === $statutPossible ? 'selected' : '' ?>><?= e($statutPossible) ?></option>
                        <?php endforeach; ?>
                    </select></label></p>
                    <p><label>Résultat : <select name="resultat" required>
                        <option value="Authentique" <?= $expertise['resultat'] === 'Authentique' ? 'selected' : '' ?>>Authentique</option>
                        <option value="Non authentique" <?= $expertise['resultat'] === 'Non authentique' ? 'selected' : '' ?>>Non authentique</option>
                    </select></label></p>
                    <p><label>Observations de l’expert :<br><textarea name="observations" rows="4" cols="40" required><?= e($expertise['observations']) ?></textarea></label></p>
                    <button type="submit">Enregistrer le rapport</button>
                </form>

                <?php if ($expertise['numero_certificat'] !== ''): ?>
                    <p><a href="certificataut.php?id=<?= e($expertise['id']) ?>">Consulter le certificat d’authenticité</a></p>
                <?php endif; ?>
            </section>
            <hr>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
