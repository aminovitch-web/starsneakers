<?php

require_once __DIR__ . '/../../../models/admin/expertise/expertiseModel.php';
require_once __DIR__ . '/../../../models/admin/expertise/certificateModel.php';
require_once __DIR__ . '/../../../services/mail.php';
require_once __DIR__ . '/../../../services/certificatePdf.php';


// Affiche une erreur HTTP sans exposer de détails techniques.
function expertiseFail(int $status, string $message): never
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=UTF-8');
    exit($message);
}


// Vérifie la méthode, l'identité, le rôle actuel et le jeton CSRF.
function requireExpertiseActor(PDO $db, array $roles, array $methods): array
{
    header('Cache-Control: no-store');
    $method = $_SERVER['REQUEST_METHOD'] ?? '';

    if (!in_array($method, $methods, true)) {
        header('Allow: ' . implode(', ', $methods));
        expertiseFail(405, 'Méthode non autorisée.');
    }

    $userId = $_SESSION['user_id'] ?? null;

    if (!is_int($userId) || $userId <= 0) {
        header('Location: ' . getApplicationBasePath() . '/connexion', true, 303);
        exit;
    }

    try {
        $actor = getExpertiseAccountById($db, $userId);
    } catch (Throwable $exception) {
        error_log('Erreur pendant la vérification du compte expertise.');
        expertiseFail(500, 'Service momentanément indisponible.');
    }

    if ($actor === false ||
        (int) $actor['role_id'] !== ($_SESSION['role_id'] ?? null) ||
        !in_array($actor['role_name'], $roles, true)) {
        expertiseFail(403, 'Accès interdit.');
    }

    if ($method === 'POST') {
        $csrfToken = $_SESSION['csrfToken'] ?? '';
        $submittedToken = $_POST['csrf_token'] ?? '';

        if (!is_string($csrfToken) || $csrfToken === '' ||
            !is_string($submittedToken) ||
            !hash_equals($csrfToken, $submittedToken)) {
            expertiseFail(403, 'Requête invalide.');
        }
    } elseif (!isset($_SESSION['csrfToken'])) {
        $_SESSION['csrfToken'] = bin2hex(random_bytes(32));
    }

    return $actor;
}


// Valide un identifiant SQL entier positif, sans conversion permissive.
function expertiseReadId(array $input): int
{
    $value = $input['id'] ?? '';
    $id = is_string($value) && preg_match('/\A[1-9][0-9]{0,9}\z/', $value)
        ? filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => min(PHP_INT_MAX, 4294967295)]
        ])
        : false;

    if ($id === false) {
        expertiseFail(400, 'Identifiant invalide.');
    }

    return $id;
}


// Récupère une chaîne valide en UTF-8 et contrôle sa longueur.
function expertiseReadText(string $field, int $maxLength, bool $required = true): string
{
    $value = $_POST[$field] ?? '';

    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        throw new InvalidArgumentException('Champ invalide : ' . $field);
    }

    $value = trim($value);

    if (($required && $value === '') ||
        mb_strlen($value, 'UTF-8') > $maxLength ||
        preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value)) {
        throw new InvalidArgumentException('Champ invalide : ' . $field);
    }

    return $value;
}


// Récupère un message temporaire propre au module expertise.
function expertiseTakeMessage(): string
{
    $message = $_SESSION['expertiseMessage'] ?? '';
    unset($_SESSION['expertiseMessage']);

    return $message;
}


// Redirige après un traitement pour éviter une nouvelle soumission.
function expertiseRedirect(string $page, string $message, ?int $id = null): never
{
    $_SESSION['expertiseMessage'] = $message;
    $url = '?page=' . rawurlencode($page);

    if ($id !== null) {
        $url .= '&id=' . $id;
    }

    header('Location: ' . $url, true, 303);
    exit;
}


// Rend le contenu d'un e-mail à partir d'un template local fixe.
function renderExpertiseEmail(string $template, array $data): string
{
    $file = match ($template) {
        'request' => 'requestConfirmation.php',
        'result' => 'expertiseResult.php',
        default => throw new InvalidArgumentException('Template inconnu.')
    };

    ob_start();
    try {
        require __DIR__ . '/../../../views/expertise/emails/' . $file;
        return (string) ob_get_contents();
    } finally {
        ob_end_clean();
    }
}


// Envoie un e-mail sans annuler une opération SQL déjà validée.
function sendExpertiseEmail(string $email, string $subject, string $template, array $data): bool
{
    try {
        return sendEmail($email, $subject, renderExpertiseEmail($template, $data));
    } catch (Throwable $exception) {
        error_log('Erreur pendant l’envoi d’un e-mail expertise.');
        return false;
    }
}


