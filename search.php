<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
$actor = current_user($pdo);
$forum = new ForumRepository($pdo);
$isAdmin = $actor !== null && $actor['rol'] === 'administrador';

$query = trim(input_string($_GET, 'q'));
$topicValue = input_string($_GET, 'tema');
$topicId = $topicValue === '' ? null : filter_var($topicValue, FILTER_VALIDATE_INT);
if ($topicValue !== '' && (!$topicId || $topicId < 1)) {
    flash('error', 'El filtro de tema no es válido.');
    redirect('/search.php');
}
$topicId = $topicId === null ? null : (int) $topicId;

$statusValue = input_string($_GET, 'estado');
$status = $statusValue === '' ? null : $statusValue;
if ($status !== null && !in_array($status, ['publicada', 'borrador', 'archivada'], true)) {
    flash('error', 'El filtro de estado no es válido.');
    redirect('/search.php');
}

$sort = input_string($_GET, 'orden');
if ($sort === '') {
    $sort = 'newest';
}
if (!in_array($sort, ['newest', 'oldest', 'title'], true)) {
    flash('error', 'El orden solicitado no es válido.');
    redirect('/search.php');
}
if (mb_strlen($query) > 100) {
    flash('error', 'El texto de búsqueda no debe superar 100 caracteres.');
    redirect('/search.php');
}

$publicationIdValue = input_string($_GET, 'id');
$publicationLookup = null;
$lookupPerformed = $publicationIdValue !== '';
$lookupFound = false;
if ($lookupPerformed) {
    $publicationId = filter_var($publicationIdValue, FILTER_VALIDATE_INT);
    if (!$publicationId || $publicationId < 1) {
        $publicationLookup = 'invalid';
    } else {
        $record = $forum->publication((int) $publicationId);
        $isVisible = $record !== null && (
            $isAdmin
            || $record['estado'] === 'publicada'
            || ($actor !== null && (int) $record['autor_id'] === (int) $actor['id'])
        );
        if ($isVisible) {
            $publicationLookup = $record;
            $lookupFound = true;
        } else {
            $publicationLookup = 'not_found';
        }
    }
}

