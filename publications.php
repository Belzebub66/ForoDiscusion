<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
$actor = current_user($pdo);
$forum = new ForumRepository($pdo);
$isAdmin = $actor !== null && $actor['rol'] === 'administrador';
$topicValue = input_string($_GET, 'tema');
$topicFilter = $topicValue === '' ? null : filter_var($topicValue, FILTER_VALIDATE_INT);
if ($topicValue !== '' && (!$topicFilter || $topicFilter < 1)) {
    flash('error', 'El filtro de tema no es válido.');
    redirect('/publications.php');
}
$topicId = $topicFilter === null ? null : (int) $topicFilter;
$publications = $forum->publications($actor === null ? null : (int) $actor['id'], $isAdmin, $topicId);
$topics = $forum->topics(!$isAdmin);
$pageTitle = 'Publicaciones';
require __DIR__ . '/views/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h2 mb-1">Publicaciones</h1>
        <p class="text-secondary mb-0">Conversaciones sobre modelos y fundamentos de machine learning.</p>
    </div>
    <?php if ($actor !== null): ?>
        <a class="btn btn-primary" href="<?= e(app_url('/publication-form.php')) ?>">Nueva publicación</a>
    <?php else: ?>
        <a class="btn btn-outline-primary" href="<?= e(app_url('/login.php')) ?>">Inicia sesión para publicar</a>
    <?php endif; ?>
</div>

<form method="get" action="<?= e(app_url('/publications.php')) ?>" class="row g-2 align-items-end mb-4">
    <div class="col-sm-6 col-md-4">
        <label class="form-label" for="topic-filter">Filtrar por tema</label>
        <select class="form-select" id="topic-filter" name="tema">
            <option value="">Todos los temas</option>
            <?php foreach ($topics as $topic): ?>
                <option value="<?= e($topic['id']) ?>" <?= $topicId === (int) $topic['id'] ? 'selected' : '' ?>>
                    <?= e($topic['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-primary" type="submit">Filtrar</button>
        <a class="btn btn-outline-secondary" href="<?= e(app_url('/publications.php')) ?>">Limpiar</a>
    </div>
</form>

<section>
    <?php if (!$publications): ?>
        <p class="alert alert-info">No hay publicaciones para mostrar con este filtro.</p>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($publications as $publication): ?>
                <div class="col-12">
                    <article class="card shadow-sm">
                        <div class="card-body">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <div>
                                    <span class="badge text-bg-primary"><?= e($publication['tema']) ?></span>
                                    <?php if ($publication['estado'] !== 'publicada'): ?>
                                        <span class="badge text-bg-secondary"><?= e($publication['estado']) ?></span>
                                    <?php endif; ?>
                                    <h2 class="h5 mt-2 mb-1"><?= e($publication['titulo']) ?></h2>
                                </div>
                                <small class="text-secondary"><?= e($publication['creado_en']) ?></small>
                            </div>
                            <p class="mb-2"><?= nl2br(e(mb_strimwidth($publication['contenido'], 0, 360, '…'))) ?></p>
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <small class="text-secondary">
                                    Por <?= e($publication['autor'] ?? 'Cuenta eliminada') ?>
                                    · <?= e($publication['comentarios_count']) ?> comentarios
                                </small>
                                <div>
                                    <a class="btn btn-sm btn-outline-primary"
                                       href="<?= e(app_url('/publication.php?id=' . $publication['id'])) ?>">Ver publicación</a>
                                    <?php if ($actor !== null && ($isAdmin || (int) $publication['autor_id'] === (int) $actor['id'])): ?>
                                        <a class="btn btn-sm btn-outline-secondary"
                                           href="<?= e(app_url('/publication-form.php?id=' . $publication['id'])) ?>">Editar</a>
                                        <form method="post" action="<?= e(app_url('/publication-delete.php')) ?>"
                                              class="d-inline"
                                              onsubmit="return confirm('¿Eliminar esta publicación y sus comentarios y adjuntos?');">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="id" value="<?= e($publication['id']) ?>">
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/views/footer.php'; ?>
