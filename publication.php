<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
$actor = current_user($pdo);
$id = filter_var(input_string($_GET, 'id'), FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Identificador de publicación no válido.');
}

$forum = new ForumRepository($pdo);
$publication = $forum->publication((int) $id);
if ($publication === null) {
    http_response_code(404);
    exit('La publicación solicitada no existe.');
}

$isAdmin = $actor !== null && $actor['rol'] === 'administrador';
$isOwner = $actor !== null && (int) $publication['autor_id'] === (int) $actor['id'];
if ($publication['estado'] !== 'publicada' && !$isAdmin && !$isOwner) {
    http_response_code(404);
    exit('La publicación solicitada no existe.');
}

$comments = $forum->comments((int) $publication['id']);
$attachments = (new AttachmentRepository($pdo))->forPublication((int) $publication['id']);
$canManageAttachments = $isAdmin || $isOwner;
$pageTitle = $publication['titulo'];
require __DIR__ . '/views/header.php';
?>
<article class="card shadow-sm">
    <div class="card-body p-4">
        <p class="mb-2">
            <a href="<?= e(app_url('/publications.php')) ?>"><?= e($publication['tema']) ?></a>
            <?php if ($publication['estado'] !== 'publicada'): ?>
                <span class="badge text-bg-secondary"><?= e($publication['estado']) ?></span>
            <?php endif; ?>
        </p>
        <h1 class="h2"><?= e($publication['titulo']) ?></h1>
        <p class="text-secondary">Por <?= e($publication['autor'] ?? 'Cuenta eliminada') ?></p>
        <div><?= nl2br(e($publication['contenido'])) ?></div>
        <?php if ($isAdmin || $isOwner): ?>
            <hr>
            <a class="btn btn-outline-primary"
               href="<?= e(app_url('/publication-form.php?id=' . $publication['id'])) ?>">Editar publicación</a>
        <?php endif; ?>
    </div>
</article>
<section class="mt-4" id="attachments">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h4 mb-0">Archivos adjuntos <span class="badge text-bg-secondary"><?= count($attachments) ?></span></h2>
    </div>
    <?php if (!$attachments): ?>
        <p class="alert alert-info">Esta publicación no tiene archivos adjuntos.</p>
    <?php else: ?>
        <div class="list-group mb-4">
            <?php foreach ($attachments as $attachment): ?>
                <div class="list-group-item d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <?php if (str_starts_with($attachment['tipo_mime'], 'image/')): ?>
                            <a href="<?= e(app_url('/attachment.php?id=' . $attachment['id'] . '&mode=view')) ?>"
                               target="_blank" rel="noopener">
                                <img class="attachment-thumbnail"
                                     src="<?= e(app_url('/attachment.php?id=' . $attachment['id'] . '&mode=view')) ?>"
                                     alt="Vista previa de <?= e($attachment['nombre_original']) ?>">
                            </a>
                        <?php endif; ?>
                        <div>
                            <strong><?= e($attachment['nombre_original']) ?></strong>
                            <div class="small text-secondary">
                                <?= e($attachment['tipo_mime']) ?>
                                · <?= e(number_format(((int) $attachment['tamano_bytes']) / 1024, 1)) ?> KB
                                · Subido por <?= e($attachment['uploader'] ?? 'Cuenta eliminada') ?>
                            </div>
                            <?php if ($attachment['tipo_mime'] === 'application/pdf'): ?>
                                <a class="small"
                                   href="<?= e(app_url('/attachment.php?id=' . $attachment['id'] . '&mode=view')) ?>"
                                   target="_blank" rel="noopener">Ver PDF</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a class="btn btn-sm btn-outline-primary"
                           href="<?= e(app_url('/attachment.php?id=' . $attachment['id'] . '&mode=download')) ?>">
                            Descargar
                        </a>
                        <?php if ($actor !== null && ($isAdmin || (int) $attachment['subido_por'] === (int) $actor['id'])): ?>
                            <form method="post" action="<?= e(app_url('/attachment-delete.php')) ?>"
                                  onsubmit="return confirm('¿Eliminar este archivo adjunto?');">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="id" value="<?= e($attachment['id']) ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($canManageAttachments): ?>
        <div class="card shadow-sm">
            <div class="card-body">
                <h3 class="h5">Adjuntar un archivo</h3>
                <p class="text-secondary">Se permiten PDF, JPG y PNG, con un tamaño máximo de 5 MB.</p>
                <form method="post" enctype="multipart/form-data"
                      action="<?= e(app_url('/attachment-upload.php')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="publication_id" value="<?= e($publication['id']) ?>">
                    <input type="hidden" name="MAX_FILE_SIZE" value="<?= AttachmentStorage::MAX_BYTES ?>">
                    <div class="input-group">
                        <label class="visually-hidden" for="attachment-file">Seleccionar archivo</label>
                        <input class="form-control" id="attachment-file" name="archivo" type="file"
                               accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                        <button class="btn btn-primary" type="submit">Subir archivo</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</section>
<section class="mt-4" id="comments">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h4 mb-0">Comentarios <span class="badge text-bg-secondary"><?= count($comments) ?></span></h2>
    </div>

    <?php if (!$comments): ?>
        <p class="alert alert-info">Todavía no hay comentarios. Inicia la conversación.</p>
    <?php else: ?>
        <div class="vstack gap-3 mb-4">
            <?php foreach ($comments as $comment): ?>
                <article class="card">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                            <div>
                                <strong><?= e($comment['autor'] ?? 'Cuenta eliminada') ?></strong>
                                <small class="text-secondary d-block"><?= e($comment['creado_en']) ?></small>
                            </div>
                            <?php if ($actor !== null && ($isAdmin || (int) $comment['autor_id'] === (int) $actor['id'])): ?>
                                <form method="post" action="<?= e(app_url('/comment-delete.php')) ?>"
                                      onsubmit="return confirm('¿Eliminar este comentario?');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="comment_id" value="<?= e($comment['id']) ?>">
                                    <input type="hidden" name="publication_id" value="<?= e($publication['id']) ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <p class="mb-0 mt-2 comment-content"><?= nl2br(e($comment['contenido'])) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (($publication['estado'] === 'publicada' || $isAdmin) && $actor !== null): ?>
        <div class="card shadow-sm">
            <div class="card-body">
                <h3 class="h5">Añadir un comentario</h3>
                <form method="post" action="<?= e(app_url('/comment-create.php')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="publication_id" value="<?= e($publication['id']) ?>">
                    <div class="mb-3">
                        <label class="form-label" for="comment-content">Tu comentario</label>
                        <textarea class="form-control" id="comment-content" name="contenido"
                                  rows="4" maxlength="5000" required></textarea>
                        <div class="form-text">Máximo 5 000 caracteres.</div>
                    </div>
                    <button class="btn btn-primary" type="submit">Publicar comentario</button>
                </form>
            </div>
        </div>
    <?php elseif ($actor === null): ?>
        <p class="text-secondary">
            <a href="<?= e(app_url('/login.php')) ?>">Inicia sesión</a> para agregar un comentario.
        </p>
    <?php else: ?>
        <p class="text-secondary">Los comentarios están cerrados mientras la publicación no esté publicada.</p>
    <?php endif; ?>
</section>
<div class="mt-3">
    <a class="btn btn-outline-secondary" href="<?= e(app_url('/publications.php')) ?>">Volver a publicaciones</a>
</div>
<?php require __DIR__ . '/views/footer.php'; ?>
