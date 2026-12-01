<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
$actor = require_login($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Método no permitido.');
}

$publicationId = filter_var(input_string($_POST, 'publication_id'), FILTER_VALIDATE_INT);
$commentId = filter_var(input_string($_POST, 'comment_id'), FILTER_VALIDATE_INT);
if (!$publicationId || $publicationId < 1 || !$commentId || $commentId < 1) {
    flash('error', 'El comentario seleccionado no es válido.');
    redirect('/publications.php');
}

if (!valid_csrf_token($_POST['csrf_token'] ?? null)) {
    flash('error', 'El formulario expiró. Inténtalo nuevamente.');
    redirect('/publication.php?id=' . (int) $publicationId . '#comments');
}

try {
    (new ForumRepository($pdo))->deleteComment(
        (int) $commentId,
        (int) $actor['id'],
        $actor['rol'] === 'administrador'
    );
    flash('success', 'Comentario eliminado correctamente.');
} catch (DomainException $exception) {
    flash('error', $exception->getMessage());
}

redirect('/publication.php?id=' . (int) $publicationId . '#comments');