$results = $forum->searchPublications(
    $actor === null ? null : (int) $actor['id'],
    $isAdmin,
    $query,
    $topicId,
    $status,
    $sort
);
$topics = $forum->topics(!$isAdmin);
$pageTitle = 'Búsqueda';
require __DIR__ . '/views/header.php';
?>
<section class="mb-4">
    <h1 class="h2">Buscar en el foro</h1>
    <p class="text-secondary">Busca publicaciones por texto, tema o estado. Puedes ordenar los resultados.</p>
    <form method="get" action="<?= e(app_url('/search.php')) ?>" class="card card-body shadow-sm">
        <div class="row g-3">
            <div class="col-lg-5">
                <label class="form-label" for="search-query">Texto libre</label>
                <input class="form-control" id="search-query" name="q" type="search" maxlength="100"
                       value="<?= e($query) ?>" placeholder="Ej.: Computadora, regresión lineal">
            </div>
            <div class="col-sm-6 col-lg-2">
                <label class="form-label" for="search-topic">Tema</label>
                <select class="form-select" id="search-topic" name="tema">
                    <option value="">Todos</option>
                    <?php foreach ($topics as $topic): ?>
                        <option value="<?= e($topic['id']) ?>" <?= $topicId === (int) $topic['id'] ? 'selected' : '' ?>>
                            <?= e($topic['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 col-lg-2">
                <label class="form-label" for="search-status">Estado</label>
                <select class="form-select" id="search-status" name="estado">
                    <option value="">Todos</option>
                    <option value="publicada" <?= $status === 'publicada' ? 'selected' : '' ?>>Publicada</option>
                    <?php if ($actor !== null): ?>
                        <option value="borrador" <?= $status === 'borrador' ? 'selected' : '' ?>>Borrador</option>
                        <option value="archivada" <?= $status === 'archivada' ? 'selected' : '' ?>>Archivada</option>
                    <?php endif; ?>
                </select>
            </div>
            <div class="col-sm-6 col-lg-2">
                <label class="form-label" for="search-sort">Ordenar por</label>
                <select class="form-select" id="search-sort" name="orden">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Más recientes</option>
                    <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Más antiguas</option>
                    <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>Título A-Z</option>
                </select>
            </div>
            <div class="col-lg-1 d-flex align-items-end">
                <button class="btn btn-primary w-100" type="submit">Buscar</button>
            </div>
        </div>
    </form>
</section>

    <form method="get" action="<?= e(app_url('/reports.php')) ?>" class="mb-4">
        <input type="hidden" name="q" value="<?= e($query) ?>">
        <input type="hidden" name="tema" value="<?= e($topicId ?? '') ?>">
        <input type="hidden" name="estado" value="<?= e($status ?? '') ?>">
        <input type="hidden" name="orden" value="<?= e($sort) ?>">
        <button class="btn btn-outline-success" type="submit">Preparar reporte CSV de estos resultados</button>
    </form>

    <?php if ($query !== ''): ?>
    <h2 class="h5">Resultados para: <?= e($query) ?></h2>
<?php else: ?>
    <h2 class="h5">Publicaciones encontradas</h2>
<?php endif; ?>
<p class="text-secondary"><?= count($results) ?> resultado(s)<?= count($results) === 100 ? ' (máximo mostrado: 100)' : '' ?>.</p>

<?php if (!$results): ?>
    <p class="alert alert-info" role="status">No se encontraron publicaciones que coincidan con la búsqueda.</p>
<?php else: ?>
    <div class="row g-3 mb-5">
        <?php foreach ($results as $publication): ?>
            <div class="col-12">
                <article class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between gap-2">
                            <div>
                                <span class="badge text-bg-primary"><?= e($publication['tema']) ?></span>
                                <?php if ($publication['estado'] !== 'publicada'): ?>
                                    <span class="badge text-bg-secondary"><?= e($publication['estado']) ?></span>
                                <?php endif; ?>
                                <h3 class="h5 mt-2 mb-1">
                                    <a class="text-decoration-none"
                                       href="<?= e(app_url('/publication.php?id=' . $publication['id'])) ?>">
                                        <?= e($publication['titulo']) ?>
                                    </a>
                                </h3>
                            </div>
                            <small class="text-secondary"><?= e($publication['creado_en']) ?></small>
                        </div>
                        <p class="mb-2"><?= nl2br(e(mb_strimwidth($publication['contenido'], 0, 360, '…'))) ?></p>
                        <small class="text-secondary">
                            ID <?= e($publication['id']) ?>
                            · Por <?= e($publication['autor'] ?? 'Cuenta eliminada') ?>
                            · <?= e($publication['comentarios_count']) ?> comentarios
                        </small>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<section class="row g-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h5">Consultar publicación por ID</h2>
                <p class="text-secondary">La consulta respeta el estado de la publicación y tus permisos.</p>
                <form method="get" action="<?= e(app_url('/search.php')) ?>" class="row g-2">
                    <div class="col">
                        <label class="visually-hidden" for="publication-id">ID de publicación</label>
                        <input class="form-control" id="publication-id" name="id" type="number"
                               min="1" step="1" required placeholder="Ej.: 12">
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-outline-primary" type="submit">Consultar</button>
                    </div>
                </form>
                <?php if ($lookupPerformed): ?>
                    <?php if ($lookupFound): ?>
                        <div class="alert alert-success mt-3 mb-0" role="status">
                            <strong><?= e($publicationLookup['titulo']) ?></strong>
                            <div><?= e($publicationLookup['tema']) ?> · <?= e($publicationLookup['estado']) ?></div>
                            <a href="<?= e(app_url('/publication.php?id=' . $publicationLookup['id'])) ?>">Abrir publicación</a>
                        </div>
                    <?php elseif ($publicationLookup === 'invalid'): ?>
                        <p class="alert alert-warning mt-3 mb-0" role="status">Ingresa un ID numérico válido.</p>
                    <?php else: ?>
                        <p class="alert alert-info mt-3 mb-0" role="status">No se encontró una publicación accesible con ese ID.</p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php if ($actor !== null): ?>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h5">Comprobar disponibilidad de correo</h2>
                <p class="text-secondary">La respuesta indica únicamente si el correo está disponible o ya fue registrado.</p>
                <form method="post" action="<?= e(app_url('/email-check.php')) ?>"
                      class="row g-2" id="email-check-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <div class="col">
                        <label class="visually-hidden" for="email-check">Correo electrónico</label>
                        <input class="form-control" id="email-check" name="correo" type="email"
                               maxlength="190" required placeholder="nombre@ejemplo.com">
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-outline-primary" type="submit">Comprobar</button>
                    </div>
                </form>
                <p class="mt-3 mb-0" id="email-check-result" role="status" aria-live="polite"></p>
            </div>
        </div>
    </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/views/footer.php'; ?>
