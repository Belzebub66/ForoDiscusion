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
if (!$publicationId || $publicationId < 1) {
    flash('error', 'La publicación seleccionada no es válida.');
    redirect('/publications.php');
}

if (!valid_csrf_token($_POST['csrf_token'] ?? null)) {
    flash('error', 'El formulario expiró. Inténtalo nuevamente.');
    redirect('/publication.php?id=' . (int) $publicationId . '#comments');
}

$content = trim(input_string($_POST, 'contenido'));
if ($content === '' || mb_strlen($content) > 5000) {
    flash('error', 'El comentario es obligatorio y no debe superar 5 000 caracteres.');
    redirect('/publication.php?id=' . (int) $publicationId . '#comments');
}

try {
    (new ForumRepository($pdo))->createComment(
        (int) $publicationId,
        (int) $actor['id'],
        $actor['rol'] === 'administrador',
        $content
    );
    flash('success', 'Comentario publicado correctamente.');
} catch (DomainException $exception) {
    flash('error', $exception->getMessage());
}

redirect('/publication.php?id=' . (int) $publicationId . '#comments');
