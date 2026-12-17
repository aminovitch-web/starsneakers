<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$formatMessageDate = static function ($value): string {
    try {
        return (new DateTimeImmutable((string) $value))->format('d/m/Y à H:i');
    } catch (Throwable $exception) {
        return (string) $value;
    }
};

$selectedId = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$createError = $errorMessage !== '' && ($_POST['action'] ?? '') === 'create';
if ($selectedId === false && $errorMessage !== '' && isset($_POST['conversation_id'])) {
    $selectedId = filter_var($_POST['conversation_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
}
$selectedConversation = null;
foreach ($conversations as &$conversation) {
    $conversation['last_message'] = $conversation['messages'] === [] ? null : $conversation['messages'][count($conversation['messages']) - 1];
    if ($selectedId !== false && $selectedId !== null && (int) $conversation['id'] === (int) $selectedId) {
        $selectedConversation = $conversation;
    }
}
unset($conversation);
$openCount = count(array_filter($conversations, static fn ($conversation): bool => $conversation['status'] === 'open'));
$closedCount = count($conversations) - $openCount;
$sitePublicPath = $sitePublicPath ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#09090b">
    <title>Messagerie - Star Sneakers</title>
</head>
<body class="messagerie-body">
<?php require __DIR__ . '/../layouts/header.php'; ?>
<link rel="stylesheet" href="<?= $escape($sitePublicPath) ?>style/home-sections.css">
<link rel="stylesheet" href="<?= $escape($sitePublicPath) ?>style/messagerie.css?v=<?= filemtime(__DIR__ . '/../../public/style/messagerie.css') ?>">

<main class="messagerie-page">
    <nav class="messagerie-breadcrumb" aria-label="Fil d’Ariane">
        <a href="<?= $escape(($siteBasePath ?? '') . '/accueil') ?>">Accueil</a><span aria-hidden="true">/</span><span aria-current="page">Messagerie</span>
    </nav>

    <header class="messagerie-heading">
        <div>
            <p class="messagerie-eyebrow">ASSISTANCE STAR SNEAKERS</p>
            <h1><?= $role === 'client' ? 'Mes conversations' : 'Demandes clients' ?></h1>
            <p class="messagerie-intro">Retrouvez vos échanges avec notre équipe et le suivi de vos demandes.</p>
        </div>
        <?php if ($role === 'client'): ?>
            <button class="messagerie-primary" type="button" data-open-new>＋ Nouvelle demande</button>
        <?php endif; ?>
    </header>

    <?php if ($successMessage !== ''): ?>
        <p class="messagerie-notice" role="status"><?= $escape($successMessage) ?></p>
    <?php endif; ?>
    <?php if ($errorMessage !== ''): ?>
        <p class="messagerie-error" role="alert"><?= $escape($errorMessage) ?></p>
    <?php endif; ?>

    <div class="messagerie-layout<?= $selectedConversation !== null ? ' has-selection' : '' ?><?= $conversations === [] ? ' is-empty' : '' ?>">
        <aside class="conversation-sidebar" aria-label="Liste des conversations">
            <div class="conversation-sidebar-heading">
                <h2><?= $role === 'client' ? 'Vos demandes' : 'Tickets' ?></h2>
                <span class="conversation-count"><?= count($conversations) ?></span>
            </div>

            <label class="conversation-search-label" for="conversation-search">Rechercher une conversation</label>
            <div class="conversation-search-wrap">
                <span aria-hidden="true">⌕</span>
                <input id="conversation-search" type="search" placeholder="Sujet ou message…" autocomplete="off">
            </div>

            <div class="conversation-filters" role="group" aria-label="Filtrer par statut">
                <button type="button" class="is-active" data-status-filter="all" aria-pressed="true">Toutes <span><?= count($conversations) ?></span></button>
                <button type="button" data-status-filter="open" aria-pressed="false">Ouvertes <span><?= $openCount ?></span></button>
                <button type="button" data-status-filter="closed" aria-pressed="false">Clôturées <span><?= $closedCount ?></span></button>
            </div>

            <div class="conversation-list" data-conversation-list>
                <?php foreach ($conversations as $conversation):
                    $lastMessage = $conversation['last_message'];
                    $searchText = mb_strtolower($conversation['subject'] . ' ' . ($lastMessage['body'] ?? ''), 'UTF-8');
                    $isSelected = $selectedConversation !== null && (int) $selectedConversation['id'] === (int) $conversation['id'];
                ?>
                    <a class="conversation-item<?= $isSelected ? ' is-selected' : '' ?>"
                       href="<?= $escape(($siteBasePath ?? '') . '/messagerie/' . (int) $conversation['id']) ?>"
                       data-status="<?= $escape($conversation['status']) ?>"
                       data-search="<?= $escape($searchText) ?>"
                       <?= $isSelected ? 'aria-current="page"' : '' ?>>
                        <span class="conversation-item-top">
                            <strong><?= $escape($conversation['subject']) ?></strong>
                            <span class="conversation-date"><?= $escape($formatMessageDate($lastMessage['created_at'] ?? $conversation['updated_at'])) ?></span>
                        </span>
                        <?php if ($role !== 'client'): ?>
                            <span class="conversation-client"><?= $escape(trim($conversation['first_name'] . ' ' . $conversation['last_name'])) ?> · #<?= (int) $conversation['id'] ?></span>
                        <?php endif; ?>
                        <span class="conversation-preview"><?= $lastMessage !== null ? $escape($lastMessage['body']) : 'Aucun message' ?></span>
                        <span class="status-pill status-<?= $conversation['status'] === 'open' ? 'open' : 'closed' ?>"><?= $conversation['status'] === 'open' ? 'Ouverte' : 'Clôturée' ?></span>
                    </a>
                <?php endforeach; ?>
                <p class="conversation-no-results" data-no-results role="status" hidden>Aucune demande ne correspond à votre recherche.</p>
            </div>

            <?php if ($conversations === []): ?>
                <div class="messagerie-empty-list">
                    <span class="empty-chat-icon" aria-hidden="true">✉</span>
                    <h3>Aucune conversation pour le moment</h3>
                    <p>Votre historique de demandes apparaîtra ici.</p>
                    <?php if ($role === 'client'): ?><button class="text-action" type="button" data-open-new>Créer une demande <span aria-hidden="true">→</span></button><?php endif; ?>
                </div>
            <?php endif; ?>
        </aside>

        <section class="conversation-panel" aria-label="Conversation sélectionnée">
            <?php if ($selectedConversation === null): ?>
                <div class="conversation-welcome">
                    <span class="welcome-icon" aria-hidden="true">✉</span>
                    <h2><?= $conversations === [] ? 'Votre espace d’assistance' : 'Sélectionnez une conversation' ?></h2>
                    <p><?= $conversations === [] ? 'Notre équipe est là pour vous aider. Déposez une demande pour commencer.' : 'Choisissez une demande dans la liste pour consulter son historique.' ?></p>
                    <?php if ($role === 'client' && $conversations === []): ?><button class="messagerie-primary" type="button" data-open-new>＋ Nouvelle demande</button><?php endif; ?>
                </div>
            <?php else:
                $threadOpen = $selectedConversation['status'] === 'open';
            ?>
                <div class="thread-heading">
                    <a class="thread-back" href="<?= $escape(($siteBasePath ?? '') . '/messagerie') ?>" aria-label="Retour à la liste des conversations">← <span>Toutes les conversations</span></a>
                    <div class="thread-title-row">
                        <div>
                            <p class="thread-ticket-number">DEMANDE #<?= (int) $selectedConversation['id'] ?></p>
                            <h2><?= $escape($selectedConversation['subject']) ?></h2>
                            <?php if ($role !== 'client'): ?><p class="thread-client-line"><?= $escape(trim($selectedConversation['first_name'] . ' ' . $selectedConversation['last_name'])) ?> · <?= $escape($selectedConversation['email']) ?></p><?php endif; ?>
                        </div>
                        <span class="status-pill status-<?= $threadOpen ? 'open' : 'closed' ?>"><?= $threadOpen ? 'Ouverte' : 'Clôturée' ?></span>
                    </div>
                </div>

                <div class="thread-messages" role="log" aria-label="Historique des messages" aria-relevant="additions">
                    <?php $previousDate = ''; foreach ($selectedConversation['messages'] as $message):
                        $dateLabel = (new DateTimeImmutable($message['created_at']))->format('d/m/Y');
                        $isClientMessage = ($selectedConversation['client_user_id'] !== null && $message['sender_user_id'] !== null && (int) $message['sender_user_id'] === (int) $selectedConversation['client_user_id']) || ($selectedConversation['client_user_id'] === null && $message['sender_user_id'] === null && $message['sender_role'] === 'visiteur');
                        $author = $isClientMessage ? ($role === 'client' ? 'Vous' : trim($message['first_name'] . ' ' . $message['last_name'])) : 'Équipe Star Sneakers';
                    ?>
                        <?php if ($dateLabel !== $previousDate): ?><p class="thread-date-divider"><span><?= $escape($dateLabel) ?></span></p><?php $previousDate = $dateLabel; endif; ?>
                        <article class="message-row<?= $isClientMessage ? ' message-from-client' : ' message-from-support' ?>">
                            <div class="message-bubble">
                                <p class="message-author"><?= $escape($author) ?><?= !$isClientMessage && $role !== 'client' ? ' · ' . $escape($message['sender_role']) : '' ?></p>
                                <p class="message-content"><?= nl2br($escape($message['body'])) ?></p>
                                <time datetime="<?= $escape(date(DATE_ATOM, strtotime((string) $message['created_at']))) ?>"><?= $escape((new DateTimeImmutable($message['created_at']))->format('H:i')) ?></time>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <div class="thread-composer">
                    <?php if (in_array($role, ['expert', 'content_creator'], true) && $threadOpen): ?>
                        <form class="reply-form" method="post" action="<?= $escape(($siteBasePath ?? '') . '/messagerie/' . (int) $selectedConversation['id']) ?>">
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                            <input type="hidden" name="action" value="reply">
                            <input type="hidden" name="conversation_id" value="<?= (int) $selectedConversation['id'] ?>">
                            <label class="visually-hidden" for="reply-<?= (int) $selectedConversation['id'] ?>">Votre réponse</label>
                            <textarea id="reply-<?= (int) $selectedConversation['id'] ?>" name="body" rows="3" maxlength="5000" placeholder="Écrire une réponse…" required></textarea>
                            <div class="composer-actions"><span>Les réponses sont envoyées par e-mail au client.</span><button class="messagerie-primary" type="submit">Envoyer la réponse <span aria-hidden="true">↑</span></button></div>
                        </form>
                        <form class="close-ticket-form" method="post" action="<?= $escape(($siteBasePath ?? '') . '/messagerie/' . (int) $selectedConversation['id']) ?>">
                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>"><input type="hidden" name="action" value="close"><input type="hidden" name="conversation_id" value="<?= (int) $selectedConversation['id'] ?>">
                            <button type="submit" class="close-ticket-button">Clôturer cette demande</button>
                        </form>
                    <?php elseif (!$threadOpen): ?>
                        <p class="thread-closed-note"><span aria-hidden="true">✓</span> Cette demande est clôturée. Il n’est plus possible d’y répondre.</p>
                    <?php else: ?>
                        <p class="thread-waiting-note">Votre demande a bien été transmise. Notre équipe vous répondra ici.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>

<?php if ($role === 'client'): ?>
    <dialog class="new-request-dialog" aria-labelledby="new-request-title" <?= $createError ? 'data-auto-open' : '' ?>>
        <form method="post" action="<?= $escape(($siteBasePath ?? '') . '/messagerie') ?>" class="new-request-form">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>"><input type="hidden" name="action" value="create">
            <div class="dialog-heading"><div><p class="messagerie-eyebrow">SERVICE CLIENT</p><h2 id="new-request-title">Nouvelle demande</h2></div><button class="dialog-close" type="button" data-close-dialog aria-label="Fermer">×</button></div>
            <p class="dialog-intro">Décrivez votre besoin, notre équipe vous répondra dans cette conversation.</p>
            <?php if ($createError): ?><p class="messagerie-error dialog-error" role="alert" tabindex="-1"><?= $escape($errorMessage) ?></p><?php endif; ?>
            <label for="message-subject">Sujet</label>
            <input id="message-subject" name="subject" type="text" maxlength="255" value="<?= $escape($subject) ?>" placeholder="Ex. Question sur ma commande" required>
            <label for="message-body">Votre demande</label>
            <textarea id="message-body" name="body" rows="6" maxlength="5000" placeholder="Expliquez-nous comment nous pouvons vous aider…" required><?= $escape($body) ?></textarea>
            <div class="dialog-actions"><button class="dialog-cancel" type="button" data-close-dialog>Annuler</button><button class="messagerie-primary" type="submit">Envoyer la demande <span aria-hidden="true">→</span></button></div>
        </form>
    </dialog>
<?php endif; ?>

<footer class="home-footer"><div class="home-footer-grid"><div><a href="<?= $escape(($siteBasePath ?? '') . '/accueil') ?>"><img src="<?= $escape($sitePublicPath) ?>images/starsneakers/logo-star-sneakers.png?v=2" alt="Star Sneakers" loading="lazy"></a><p>L'esprit du basket, la culture sneaker.</p></div><div><h2>Navigation</h2><a href="<?= $escape(($siteBasePath ?? '') . '/accueil') ?>">Accueil</a><a href="<?= $escape(($siteBasePath ?? '') . '/catalogue') ?>">Catalogue</a><a href="<?= $escape(($siteBasePath ?? '') . '/a-propos') ?>">À propos</a></div><div><h2>Services</h2><a href="<?= $escape(($siteBasePath ?? '') . '/demander-expertise') ?>">Demander une expertise</a><a href="<?= $escape(($siteBasePath ?? '') . '/mes-expertises') ?>">Mes expertises</a><a href="<?= $escape(($siteBasePath ?? '') . '/messagerie') ?>">Messagerie</a></div><div><h2>Informations</h2><a href="<?= $escape(($siteBasePath ?? '') . '/contact') ?>">Contact</a><a href="<?= $escape(($siteBasePath ?? '') . '/mentions-legales') ?>">Mentions légales</a></div></div><p class="home-copyright">&copy; <?= date('Y') ?> Star Sneakers. Tous droits réservés.</p></footer>
<script src="<?= $escape($sitePublicPath) ?>js/messagerie.js?v=1" defer></script>
</body>
</html>
