
    
  
<?php

// Récupère le compte confirmé et son rôle pour les routes d'expertise.
function getExpertiseAccountById(PDO $db, int $userId): array|false
{
    $sql = "SELECT u.id, u.email, u.role_id, r.name AS role_name
            FROM users u
            INNER JOIN roles r ON r.id = u.role_id
            WHERE u.id = :user_id
              AND u.email_verification_date IS NOT NULL";

    $stmt = $db->prepare($sql);
    $stmt->execute(['user_id' => $userId]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}


function getExpertisesByClientId(PDO $db, int $clientId): array
{
    $sql = "SELECT e.id, e.brand, e.model, e.size, e.description, e.status
            FROM expertise e
            INNER JOIN `request` r ON r.expertise_id = e.id
            WHERE r.user_id = :user_id
            ORDER BY e.id DESC";

    $stmt = $db->prepare($sql);
    $stmt->execute(['user_id' => $clientId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


function getExpertisesByExpertId(PDO $db, int $expertId): array
{
    $sql = "SELECT e.id, e.brand, e.model, e.size, e.description, e.status
            FROM expertise e
            INNER JOIN assess a ON a.expertise_id = e.id
            WHERE a.user_id = :user_id
            ORDER BY e.id DESC";

    $stmt = $db->prepare($sql);
    $stmt->execute(['user_id' => $expertId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


function getPendingExpertises(PDO $db): array
{
    $sql = "SELECT e.id, e.brand, e.model, e.size, e.description, e.status
            FROM expertise e
            WHERE e.status = 'pending'
              AND NOT EXISTS (
                  SELECT 1 FROM assess a WHERE a.expertise_id = e.id
              )
            ORDER BY e.id DESC";

    return $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}


// Limite la consultation au client demandeur ou à l'expert attribué.
function getExpertiseForActor(PDO $db, int $expertiseId, int $userId, string $role): array|false
{
    $relation = match ($role) {
        'client' => '`request`',
        'expert' => 'assess',
        default => null,
    };

    if ($relation === null) {
        return false;
    }

    $sql = "SELECT e.id, e.brand, e.model, e.size, e.description, e.status
            FROM expertise e
            INNER JOIN $relation a ON a.expertise_id = e.id
            WHERE e.id = :expertise_id AND a.user_id = :user_id";

    $stmt = $db->prepare($sql);
    $stmt->execute(['expertise_id' => $expertiseId, 'user_id' => $userId]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}


// Crée une demande et l'associe au client dans une même transaction.
function createExpertise(
    PDO $db,
    int $clientId,
    string $brand,
    string $model,
    string $size,
    string $description
): int {
    $db->beginTransaction();

    try {
        $sql = "INSERT INTO expertise (brand, model, size, description, status)
                VALUES (:brand, :model, :size, :description, 'pending')";

        $stmt = $db->prepare($sql);
        $isCreated = $stmt->execute([
            'brand' => $brand,
            'model' => $model,
            'size' => $size,
            'description' => $description
        ]);

        if (!$isCreated || $stmt->rowCount() !== 1) {
            throw new RuntimeException('Création de la demande impossible.');
        }

        $expertiseId = (int) $db->lastInsertId();

        if ($expertiseId <= 0 || !linkExpertiseToClient($db, $expertiseId, $clientId)) {
            throw new RuntimeException('Association au client impossible.');
        }

        $db->commit();

        return $expertiseId;

    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        throw $exception;
    }
}

// Associe une demande en attente à un client dont l'e-mail est confirmé.
// Fonction interne : à appeler dans une transaction.
function linkExpertiseToClient(
    PDO $db,
    int $expertiseId,
    int $clientId
): bool {
    if (!$db->inTransaction()) {
        throw new LogicException('Une transaction est nécessaire.');
    }

    // Verrouille la demande pour éviter deux associations concurrentes.
    $stmt = $db->prepare(
        "SELECT id FROM expertise
         WHERE id = :id AND status = 'pending'
         FOR UPDATE"
    );
    $stmt->execute(['id' => $expertiseId]);

    if ($stmt->fetchColumn() === false) {
        return false;
    }

    // Refuse une demande déjà associée à un client.
    $stmt = $db->prepare(
        'SELECT user_id FROM `request`
         WHERE expertise_id = :id FOR UPDATE'
    );
    $stmt->execute(['id' => $expertiseId]);

    if ($stmt->fetchColumn() !== false) {
        return false;
    }

    $sql = "INSERT INTO `request` (user_id, expertise_id)
            SELECT u.id, :expertise_id
            FROM users u
            INNER JOIN roles r ON r.id = u.role_id
            WHERE u.id = :user_id
              AND r.name = 'client'
              AND u.email_verification_date IS NOT NULL";

    $stmt = $db->prepare($sql);
    $stmt->execute([
        'expertise_id' => $expertiseId,
        'user_id' => $clientId
    ]);

    return $stmt->rowCount() === 1;
}
