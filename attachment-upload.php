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
    redirect('/publication.php?id=' . (int) $publicationId . '#attachments');
}

$repository = new AttachmentRepository($pdo);
$isAdmin = $actor['rol'] === 'administrador';
if (!$repository->canManagePublication((int) $publicationId, (int) $actor['id'], $isAdmin)) {
    http_response_code(403);
    exit('No tienes permiso para adjuntar archivos a esta publicación.');
}

$upload = $_FILES['archivo'] ?? null;
if (!is_array($upload)) {
    flash('error', 'Selecciona un archivo para adjuntar.');
    redirect('/publication.php?id=' . (int) $publicationId . '#attachments');
}

$storage = new AttachmentStorage();
$storedKey = null;
try {
    $file = $storage->inspect($upload);
    $storedKey = $storage->store($file);
    $repository->add(
        (int) $publicationId,
        (int) $actor['id'],
        $file['name'],
        $storedKey,
        $file['mime_type'],
        $file['size']
    );
    flash('success', 'Archivo adjuntado correctamente.');
} catch (DomainException $exception) {
    flash('error', $exception->getMessage());
} catch (Throwable $exception) {
    if ($storedKey !== null) {
        $storage->remove($storedKey);
    }
    throw $exception;
}

redirect('/publication.php?id=' . (int) $publicationId . '#attachments');