// Affiche le formulaire et enregistre la demande d'un client connecté.
function handleExpertiseRequest(PDO $db): void
{
    $actor = requireExpertiseActor($db, ['client'], ['GET', 'POST']);
    $csrfToken = $_SESSION['csrfToken'];
    $email = $actor['email'];
    $brand = $model = $size = $description = $errorMessage = '';
    $successMessage = expertiseTakeMessage();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            $brand = expertiseReadText('brand', 100);
            $model = expertiseReadText('model', 150);
            $size = expertiseReadText('size', 20);
            $description = expertiseReadText('description', 4000, false);
        } catch (InvalidArgumentException $exception) {
            http_response_code(422);
            $errorMessage = $exception->getMessage();
            require __DIR__ . '/../../../views/expertise/request.php';
            return;
        }

        try {
            $expertiseId = createExpertise(
                $db, (int) $actor['id'], $brand, $model, $size, $description
            );
        } catch (Throwable $exception) {
            error_log('Erreur pendant la création d’une expertise.');
            http_response_code(500);
            $errorMessage = 'Impossible d’enregistrer votre demande.';
            require __DIR__ . '/../../../views/expertise/request.php';
            return;
        }

        // Le destinataire provient exclusivement du compte confirmé.
        $isSent = sendExpertiseEmail(
            $email,
            'Votre demande d’expertise a bien été prise en compte',
            'request',
            ['first_name' => $actor['first_name'], 'brand' => $brand,
             'model' => $model, 'expertise_id' => $expertiseId]
        );

        expertiseRedirect('expertiseTracking', $isSent
            ? 'Votre demande est enregistrée. Un e-mail de confirmation a été envoyé.'
            : 'Votre demande est enregistrée, mais l’e-mail n’a pas pu être envoyé.');
    }

    require __DIR__ . '/../../../views/expertise/request.php';
}



// Affiche le suivi du client ou les demandes disponibles et attribuées à l'expert.
function handleExpertiseTracking(PDO $db): void
{
    $actor = requireExpertiseActor($db, ['client', 'expert'], ['GET']);
    $csrfToken = $_SESSION['csrfToken'];
    $successMessage = expertiseTakeMessage();
    $role = $actor['role_name'];
    $userId = (int) $actor['id'];
    $pendingExpertises = $certificates = [];

    try {
        if ($role === 'client') {
            $expertises = getExpertisesByClientId($db, $userId);
            $certificates = getCertificatesByClientId($db, $userId);
        } else {
            $expertises = getExpertisesByExpertId($db, $userId);
            $pendingExpertises = getPendingExpertises($db);
        }
    } catch (Throwable $exception) {
        error_log('Erreur pendant le suivi des expertises.');
        expertiseFail(500, 'Impossible de charger les demandes.');
    }

    require __DIR__ . '/../../../views/expertise/tracking.php';
}


// Permet à un expert de prendre en charge une demande disponible.
function handleExpertiseAssignment(PDO $db): void
{
    $actor = requireExpertiseActor($db, ['expert'], ['POST']);
    $expertiseId = expertiseReadId($_POST);

    try {
        $isAssigned = assignExpertToExpertise($db, $expertiseId, (int) $actor['id']);
    } catch (Throwable $exception) {
        error_log('Erreur pendant l’attribution d’une expertise.');
        expertiseFail(500, 'Impossible de prendre en charge cette demande.');
    }

    if (!$isAssigned) {
        expertiseRedirect(
            'expertiseTracking',
            'Cette demande n’est plus disponible ou son demandeur n’est plus un client vérifié. La liste a été actualisée.'
        );
    }

    expertiseRedirect('expertiseTracking', 'La demande vous a été attribuée.');
}


// Retourne le chemin privé attendu, sans accepter un chemin fourni par le client.
function expertiseCertificatePath(string $number): string
{
    if (!preg_match('/\ASS-[0-9]{4}-[0-9]{4,10}\z/', $number)) {
        throw new RuntimeException('Numéro de certificat invalide.');
    }

    $directory = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'storage'
        . DIRECTORY_SEPARATOR . 'certificates';

    // Ce dossier doit exister et ne pas rediriger vers un autre emplacement.
    $realDirectory = realpath($directory);
    if ($realDirectory === false || $realDirectory !== $directory || !is_dir($directory)) {
        throw new RuntimeException('Dossier privé des certificats indisponible.');
    }

    return $directory . DIRECTORY_SEPARATOR . $number . '.pdf';
}


