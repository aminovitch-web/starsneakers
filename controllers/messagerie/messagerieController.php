<?php // Ouvre le contrôleur du module de messagerie.

require_once __DIR__ . '/../../models/messagerie/messagerieModel.php'; // Charge les requêtes SQL du module.
require_once __DIR__ . '/../../models/admin/expertise/expertiseModel.php'; // Réutilise la vérification du compte et du rôle.
require_once __DIR__ . '/../../models/account/userModel.php';
require_once __DIR__ . '/../../services/mail.php';

function messagerieFail(int $status, string $message): never // Termine une requête avec un statut HTTP contrôlé.
{ // Ouvre la fonction d'erreur.
    http_response_code($status); // Définit le code HTTP de réponse.
    header('Content-Type: text/plain; charset=UTF-8'); // Indique que le message d'erreur est du texte.
    exit($message); // Affiche une erreur sans détail technique.
} // Termine la fonction d'erreur.

function messagerieRequireActor(PDO $db): array // Vérifie la méthode, la connexion et le rôle autorisé.
{ // Ouvre la fonction de vérification d'accès.
    header('Cache-Control: no-store'); // Empêche la mise en cache des conversations privées.
    $method = $_SERVER['REQUEST_METHOD'] ?? ''; // Récupère la méthode HTTP actuelle.
    if (!in_array($method, ['GET', 'POST'], true)) { // Refuse les méthodes non prises en charge.
        header('Allow: GET, POST'); // Indique les méthodes acceptées.
        messagerieFail(405, 'Méthode non autorisée.'); // Termine avec une erreur 405.
    } // Termine le contrôle de méthode.
    $userId = $_SESSION['user_id'] ?? null; // Récupère l'identifiant de session.
    if (!is_int($userId) || $userId < 1) { // Vérifie que le visiteur est connecté.
        header('Location: ' . getApplicationBasePath() . '/connexion', true, 303); // Redirige un visiteur anonyme vers la connexion.
        exit; // Interrompt le contrôleur après la redirection.
    } // Termine le contrôle de connexion.
    try { // Protège l'accès à la base pendant la vérification du compte.
        $actor = getExpertiseAccountById($db, $userId); // Recharge le rôle actuel depuis la base.
    } catch (Throwable $exception) { // Intercepte une erreur lors de la lecture du compte.
        error_log('Erreur pendant la vérification du compte de messagerie.'); // Écrit un message technique sans données privées.
        messagerieFail(500, 'La messagerie est momentanément indisponible.'); // Affiche une erreur générique.
    } // Termine la protection de la requête de compte.
    $allowedRoles = ['client', 'expert', 'content_creator']; // Définit les seuls rôles autorisés dans la messagerie.
    if ($actor === false || (int) $actor['role_id'] !== (int) ($_SESSION['role_id'] ?? 0) || !in_array($actor['role_name'], $allowedRoles, true)) { // Vérifie le rôle confirmé et sa correspondance avec la session.
        messagerieFail(403, 'Accès interdit.'); // Refuse les autres rôles.
    } // Termine le contrôle des rôles.
    if ($method === 'POST') { // Protège les opérations qui modifient la messagerie.
        $csrfToken = $_SESSION['csrfToken'] ?? ''; // Récupère le jeton de session.
        $submittedToken = $_POST['csrf_token'] ?? ''; // Récupère le jeton envoyé par le formulaire.
        if (!is_string($csrfToken) || $csrfToken === '' || !is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) { // Compare les jetons contre les attaques CSRF.
            messagerieFail(403, 'Requête invalide. Recharge la page et réessaie.'); // Refuse les formulaires non valides.
        } // Termine la validation CSRF.
    } elseif (!isset($_SESSION['csrfToken']) || !is_string($_SESSION['csrfToken'])) { // Prépare un jeton pour l'affichage du formulaire.
        $_SESSION['csrfToken'] = bin2hex(random_bytes(32)); // Crée un jeton aléatoire associé à la session.
    } // Termine la préparation CSRF.
    return $actor; // Renvoie le compte vérifié au contrôleur.
} // Termine la fonction de vérification d'accès.

function messagerieReadText(string $field, int $maxLength): string // Valide un champ texte envoyé par un formulaire.
{ // Ouvre la fonction de validation des champs.
    $value = $_POST[$field] ?? ''; // Récupère la valeur du formulaire.
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) { // Refuse une valeur non textuelle ou invalide en UTF-8.
        throw new InvalidArgumentException('Le formulaire contient un champ invalide.'); // Signale une erreur de validation.
    } // Termine le contrôle du type et de l'encodage.
    $value = trim($value); // Retire les espaces au début et à la fin.
    if ($value === '' || mb_strlen($value, 'UTF-8') > $maxLength || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value)) { // Vérifie que le texte est présent, assez court et sans caractères de contrôle.
        throw new InvalidArgumentException('Le sujet ou le message est vide ou trop long.'); // Signale une entrée non valide.
    } // Termine le contrôle de longueur et de contenu.
    return $value; // Renvoie le texte nettoyé.
} // Termine la fonction de validation des champs.

