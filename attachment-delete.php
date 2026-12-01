<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
$actor = require_login($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Método no permitido.');
}

$attachmentId = filter_var(input_string($_POST, 'id'), FILTER_VALIDATE_INT);
if (!$attachmentId || $attachmentId < 1) {
    flash('error', 'El archivo seleccionado no es válido.');
    redirect('/publications.php');
}

if (!valid_csrf_token($_POST['csrf_token'] ?? null)) {
    flash('error', 'El formulario expiró. Inténtalo nuevamente.');
    redirect('/publications.php');
}

$repository = new AttachmentRepository($pdo);
try {
    $attachment = $repository->delete(
        (int) $attachmentId,
        (int) $actor['id'],
        $actor['rol'] === 'administrador'
    );
    (new AttachmentStorage())->remove($attachment['clave_almacenamiento']);
    flash('success', 'Archivo adjunto eliminado correctamente.');
} catch (DomainException $exception) {
    flash('error', $exception->getMessage());
    redirect('/publications.php');
} catch (RuntimeException $exception) {
    flash('error', 'Se eliminó el registro, pero ocurrió un problema al eliminar el archivo físico.');
    error_log($exception->getMessage());
}

redirect('/publication.php?id=' . (int) $attachment['publicacion_id'] . '#attachments');