// Enregistre le verdict et génère le certificat pour une paire authentique.
function handleExpertiseCompletion(PDO $db): void
{
    $actor = requireExpertiseActor($db, ['expert'], ['POST']);
    $expertId = (int) $actor['id'];
    $expertiseId = expertiseReadId($_POST);
    $result = $_POST['result'] ?? '';

    if (!in_array($result, ['authentic', 'not_authentic'], true)) {
        expertiseFail(422, 'Résultat invalide.');
    }

    try {
        $expertise = getExpertiseForActor($db, $expertiseId, $expertId, 'expert');
    } catch (Throwable $exception) {
        error_log('Erreur pendant la recherche d’une expertise attribuée.');
        expertiseFail(500, 'Service momentanément indisponible.');
    }

    if ($expertise === false) {
        expertiseFail(404, 'Expertise introuvable.');
    }
    if ($expertise['status'] !== 'in_progress') {
        expertiseFail(409, 'Cette expertise n’est pas en cours.');
    }

    try {
        $observations = expertiseReadText('observations', 350);
    } catch (InvalidArgumentException $exception) {
        expertiseFail(422, $exception->getMessage());
    }

    $absolutePath = null;
    $ownsFile = false;
    $commitAttempted = false;

    try {
        $db->beginTransaction();

        if ($result === 'authentic') {
            $number = 'SS-' . gmdate('Y') . '-' . str_pad((string) $expertiseId, 4, '0', STR_PAD_LEFT);
            $pdfPath = 'storage/certificates/' . $number . '.pdf';

            // Le modèle verrouille la demande et contrôle l'attribution de l'expert.
            createCertificate($db, $expertiseId, $expertId, $number, $pdfPath);

            // Relit les données après verrouillage et contrôle le destinataire unique.
            $expertise = getExpertiseForActor($db, $expertiseId, $expertId, 'expert');
            $recipient = getExpertiseRecipient($db, $expertiseId);
            $certificate = getCertificateByNumber($db, $number);

            if ($expertise === false || $recipient === false || $certificate === false) {
                throw new RuntimeException('Données de certification incohérentes.');
            }

            $absolutePath = expertiseCertificatePath($number);

            // Réserve un fichier neuf : ne jamais écraser un PDF existant.
            $handle = @fopen($absolutePath, 'xb');
            if ($handle === false) {
                throw new RuntimeException('Impossible de réserver le fichier PDF.');
            }
            $ownsFile = true;
            fclose($handle);

            createCertificatePdf($absolutePath, [
                'number' => $number,
                'brand' => $expertise['brand'],
                'model' => $expertise['model'],
                'size' => $expertise['size'],
                'result' => 'Authentique',
                'date' => $certificate['date'],
                'observations' => $observations,
            ]);
            clearstatcache(true, $absolutePath);
            if (!is_file($absolutePath) || filesize($absolutePath) <= 0) {
                throw new RuntimeException('Certificat PDF incomplet.');
            }
        }

        if (!updateExpertiseStatus($db, $expertiseId, $expertId, 'completed', $result, $observations)) {
            if ($result === 'not_authentic') {
                $db->rollBack();
                expertiseFail(409, 'Cette expertise n’est plus disponible pour la finalisation.');
            }

            throw new RuntimeException('Impossible de finaliser l’expertise.');
        }

        $commitAttempted = true;
        if (!$db->commit()) {
            throw new RuntimeException('Validation SQL impossible.');
        }
    } catch (Throwable $exception) {
        // Le système de fichiers n'est pas couvert par la transaction SQL.
        $safeToDelete = !$commitAttempted;
        try {
            if ($db->inTransaction()) {
                $safeToDelete = $db->rollBack();
            }
        } catch (Throwable $rollbackException) {
            $safeToDelete = false;
            error_log('Annulation SQL expertise incertaine.');
        }

        if ($ownsFile && $safeToDelete && $absolutePath !== null && !@unlink($absolutePath)) {
            error_log('Nettoyage du PDF expertise impossible.');
        }
        // En cas de commit incertain, préserver le PDF pour vérification manuelle.
        error_log('Erreur pendant la finalisation d’une expertise.');
        expertiseFail(500, 'La finalisation a échoué ou son état doit être vérifié.');
    }

    if ($result === 'not_authentic') {
        expertiseRedirect('expertiseTracking', 'Expertise terminée. La paire a été déclarée non authentique.');
    }

    expertiseRedirect('expertiseNotification', 'Le certificat a été créé.', $expertiseId);
}



