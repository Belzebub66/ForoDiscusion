<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
$actor = current_user($pdo);
$attachmentId = filter_var(input_string($_GET, 'id'), FILTER_VALIDATE_INT);
$mode = input_string($_GET, 'mode');

if (!$attachmentId || $attachmentId < 1 || !in_array($mode, ['view', 'download'], true)) {
    http_response_code(400);
    exit('Solicitud de archivo no válida.');
}

$attachment = (new AttachmentRepository($pdo))->forAccess(
    (int) $attachmentId,
    $actor === null ? 0 : (int) $actor['id'],
    $actor !== null && $actor['rol'] === 'administrador'
);
if ($attachment === null) {
    http_response_code(404);
    exit('El archivo no existe o no está disponible.');
}

$storage = new AttachmentStorage();
$path = $storage->pathFor($attachment['clave_almacenamiento']);
if (!is_file($path) || !is_readable($path)) {
    http_response_code(404);
    exit('El registro del archivo existe, pero su contenido no está disponible en el almacenamiento.');
}

$filename = str_replace(["\r", "\n", '"'], ['', '', ''], $attachment['nombre_original']);
$disposition = $mode === 'view' ? 'inline' : 'attachment';
header('Content-Type: ' . $attachment['tipo_mime']);
header('Content-Length: ' . (string) filesize($path));
header('Content-Disposition: ' . $disposition . '; filename="' . addcslashes($filename, '\\') . '"; filename*=UTF-8\'\'' . rawurlencode($filename));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
if ($attachment['tipo_mime'] === 'application/pdf') {
    header("Content-Security-Policy: sandbox; default-src 'none'");
}

readfile($path);
