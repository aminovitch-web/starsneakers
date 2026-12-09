<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/certificatePdf.php';

function e($texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

// Traite les changements de statut envoyés depuis la liste des demandes.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'changer_statut') {
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $nouveauStatut = $_POST['status'] ?? '';
    $resultat = $_POST['resultat'] ?? '';
    $statutsModifiables = ['pending', 'in_progress', 'completed'];
    $resultatsPossibles = ['Authentique', 'Non authentique'];

    $requeteDemande = $db->prepare(
        "SELECT id, brand, model, size, description
         FROM expertise
         WHERE id = :id AND status IN ('pending', 'in_progress')"
    );
    $requeteDemande->execute(['id' => $id]);
    $demande = $requeteDemande->fetch();

    if (!$id || !$demande || !in_array($nouveauStatut, $statutsModifiables, true)) {
        $_SESSION['message'] = 'Cette demande ne peut pas etre modifiee.';
    } elseif ($nouveauStatut === 'completed' && !in_array($resultat, $resultatsPossibles, true)) {
        $_SESSION['message'] = 'Choisissez une conclusion pour terminer cette expertise.';
    } else {
        // Un certificat PDF est produit uniquement pour un résultat authentique.
        if ($nouveauStatut === 'completed' && $resultat === 'Authentique') {
            $numeroCertificat = 'SS-' . date('Y') . '-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
            $nomPdf = $numeroCertificat . '.pdf';
            $cheminFichierPdf = __DIR__ . '/../public/certificates/' . $nomPdf;
            $cheminPdfEnBase = '../public/certificates/' . $nomPdf;

            createCertificatePdf($cheminFichierPdf, [
                'Numero : ' . $numeroCertificat,
                'Marque : ' . $demande['brand'],
                'Modele : ' . $demande['model'],
                'Pointure : ' . $demande['size'],
                'Conclusion : Authentique',
                'Date : ' . date('d/m/Y'),
            ]);

            $requeteCertificat = $db->prepare(
                'SELECT id FROM certificates WHERE certificate_number = :number LIMIT 1'
            );
            $requeteCertificat->execute(['number' => $numeroCertificat]);
            $certificatExistant = $requeteCertificat->fetch();

            if ($certificatExistant) {
                $enregistrerCertificat = $db->prepare(
                    'UPDATE certificates SET pdf_path = :path WHERE id = :id'
                );
                $enregistrerCertificat->execute([
                    'path' => $cheminPdfEnBase,
                    'id' => $certificatExistant['id'],
                ]);
            } else {
                $enregistrerCertificat = $db->prepare(
                    'INSERT INTO certificates (pdf_path, certificate_number)
                     VALUES (:path, :number)'
                );
                $enregistrerCertificat->execute([
                    'path' => $cheminPdfEnBase,
                    'number' => $numeroCertificat,
                ]);
            }
        }

        // Met à jour le statut seulement si la demande est encore active.
        $miseAJourStatut = $db->prepare(
            "UPDATE expertise
             SET status = :status
             WHERE id = :id AND status IN ('pending', 'in_progress')"
        );
        $miseAJourStatut->execute([
            'status' => $nouveauStatut,
            'id' => $id,
        ]);

        if ($nouveauStatut === 'completed' && $resultat === 'Non authentique') {
            // nogood.php lit les informations de la demande dans la session.
            $_SESSION['expertises'][$id] = [
                'id' => $id,
                'marque' => $demande['brand'],
                'modele' => $demande['model'],
                'pointure' => $demande['size'],
                'description' => $demande['description'] ?? '',
                'resultat' => 'Non authentique',
                'observations' => trim($_POST['observations'] ?? 'La paire a ete declaree non authentique.'),
                'email' => $_SESSION['expertises'][$id]['email'] ?? '',
                'numero_certificat' => '',
            ];
            $_SESSION['message'] = 'Expertise terminee. Vous pouvez verifier le message avant son envoi au client.';
            header('Location: nogood.php?id=' . $id);
            exit;
        }

        if ($nouveauStatut === 'completed' && $resultat === 'Authentique') {
            $_SESSION['message'] = 'Expertise terminee. Le certificat PDF est disponible.';
        } elseif ($nouveauStatut === 'completed') {
            $_SESSION['message'] = 'Expertise terminee. Aucun certificat PDF n est emis pour un resultat non authentique.';
        } else {
            $_SESSION['message'] = 'Le statut de la demande a ete mis a jour.';
        }
    }

    header('Location: validation.php');
    exit;
}