// Charge uniquement un certificat d'une expertise terminée accessible à l'acteur.
function loadAccessibleExpertiseCertificate(PDO $db, array $actor, int $expertiseId): array
{
    try {
        $expertise = getExpertiseForActor(
            $db, $expertiseId, (int) $actor['id'], $actor['role_name']
        );
        $certificate = $expertise !== false
            && $expertise['status'] === 'completed'
            && $expertise['result'] !== 'not_authentic'
            ? getCertificateByExpertiseId($db, $expertiseId)
            : false;

        if ($certificate !== false && $actor['role_name'] === 'client') {
            $certificate = getCertificateForClient($db, (int) $certificate['id'], (int) $actor['id']);
            if ($certificate !== false && (int) $certificate['expertise_id'] !== $expertiseId) {
                $certificate = false;
            }
        }
    } catch (Throwable $exception) {
        error_log('Erreur pendant la consultation d’un certificat.');
        expertiseFail(500, 'Impossible de consulter le certificat.');
    }

    if ($expertise === false || $certificate === false) {
        expertiseFail(404, 'Certificat indisponible.');
    }

    // accepted n'est pas interprété tant que sa règle métier n'est pas validée.
    return [$expertise, $certificate];
}


// Affiche le certificat au client propriétaire ou à l'expert associé.
function handleExpertiseCertificate(PDO $db): void
{
    $actor = requireExpertiseActor($db, ['client', 'expert'], ['GET']);
    $expertiseId = expertiseReadId($_GET);
    [$expertise, $certificate] = loadAccessibleExpertiseCertificate($db, $actor, $expertiseId);
    $csrfToken = $_SESSION['csrfToken'];
    $role = $actor['role_name'];
    $successMessage = expertiseTakeMessage();

    require __DIR__ . '/../../../views/expertise/certificate.php';
}


// Prépare puis envoie la notification positive à l'adresse du véritable client.
function handleExpertiseNotification(PDO $db, string $appUrl): void
{
    $actor = requireExpertiseActor($db, ['expert'], ['GET', 'POST']);
    $expertiseId = expertiseReadId($_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET);
    [$expertise, $certificate] = loadAccessibleExpertiseCertificate($db, $actor, $expertiseId);
    $csrfToken = $_SESSION['csrfToken'];
    $successMessage = expertiseTakeMessage();

    try {
        $recipient = getExpertiseRecipient($db, $expertiseId);
        if ($recipient === false) {
            expertiseFail(409, 'Le destinataire de cette expertise est indisponible.');
        }
        $email = $recipient['email'];
        $data = [
            'first_name' => $recipient['first_name'],
            'expertise' => $expertise,
            'certificate' => $certificate,
            'logo_url' => rtrim($appUrl, '/') . '/images/starsneakers/logo-star-sneakers.png',
            'expertise_url' => rtrim($appUrl, '/') . '/?page=expertiseTracking',
        ];
        $emailBody = renderExpertiseEmail('result', $data);
    } catch (Throwable $exception) {
        error_log('Erreur pendant la préparation de la notification.');
        expertiseFail(500, 'Impossible de préparer la notification.');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $isSent = sendExpertiseEmail(
            $email, 'Votre paire a été authentifiée — Star Sneakers', 'result', $data
        );
        expertiseRedirect('expertiseCertificate', $isSent
            ? 'Le message de confirmation a été envoyé.'
            : 'Le certificat est enregistré, mais l’e-mail n’a pas pu être envoyé.', $expertiseId);
    }

    require __DIR__ . '/../../../views/expertise/notification.php';
}


// Sert le PDF privé après contrôle de propriété ou d'attribution.
function handleExpertiseDownload(PDO $db): void
{
    $actor = requireExpertiseActor($db, ['client', 'expert'], ['GET']);
    $expertiseId = expertiseReadId($_GET);
    [, $certificate] = loadAccessibleExpertiseCertificate($db, $actor, $expertiseId);
    $number = $certificate['certificate_number'];

    try {
        $absolutePath = expertiseCertificatePath($number);
    } catch (Throwable $exception) {
        expertiseFail(404, 'Fichier PDF indisponible.');
    }

    // Refuse les anciens chemins publics, les liens symboliques et les chemins arbitraires.
    if ($certificate['pdf_path'] !== 'storage/certificates/' . $number . '.pdf' ||
        is_link($absolutePath) || !is_file($absolutePath) || !is_readable($absolutePath)) {
        expertiseFail(404, 'Fichier PDF indisponible.');
    }

    $handle = @fopen($absolutePath, 'rb');
    if ($handle === false) {
        expertiseFail(404, 'Fichier PDF indisponible.');
    }

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $number . '.pdf"');
    header('X-Content-Type-Options: nosniff');
    fpassthru($handle);
    fclose($handle);
    exit;
}
