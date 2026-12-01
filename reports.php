<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
$actor = require_login($pdo);
$forum = new ForumRepository($pdo);
$isAdmin = $actor['rol'] === 'administrador';

$query = trim(input_string($_GET, 'q'));
$topicValue = input_string($_GET, 'tema');
$topicId = $topicValue === '' ? null : filter_var($topicValue, FILTER_VALIDATE_INT);
$statusValue = input_string($_GET, 'estado');
$status = $statusValue === '' ? null : $statusValue;
$sort = input_string($_GET, 'orden') ?: 'newest';
$export = input_string($_GET, 'export');
$topics = $forum->topics(!$isAdmin);

if (($topicValue !== '' && (!$topicId || $topicId < 1))
    || ($status !== null && !in_array($status, ['publicada', 'borrador', 'archivada'], true))
    || !in_array($sort, ['newest', 'oldest', 'title'], true)
    || !in_array($export, ['', 'csv'], true)
    || mb_strlen($query) > 100) {
    flash('error', 'Revisa los filtros del reporte; uno o más valores no son válidos.');
    redirect('/reports.php');
}
$topicId = $topicId === null ? null : (int) $topicId;

if ($export === 'csv') {
    $reportRows = $forum->searchPublications(
        (int) $actor['id'],
        $isAdmin,
        $query,
        $topicId,
        $status,
        $sort,
        5000
    );

    $filename = 'foro-ml-reporte-' . gmdate('Ymd-His') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');
    echo "\xEF\xBB\xBF";
    $output = fopen('php://output', 'wb');
    if ($output === false) {
        throw new RuntimeException('No se pudo generar la salida del reporte CSV.');
    }

    $writeRow = static function (array $values) use ($output): void {
        if (fputcsv($output, $values, ',', '"', '') === false) {
            throw new RuntimeException('No se pudo escribir una fila del reporte CSV.');
        }
    };

    $writeRow([
        'ID',
        'Titulo',
        'Tema',
        'Autor',
        'Estado',
        'Creado en',
        'Comentarios',
    ]);
    foreach ($reportRows as $row) {
        $values = [
            (string) $row['id'],
            (string) $row['titulo'],
            (string) $row['tema'],
            (string) ($row['autor'] ?? 'Cuenta eliminada'),
            (string) $row['estado'],
            (string) $row['creado_en'],
            (string) $row['comentarios_count'],
        ];
        foreach ($values as &$value) {
            if (preg_match('/^[\s]*[=+\-@]/u', $value) === 1) {
                $value = "'" . $value;
            }
        }
        unset($value);

        $writeRow($values);
    }
    if (!fclose($output)) {
        throw new RuntimeException('No se pudo finalizar el archivo CSV del reporte.');
    }
    exit;
}

$preview = $forum->searchPublications(
    (int) $actor['id'],
    $isAdmin,
    $query,
    $topicId,
    $status,
    $sort,
    5
);
$pageTitle = 'Reportes';
require __DIR__ . '/views/header.php';
?>
<section class="mb-4">
    <h1 class="h2">Reporte de publicaciones</h1>
    <p class="text-secondary">Filtra las publicaciones visibles para tu cuenta y descarga los resultados en CSV.</p>
    <form method="get" action="<?= e(app_url('/reports.php')) ?>" class="card card-body shadow-sm">
        <div class="row g-3">
            <div class="col-lg-5">
                <label class="form-label" for="report-query">Texto libre</label>
                <input class="form-control" id="report-query" name="q" type="search" maxlength="100"
                       value="<?= e($query) ?>" placeholder="Título, contenido, tema o autor">
            </div>
            <div class="col-sm-6 col-lg-2">
                <label class="form-label" for="report-topic">Tema</label>
                <select class="form-select" id="report-topic" name="tema">
                    <option value="">Todos</option>
                    <?php foreach ($topics as $topic): ?>
                        <option value="<?= e($topic['id']) ?>" <?= $topicId === (int) $topic['id'] ? 'selected' : '' ?>>
                            <?= e($topic['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 col-lg-2">
                <label class="form-label" for="report-status">Estado</label>
                <select class="form-select" id="report-status" name="estado">
                    <option value="">Todos</option>
                    <option value="publicada" <?= $status === 'publicada' ? 'selected' : '' ?>>Publicada</option>
                    <option value="borrador" <?= $status === 'borrador' ? 'selected' : '' ?>>Borrador</option>
                    <option value="archivada" <?= $status === 'archivada' ? 'selected' : '' ?>>Archivada</option>
                </select>
            </div>
            <div class="col-sm-6 col-lg-2">
                <label class="form-label" for="report-sort">Ordenar por</label>
                <select class="form-select" id="report-sort" name="orden">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Más recientes</option>
                    <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Más antiguas</option>
                    <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>Título A-Z</option>
                </select>
            </div>
            <div class="col-12">
                <button class="btn btn-success" type="submit" name="export" value="csv">Descargar reporte CSV</button>
                <button class="btn btn-outline-primary" type="submit">Vista previa</button>
                <a class="btn btn-outline-secondary" href="<?= e(app_url('/reports.php')) ?>">Limpiar filtros</a>
            </div>
        </div>
    </form>
</section>

<section>
    <h2 class="h4">Vista previa del reporte</h2>
    <p class="text-secondary">Se muestran hasta 5 registros aquí. El CSV descargable contiene hasta 5 000 registros.</p>
    <?php if (!$preview): ?>
        <p class="alert alert-info" role="status">No hay publicaciones que coincidan con los filtros seleccionados.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped bg-white">
                <thead class="table-light">
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Título</th>
                    <th scope="col">Tema</th>
                    <th scope="col">Autor</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Fecha</th>
                    <th scope="col">Comentarios</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($preview as $row): ?>
                    <tr>
                        <td><?= e($row['id']) ?></td>
                        <td><?= e($row['titulo']) ?></td>
                        <td><?= e($row['tema']) ?></td>
                        <td><?= e($row['autor'] ?? 'Cuenta eliminada') ?></td>
                        <td><?= e($row['estado']) ?></td>
                        <td><?= e($row['creado_en']) ?></td>
                        <td><?= e($row['comentarios_count']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/views/footer.php'; ?>
