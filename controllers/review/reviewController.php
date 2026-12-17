<?php

require_once __DIR__ . '/../catalog/commerceControllerHelpers.php';
require_once __DIR__ . '/../../models/review/reviewModel.php';

function handleReview(PDO $db): void
{
    $userId = requireCatalogUser();
    $csrfToken = getCatalogCsrfToken();
    $error = '';
    $submittedComment = '';
    $submittedRating = 0;

    $orderId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $postedOrderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
        if ($postedOrderId !== false && $postedOrderId !== null) {
            $orderId = $postedOrderId;
        }
    }

    $order = $orderId !== false && $orderId !== null && $orderId > 0
        ? getReviewableOrder($db, $userId, $orderId)
        : null;
    $review = $order === null ? null : getReviewByOrderId($db, (int) $order['id']);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!validateCatalogCsrf()) {
            http_response_code(400);
            $error = 'Le formulaire a expiré. Rechargez la page et réessayez.';
        } elseif ($order === null) {
            http_response_code(404);
            $error = 'Commande introuvable, non validée ou non accessible.';
        } elseif ($review !== null && $review['rating'] !== null) {
            $error = 'Un avis a déjà été laissé pour cette commande.';
        } else {
            $submittedComment = trim((string) ($_POST['comment'] ?? ''));
            $ratingValue = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
            $submittedRating = $ratingValue === false || $ratingValue === null ? 0 : $ratingValue;

            if ($submittedComment === '' || mb_strlen($submittedComment) > 5000) {
                $error = 'Écris un commentaire (5000 caractères maximum).';
            } elseif ($submittedRating < 1 || $submittedRating > 5) {
                $error = 'Choisis une note entre 1 et 5.';
            } else {
                try {
                    if ($review !== null) {
                        updateOrderReview($db, (int) $order['id'], $submittedComment, $submittedRating);
                    } else {
                        createOrderReview($db, (int) $order['id'], $submittedComment, $submittedRating);
                    }
                    header('Location: ?page=review&id=' . (int) $order['id'] . '&sent=1', true, 303);
                    exit;
                } catch (PDOException $exception) {
                    if ($exception->getCode() === '23000') {
                        $error = 'Un avis existe déjà pour cette commande.';
                        $review = getReviewByOrderId($db, (int) $order['id']);
                    } else {
                        error_log('Erreur SQL pendant la création d’un avis.');
                        http_response_code(500);
                        $error = 'L’avis n’a pas pu être enregistré. Réessaie.';
                    }
                }
            }
        }
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $review !== null && $review['rating'] === null) {
        $submittedComment = $review['comment'];
    }

    $sent = ($_GET['sent'] ?? '') === '1';
    require __DIR__ . '/../../views/review/review.php';
}
