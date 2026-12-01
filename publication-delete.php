<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
$actor = require_login($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Método no permitido.');
}

if (!valid_csrf_token($_POST['csrf_token'] ?? null)) {
    flash('error', 'El formulario expiró. Inténtalo nuevamente.');
    redirect('/publications.php');
}

$id = filter_var(input_string($_POST, 'id'), FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    flash('error', 'La publicación seleccionada no es válida.');
    redirect('/publications.php');
}

try {
    $attachmentRepository = new AttachmentRepository($pdo);
    $attachments = $attachmentRepository->forPublication((int) $id);
    (new ForumRepository($pdo))->deletePublication(
        (int) $id,
        (int) $actor['id'],
        $actor['rol'] === 'administrador'
    );
    $storage = new AttachmentStorage();
    $cleanupFailed = false;
    foreach ($attachments as $attachment) {
        try {
            $storage->remove($attachment['clave_almacenamiento']);
        } catch (RuntimeException $exception) {
            $cleanupFailed = true;
            error_log($exception->getMessage());
        }
    }
    if ($cleanupFailed) {
        flash('error', 'La publicación fue eliminada, pero no se pudieron eliminar todos los archivos físicos.');
    } else {
        flash('success', 'Publicación y sus comentarios y adjuntos eliminados correctamente.');
    }
} catch (DomainException $exception) {
    flash('error', $exception->getMessage());
}

redirect('/publications.php');