function messagerieTakeFlash(): string // Récupère le message temporaire après une redirection.
{ // Ouvre la fonction de lecture du message temporaire.
    $message = $_SESSION['messagerie_flash'] ?? ''; // Lit le message sauvegardé en session.
    unset($_SESSION['messagerie_flash']); // Supprime le message pour qu'il ne s'affiche qu'une fois.
    return is_string($message) ? $message : ''; // Renvoie un texte valide.
} // Termine la fonction de lecture du message temporaire.

function messagerieRedirect(): never // Redirige après un envoi réussi pour éviter une double soumission.
{ // Ouvre la fonction de redirection.
    header('Location: ?page=messagerie', true, 303); // Redirige vers la liste des conversations.
    exit; // Interrompt la requête après la redirection.
} // Termine la fonction de redirection.

function handleContact(PDO $db): void
{
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if (!in_array($method, ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        messagerieFail(405, 'Méthode non autorisée.');
    }

    header('Cache-Control: no-store');
    if (!isset($_SESSION['csrfToken']) || !is_string($_SESSION['csrfToken'])) {
        $_SESSION['csrfToken'] = bin2hex(random_bytes(32));
    }
    $csrfToken = $_SESSION['csrfToken'];
    $successMessage = $_SESSION['contact_flash'] ?? '';
    unset($_SESSION['contact_flash']);
    $errorMessage = '';
    $subjectOptions = [
        'commande' => 'Ma commande',
        'sneakers' => 'Informations sur une paire',
        'expertise' => 'Expertise et authentification',
        'certificat' => 'Certificat d’authenticité',
        'remboursement' => 'Retour et remboursement',
        'autre' => 'Autre demande',
    ];
    $contactData = ['nom' => '', 'prenom' => '', 'email' => '', 'sujet' => '', 'message' => ''];
    $contactIdentityLocked = false;
    $clientUserId = null;

    $sessionUserId = $_SESSION['user_id'] ?? null;
    if (is_int($sessionUserId) && $sessionUserId > 0) {
        try {
            $actor = getExpertiseAccountById($db, $sessionUserId);
            if ($actor !== false &&
                (int) $actor['role_id'] === (int) ($_SESSION['role_id'] ?? 0) &&
                $actor['role_name'] === 'client') {
                $account = getActiveUserById($db, $sessionUserId);
                if ($account !== false) {
                    $clientUserId = $sessionUserId;
                    $contactIdentityLocked = true;
                    $contactData['nom'] = $account['last_name'];
                    $contactData['prenom'] = $account['first_name'];
                    $contactData['email'] = $account['email'];
                }
            }
        } catch (Throwable $exception) {
            error_log('Erreur pendant le chargement du formulaire de contact.');
            http_response_code(500);
            $errorMessage = 'Le formulaire de contact est momentanément indisponible.';
        }
    }

    if ($method === 'POST' && $errorMessage === '') {
        foreach (array_keys($contactData) as $field) {
            $value = $_POST[$field] ?? '';
            if (is_string($value) && mb_check_encoding($value, 'UTF-8')) {
                $contactData[$field] = trim($value);
            }
        }

        $submittedToken = $_POST['csrf_token'] ?? '';
        if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
            http_response_code(403);
            $errorMessage = 'Le formulaire a expiré. Recharge la page et réessaie.';
        } else {
            try {
                if ($contactIdentityLocked) {
                    $account = getActiveUserById($db, (int) $clientUserId);
                    if ($account === false) {
                        throw new RuntimeException('Le compte connecté n’est plus disponible.');
                    }
                    $contactData['nom'] = $account['last_name'];
                    $contactData['prenom'] = $account['first_name'];
                    $contactData['email'] = $account['email'];
                    $_POST['nom'] = $account['last_name'];
                    $_POST['prenom'] = $account['first_name'];
                    $_POST['email'] = $account['email'];
                }

                $lastName = messagerieReadText('nom', 100);
                $firstName = messagerieReadText('prenom', 100);
                $email = messagerieReadText('email', 254);
                $subjectKey = messagerieReadText('sujet', 30);
                $messageBody = messagerieReadText('message', 5000);
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new InvalidArgumentException('Saisis une adresse e-mail valide.');
                }
                if (!isset($subjectOptions[$subjectKey])) {
                    throw new InvalidArgumentException('Sélectionne un sujet valide.');
                }
                if (($_POST['confidentialite'] ?? '') !== '1') {
                    throw new InvalidArgumentException('Confirme la lecture des informations de confidentialité.');
                }

                $guestName = trim($firstName . ' ' . $lastName);
                createMessagingConversation(
                    $db,
                    $clientUserId,
                    $subjectOptions[$subjectKey],
                    $messageBody,
                    $clientUserId === null ? $guestName : null,
                    $clientUserId === null ? $email : null
                );
                $_SESSION['contact_flash'] = $clientUserId === null
                    ? 'Merci, ton message a été transmis. Le service client pourra te répondre à l’adresse indiquée.'
                    : 'Merci, ta demande a été enregistrée dans la messagerie de ton compte.';
                header('Location: ?page=contact', true, 303);
                exit;
            } catch (InvalidArgumentException $exception) {
                http_response_code(422);
                $errorMessage = $exception->getMessage();
            } catch (Throwable $exception) {
                error_log('Erreur pendant l’enregistrement d’un message de contact.');
                http_response_code(500);
                $errorMessage = 'Ton message n’a pas pu être enregistré. Réessaie dans quelques instants.';
            }
        }
    }

    require __DIR__ . '/../../views/contact/contact.php';
}

