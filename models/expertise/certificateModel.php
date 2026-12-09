
<?php

// Recherche un certificat par son numéro unique.
// Le contrôleur doit vérifier les droits avant toute consultation.
function getCertificateByNumber(PDO $db, string $certificateNumber): array|false
{
    $sql = "SELECT id, certificate_number, `date`, accepted, pdf_path
            FROM certificates
            WHERE certificate_number = :certificate_number";

    $stmt = $db->prepare($sql);
    $stmt->execute(['certificate_number' => $certificateNumber]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}


// Recherche le certificat associé à une expertise par la table make.
function getCertificateByExpertiseId(PDO $db, int $expertiseId): array|false
{
    $sql = "SELECT c.id, c.certificate_number, c.`date`, c.accepted, c.pdf_path
            FROM certificates c
            INNER JOIN `make` m ON m.certificate_id = c.id
            WHERE m.expertise_id = :expertise_id
            LIMIT 2";

    $stmt = $db->prepare($sql);
    $stmt->execute(['expertise_id' => $expertiseId]);
    $certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Ne masque pas une éventuelle incohérence des associations.
    if (count($certificates) > 1) {
        throw new RuntimeException('Plusieurs certificats pour cette expertise.');
    }

    return $certificates[0] ?? false;
}


// Récupère les certificats des expertises terminées du client.
function getCertificatesByClientId(PDO $db, int $clientId): array
{
    $sql = "SELECT c.id, c.certificate_number, c.`date`, c.accepted,
                   c.pdf_path, e.id AS expertise_id, e.brand, e.model, e.size
            FROM certificates c
            INNER JOIN `make` m ON m.certificate_id = c.id
            INNER JOIN expertise e ON e.id = m.expertise_id
            INNER JOIN `request` req ON req.expertise_id = e.id
            WHERE req.user_id = :user_id
              AND e.status = 'completed'
            ORDER BY c.`date` DESC, c.id DESC";

    $stmt = $db->prepare($sql);
    $stmt->execute(['user_id' => $clientId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


// Recherche un certificat terminé appartenant au client indiqué.
// Utilisable pour contrôler l'accès au téléchargement d'un PDF.
function getCertificateForClient(
    PDO $db,
    int $certificateId,
    int $clientId
): array|false {
    $sql = "SELECT c.id, c.certificate_number, c.`date`, c.accepted,
                   c.pdf_path, e.id AS expertise_id
            FROM certificates c
            INNER JOIN `make` m ON m.certificate_id = c.id
            INNER JOIN expertise e ON e.id = m.expertise_id
            INNER JOIN `request` req ON req.expertise_id = e.id
            WHERE c.id = :certificate_id
              AND req.user_id = :user_id
              AND e.status = 'completed'
            LIMIT 2";

    $stmt = $db->prepare($sql);
    $stmt->execute([
        'certificate_id' => $certificateId,
        'user_id' => $clientId
    ]);
    $certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($certificates) > 1) {
        throw new RuntimeException('Association de certificat ambiguë.');
    }

    return $certificates[0] ?? false;
}


// Enregistre un certificat et son association à une expertise en cours.
// Le contrôleur doit ouvrir la transaction, vérifier le résultat positif,
// gérer le PDF, finaliser l'expertise puis valider ou annuler la transaction.
function createCertificate(
    PDO $db,
    int $expertiseId,
    int $expertId,
    string $certificateNumber,
    string $pdfPath
): int {
    if (!$db->inTransaction()) {
        throw new LogicException('Une transaction est nécessaire.');
    }

    // Conserve le format de numérotation existant et un chemin privé relatif.
    if (!preg_match('/\ASS-[0-9]{4}-[0-9]{4,10}\z/', $certificateNumber) ||
        $pdfPath !== 'storage/certificates/' . $certificateNumber . '.pdf') {
        throw new InvalidArgumentException('Numéro ou chemin du certificat invalide.');
    }

    // Verrouille la même demande que le modèle expertise.
    $stmt = $db->prepare(
        "SELECT id FROM expertise
         WHERE id = :id AND status = 'in_progress'
         FOR UPDATE"
    );
    $stmt->execute(['id' => $expertiseId]);

    if ($stmt->fetchColumn() === false) {
        throw new RuntimeException('Expertise en cours introuvable.');
    }

    // Vérifie que l'expert confirmé est bien associé à cette demande.
    $sql = "SELECT a.user_id FROM assess a
            INNER JOIN users u ON u.id = a.user_id
            INNER JOIN roles r ON r.id = u.role_id
            WHERE a.expertise_id = :expertise_id
              AND a.user_id = :user_id
              AND r.name = 'expert'
              AND u.email_verification_date IS NOT NULL
            FOR UPDATE";

    $stmt = $db->prepare($sql);
    $stmt->execute([
        'expertise_id' => $expertiseId,
        'user_id' => $expertId
    ]);

    if ($stmt->fetchColumn() === false) {
        throw new RuntimeException('Expert non autorisé pour cette demande.');
    }

    // Empêche une deuxième certification de la même demande.
    $stmt = $db->prepare(
        'SELECT certificate_id FROM `make`
         WHERE expertise_id = :expertise_id FOR UPDATE'
    );
    $stmt->execute(['expertise_id' => $expertiseId]);

    if ($stmt->fetchColumn() !== false) {
        throw new RuntimeException('Cette expertise possède déjà un certificat.');
    }

    // Conserve la requête de Fabien et les valeurs SQL par défaut.
    $sql = "INSERT INTO certificates (pdf_path, certificate_number)
            VALUES (:pdf_path, :certificate_number)";

    $stmt = $db->prepare($sql);
    $isCreated = $stmt->execute([
        'pdf_path' => $pdfPath,
        'certificate_number' => $certificateNumber
    ]);

    if (!$isCreated || $stmt->rowCount() !== 1) {
        throw new RuntimeException('Création du certificat impossible.');
    }

    $certificateId = (int) $db->lastInsertId();

    if ($certificateId <= 0) {
        throw new RuntimeException('Identifiant du certificat invalide.');
    }

    // Enregistre le lien qui manquait dans le code initial.
    $sql = "INSERT INTO `make` (expertise_id, certificate_id)
            VALUES (:expertise_id, :certificate_id)";

    $stmt = $db->prepare($sql);
    $isLinked = $stmt->execute([
        'expertise_id' => $expertiseId,
        'certificate_id' => $certificateId
    ]);

    if (!$isLinked || $stmt->rowCount() !== 1) {
        throw new RuntimeException('Association du certificat impossible.');
    }

    return $certificateId;
}