$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

// Associe un éventuel PDF à chaque demande terminée grâce au numéro de certificat.
$requeteDemandes = $db->query(
    "SELECT e.id, e.brand, e.model, e.size, e.description, e.status,
            c.pdf_path, c.certificate_number
     FROM expertise AS e
     LEFT JOIN certificates AS c
       ON c.certificate_number LIKE CONCAT('SS-%-', LPAD(e.id, 4, '0'))
     ORDER BY e.id DESC"
);
$demandes = $requeteDemandes->fetchAll();
$demandesEnCours = array_filter(
    $demandes,
    static fn (array $demande): bool => in_array($demande['status'], ['pending', 'in_progress'], true)
);
$demandesRealisees = array_filter(
    $demandes,
    static fn (array $demande): bool => $demande['status'] === 'completed'
);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suivi et traitement des demandes</title>
    <link rel="stylesheet" href="../public/style/style.css">
</head>
<body>
    <?php include __DIR__ . '/../views/layouts/header.php'; ?>
    <main>
        <h1>Suivi et traitement des demandes</h1>

        <?php if ($message !== ''): ?>
            <p><?= e($message) ?></p>
        <?php endif; ?>

        <p><a href="certificatgen.php">Demander une expertise</a></p>

        <section>
            <h2>Demandes en cours</h2>
            <?php if (!$demandesEnCours): ?>
                <p>Aucune demande en cours.</p>
            <?php else: ?>
                <?php foreach ($demandesEnCours as $demande): ?>
                    <article>
                        <h3>Demande n°<?= e($demande['id']) ?> — <?= e($demande['brand']) ?> <?= e($demande['model']) ?></h3>
                        <p>Pointure : <?= e($demande['size']) ?></p>
                        <p>Informations : <?= e($demande['description'] ?: 'Aucune') ?></p>
                        <p>Statut : <?= $demande['status'] === 'pending' ? 'Demande reçue' : 'Expertise en cours' ?></p>

                        <form method="post" action="validation.php">
                            <input type="hidden" name="action" value="changer_statut">
                            <input type="hidden" name="id" value="<?= e($demande['id']) ?>">
                            <label for="statut-<?= e($demande['id']) ?>">Modifier le statut :</label>
                            <select id="statut-<?= e($demande['id']) ?>" name="status" required>
                                <option value="pending" <?= $demande['status'] === 'pending' ? 'selected' : '' ?>>Demande reçue</option>
                                <option value="in_progress" <?= $demande['status'] === 'in_progress' ? 'selected' : '' ?>>Expertise en cours</option>
                                <option value="completed">Expertise terminée</option>
                            </select>

                            <label for="resultat-<?= e($demande['id']) ?>">Conclusion si l’expertise est terminée :</label>
                            <select id="resultat-<?= e($demande['id']) ?>" name="resultat">
                                <option value="">Choisir une conclusion</option>
                                <option value="Authentique">Authentique (génère le PDF)</option>
                                <option value="Non authentique">Non authentique</option>
                            </select>
                            <label for="observations-<?= e($demande['id']) ?>">Observations pour le client :</label>
                            <textarea id="observations-<?= e($demande['id']) ?>" name="observations" rows="3"></textarea>
                            <button type="submit">Enregistrer le statut</button>
                        </form>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <section>
            <h2>Demandes réalisées</h2>
            <?php if (!$demandesRealisees): ?>
                <p>Aucune demande réalisée.</p>
            <?php else: ?>
                <?php foreach ($demandesRealisees as $demande): ?>
                    <article>
                        <h3>Demande n°<?= e($demande['id']) ?> — <?= e($demande['brand']) ?> <?= e($demande['model']) ?></h3>
                        <p>Pointure : <?= e($demande['size']) ?></p>
                        <p>Informations : <?= e($demande['description'] ?: 'Aucune') ?></p>
                        <?php if (!empty($demande['pdf_path'])): ?>
                            <p><a href="<?= e($demande['pdf_path']) ?>" download>Télécharger le certificat PDF</a></p>
                        <?php else: ?>
                            <p>Aucun PDF n’est disponible pour cette demande.</p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
