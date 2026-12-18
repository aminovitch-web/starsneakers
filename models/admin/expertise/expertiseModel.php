
    
  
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
    $sql = "SELECT e.id, e.brand, e.model, e.size, e.description, e.status,
                   e.result, e.observations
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
    $sql = "SELECT e.id, e.brand, e.model, e.size, e.description, e.status,
                   e.result, e.observations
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
              AND EXISTS (
                  SELECT 1
                  FROM `request` req
                  INNER JOIN users c ON c.id = req.user_id
                  INNER JOIN roles cr ON cr.id = c.role_id
                  WHERE req.expertise_id = e.id
                    AND cr.name = 'client'
                    AND c.email_verification_date IS NOT NULL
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

    $sql = "SELECT e.id, e.brand, e.model, e.size, e.description, e.status,
                   e.result, e.observations
            FROM expertise e
            INNER JOIN $relation a ON a.expertise_id = e.id
            WHERE e.id = :expertise_id AND a.user_id = :user_id";

    $stmt = $db->prepare($sql);
    $stmt->execute(['expertise_id' => $expertiseId, 'user_id' => $userId]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}


// Récupère le client confirmé et unique associé à la demande.
function getExpertiseRecipient(PDO $db, int $expertiseId): array|false
{
    $sql = "SELECT u.first_name, u.email, u.email_verification_date, r.name AS role_name
            FROM `request` req
            LEFT JOIN users u ON u.id = req.user_id
            LEFT JOIN roles r ON r.id = u.role_id
            WHERE req.expertise_id = :expertise_id
            LIMIT 2";

    $stmt = $db->prepare($sql);
    $stmt->execute(['expertise_id' => $expertiseId]);
    $recipients = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($recipients) !== 1) {
        return false;
    }

    $recipient = $recipients[0];
    if ($recipient['role_name'] !== 'client' || $recipient['email_verification_date'] === null) {
        return false;
    }

    return ['first_name' => $recipient['first_name'], 'email' => $recipient['email']];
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

// Attribue une demande d'expertise à un expert.
function assignExpertToExpertise(
    PDO $db,
    int $expertiseId,
    int $expertId
): bool {
    $db->beginTransaction();

    try {

        // Verrouille la demande pendant son attribution.
        $stmt = $db->prepare(
            "SELECT id
             FROM expertise
             WHERE id = :id
               AND status = 'pending'
             FOR UPDATE"
        );

        $stmt->execute([
            'id' => $expertiseId
        ]);

        if ($stmt->fetchColumn() === false) {
            $db->rollBack();
            return false;
        }

        // Vérifie le rôle de l'expert, l'existence du client
        // et l'absence d'une attribution précédente.
        $sql = "INSERT INTO assess (user_id, expertise_id)
                SELECT u.id, e.id
                FROM users u
                INNER JOIN roles r ON r.id = u.role_id
                INNER JOIN expertise e ON e.id = :expertise_id
                WHERE u.id = :user_id
                  AND r.name = 'expert'
                  AND u.email_verification_date IS NOT NULL
                  AND EXISTS (
                      SELECT 1
                      FROM `request` req
                      INNER JOIN users c ON c.id = req.user_id
                      INNER JOIN roles cr ON cr.id = c.role_id
                      WHERE req.expertise_id = e.id
                        AND cr.name = 'client'
                        AND c.email_verification_date IS NOT NULL
                  )
                  AND NOT EXISTS (
                      SELECT 1
                      FROM assess a
                      WHERE a.expertise_id = e.id
                  )";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            'expertise_id' => $expertiseId,
            'user_id' => $expertId
        ]);

        // Vérifie l'insertion et met à jour le statut.
        if (
            $stmt->rowCount() !== 1 ||
            !updateExpertiseStatus(
                $db,
                $expertiseId,
                $expertId,
                'in_progress'
            )
        ) {
            $db->rollBack();
            return false;
        }

        $db->commit();

        return true;

    } catch (Throwable $exception) {

        if ($db->inTransaction()) {
            $db->rollBack();
        }

        throw $exception;
    }
}

// Modifie le statut d'une expertise attribuée à un expert.
function updateExpertiseStatus(
    PDO $db,
    int $expertiseId,
    int $expertId,
    string $newStatus,
    ?string $result = null,
    ?string $observations = null
): bool {
    // Vérifie qu'une transaction est active.
    if (!$db->inTransaction()) {
        throw new LogicException(
            'Une transaction est nécessaire.'
        );
    }

    // Autorise uniquement les transitions prévues.
    $previousStatus = match ($newStatus) {

        'in_progress' => 'pending',

        'completed' => 'in_progress',

        default => throw new InvalidArgumentException(
            'Statut non autorisé.'
        )
    };

    $fields = 'e.status = :new_status';
    $parameters = [
        'new_status' => $newStatus,
        'expertise_id' => $expertiseId,
        'previous_status' => $previousStatus,
        'user_id' => $expertId
    ];

    if ($newStatus === 'completed') {
        if (!in_array($result, ['authentic', 'not_authentic'], true) || $observations === null) {
            throw new InvalidArgumentException('Le résultat et les observations sont requis.');
        }

        $fields .= ', e.result = :result, e.observations = :observations';
        $parameters['result'] = $result;
        $parameters['observations'] = $observations;
    }

    // Vérifie le statut actuel et l'attribution de l'expert.
    $sql = "UPDATE expertise e
            SET $fields
            WHERE e.id = :expertise_id
              AND e.status = :previous_status
              AND EXISTS (
                  SELECT 1
                  FROM assess a
                  INNER JOIN users u ON u.id = a.user_id
                  INNER JOIN roles r ON r.id = u.role_id
                  WHERE a.expertise_id = e.id
                    AND a.user_id = :user_id
                    AND r.name = 'expert'
                    AND u.email_verification_date IS NOT NULL
              )";

    if ($result === 'not_authentic') {
        $sql .= " AND NOT EXISTS (
                      SELECT 1 FROM `make` m WHERE m.expertise_id = e.id
                  )";
    }

    $stmt = $db->prepare($sql);
    $stmt->execute($parameters);

    return $stmt->rowCount() === 1;
}