function sendMessagingReplyNotification(PDO $db, int $replyId, string $appUrl): bool
{
    try {
        $ticket = getMessagingReplyNotification($db, $replyId);
        if ($ticket === false || !filter_var($ticket['email'], FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $ticketId = (int) $ticket['ticket_id'];
        $ticketUrl = rtrim($appUrl, '/') . '/?page=' .
            ($ticket['client_user_id'] === null ? 'contact' : 'messagerie#conversation-' . $ticketId);
        ob_start();
        try {
            require __DIR__ . '/../../views/messagerie/emails/reply.php';
        } finally {
            $message = ob_get_clean();
        }

        if (sendEmail($ticket['email'], 'Nouvelle réponse au ticket #' . $ticketId, $message)) {
            return true;
        }
    } catch (Throwable $exception) {
        // La réponse est déjà enregistrée. L’échec d’envoi ne doit pas annuler le message.
    }

    error_log('Échec de la notification de messagerie pour la réponse #' . $replyId);
    return false;
}

function handleMessagerie(PDO $db, string $appUrl): void // Affiche la messagerie et traite les formulaires.
{ // Ouvre le point d'entrée de la messagerie.
    $actor = messagerieRequireActor($db); // Autorise seulement les clients, experts et créateurs de contenu.
    $role = $actor['role_name']; // Mémorise le rôle validé pour choisir l'action autorisée.
    $userId = (int) $actor['id']; // Mémorise l'identifiant du compte connecté.
    $csrfToken = $_SESSION['csrfToken']; // Transmet le jeton à la vue.
    $errorMessage = ''; // Initialise le message d'erreur affiché dans la vue.
    $successMessage = ''; // Initialise le message de succès affiché dans la vue.
    $subject = ''; // Initialise le sujet saisi par le client.
    $body = ''; // Initialise le contenu saisi dans le formulaire.
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') { // Traite le formulaire envoyé.
        $action = $_POST['action'] ?? ''; // Identifie si le client crée ou si le support répond.
        try { // Valide le contenu envoyé avant l'accès au modèle.
            if ($role === 'client' && $action === 'create') { // Autorise un client à déposer une demande.
                $subject = messagerieReadText('subject', 255); // Valide le sujet de la demande.
                $body = messagerieReadText('body', 5000); // Valide le message initial.
                createMessagingConversation($db, $userId, $subject, $body); // Enregistre la conversation et son premier message.
                $_SESSION['messagerie_flash'] = 'Votre demande a bien été envoyée.'; // Prépare la confirmation à afficher.
                messagerieRedirect(); // Termine avec une redirection après l'envoi.
            } elseif (in_array($role, ['expert', 'content_creator'], true) && $action === 'reply') { // Réserve les réponses aux experts et créateurs de contenu.
                $conversationValue = $_POST['conversation_id'] ?? ''; // Récupère l'identifiant de conversation du formulaire.
                $conversationId = is_string($conversationValue) ? filter_var($conversationValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false; // Valide l'identifiant comme entier positif.
                if ($conversationId === false) { // Vérifie que l'identifiant est valide.
                    throw new InvalidArgumentException('La conversation sélectionnée est invalide.'); // Refuse un identifiant incorrect.
                } // Termine la validation de l'identifiant.
                $body = messagerieReadText('body', 5000); // Valide le texte de la réponse.
                $replyId = createMessagingReply($db, (int) $conversationId, $userId, $body);
                if ($replyId === false) { // Ajoute une réponse seulement si le fil est ouvert.
                    http_response_code(409); // Signale une conversation fermée ou inexistante.
                    $errorMessage = 'Cette conversation est fermée ou introuvable.'; // Prépare le message d'erreur destiné à l'utilisateur.
                } else { // Continue si la réponse a bien été enregistrée.
                    $emailSent = sendMessagingReplyNotification($db, $replyId, $appUrl);
                    $_SESSION['messagerie_flash'] = $emailSent
                        ? 'Votre réponse a été enregistrée et le client a été notifié par e-mail.'
                        : 'Votre réponse a été enregistrée. L’e-mail de notification n’a pas pu être envoyé.';
                    messagerieRedirect(); // Termine avec une redirection après l'envoi.
                } // Termine le traitement du retour du modèle.
            } elseif (in_array($role, ['expert', 'content_creator'], true) && $action === 'close') { // Réserve la fermeture aux experts et créateurs de contenu.
                $conversationValue = $_POST['conversation_id'] ?? ''; // Récupère l'identifiant de conversation du formulaire.
                $conversationId = is_string($conversationValue) ? filter_var($conversationValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false; // Valide l'identifiant comme entier positif.
                if ($conversationId === false) { // Vérifie que l'identifiant est valide.
                    throw new InvalidArgumentException('La conversation sélectionnée est invalide.'); // Refuse un identifiant incorrect.
                } // Termine la validation de l'identifiant.
                if (!closeMessagingConversation($db, (int) $conversationId)) { // Ferme seulement une conversation qui est encore ouverte.
                    http_response_code(409); // Signale que la conversation est déjà fermée ou introuvable.
                    $errorMessage = 'Cette conversation est déjà fermée ou introuvable.'; // Prépare une erreur compréhensible.
                } else { // Continue quand la fermeture a réussi.
                    $_SESSION['messagerie_flash'] = 'La conversation a été fermée.'; // Prépare la confirmation à afficher.
                    messagerieRedirect(); // Recharge la messagerie après la fermeture.
                } // Termine le traitement de la fermeture.
            } else { // Refuse les actions incompatibles avec le rôle.
                messagerieFail(403, 'Cette action n’est pas autorisée.'); // Empêche un client de répondre ou un membre du support d'ouvrir une demande.
            } // Termine la vérification du rôle et de l'action.
        } catch (InvalidArgumentException $exception) { // Récupère les erreurs de saisie.
            http_response_code(422); // Signale que le formulaire doit être corrigé.
            $errorMessage = $exception->getMessage(); // Transmet une explication de validation à la vue.
        } catch (Throwable $exception) { // Récupère les erreurs techniques du modèle.
            error_log('Erreur pendant le traitement d’un message de messagerie.'); // Consigne l'erreur sans exposer de détail privé.
            http_response_code(500); // Signale une erreur interne.
            $errorMessage = 'Impossible d’enregistrer le message pour le moment.'; // Affiche un message générique.
        } // Termine la gestion des erreurs d'envoi.
    } // Termine le traitement POST.
    try { // Charge les conversations accessibles au compte.
        $conversations = $role === 'client' ? getMessagingConversations($db, $userId) : getMessagingConversations($db); // Restreint les clients à leurs demandes et laisse le support consulter toutes les demandes.
        foreach ($conversations as &$conversation) { // Parcourt les conversations pour charger leur fil.
            $conversation['messages'] = getMessagingMessages($db, (int) $conversation['id']); // Ajoute les messages de cette conversation.
        } // Termine le chargement des fils.
        unset($conversation); // Supprime la référence de boucle pour éviter une modification accidentelle.
    } catch (Throwable $exception) { // Récupère les erreurs pendant le chargement des conversations.
        error_log('Erreur pendant le chargement de la messagerie.'); // Consigne une erreur sans contenu utilisateur.
        messagerieFail(500, 'Impossible de charger la messagerie. Vérifie que la migration de la base a été exécutée.'); // Informe qu'une migration manquante peut empêcher l'affichage.
    } // Termine la gestion des erreurs de lecture.
    $successMessage = messagerieTakeFlash(); // Récupère une confirmation après une redirection.
    require __DIR__ . '/../../views/messagerie/index.php'; // Affiche la vue de messagerie.
} // Termine le point d'entrée de la messagerie.
