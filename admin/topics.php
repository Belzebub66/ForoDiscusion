<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
$actor = require_role($pdo, 'administrador');
$forum = new ForumRepository($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!valid_csrf_token($_POST['csrf_token'] ?? null)) {
        flash('error', 'El formulario expiró. Inténtalo nuevamente.');
        redirect('/admin/topics.php');
    }

    $action = input_string($_POST, 'action');
    try {
        if ($action === 'create' || $action === 'update') {
            $id = $action === 'update'
                ? filter_var(input_string($_POST, 'id'), FILTER_VALIDATE_INT)
                : null;
            $name = trim(input_string($_POST, 'nombre'));
            $description = trim(input_string($_POST, 'descripcion'));
            $status = input_string($_POST, 'estado');

            if (($action === 'update' && (!$id || $id < 1))
                || $name === '' || mb_strlen($name) > 100
                || $description === '' || mb_strlen($description) > 500
                || !in_array($status, ['activo', 'archivado'], true)) {
                throw new DomainException('Completa el nombre y la descripción, y revisa sus longitudes.');
            }

            $slug = slugify($name);
            if ($action === 'create') {
                $forum->createTopic((int) $actor['id'], $name, $slug, $description, $status);
                flash('success', 'Tema creado correctamente.');
            } else {
                $forum->updateTopic((int) $id, $name, $slug, $description, $status);
                flash('success', 'Tema actualizado correctamente.');
            }
        } elseif ($action === 'delete') {
            $id = filter_var(input_string($_POST, 'id'), FILTER_VALIDATE_INT);
            if (!$id || $id < 1) {
                throw new DomainException('El tema seleccionado no es válido.');
            }
            $forum->deleteTopic((int) $id);
            flash('success', 'Tema eliminado correctamente.');
        } else {
            throw new DomainException('La acción solicitada no es válida.');
        }
    } catch (DomainException $exception) {
        flash('error', $exception->getMessage());
    } catch (PDOException $exception) {
        if (($exception->errorInfo[1] ?? null) === 1451) {
            flash('error', 'No se puede eliminar un tema que todavía tiene publicaciones. Archívalo para ocultarlo.');
        } elseif (($exception->errorInfo[1] ?? null) === 1062) {
            flash('error', 'Ya existe un tema con un nombre equivalente. Elige otro nombre.');
        } else {
            throw $exception;
        }
    }

    redirect('/admin/topics.php');
}

$editingValue = input_string($_GET, 'edit');
$editingId = $editingValue === '' ? null : filter_var($editingValue, FILTER_VALIDATE_INT);
$invalidEditingId = $editingId !== null && (!$editingId || $editingId < 1);
$editingId = $invalidEditingId ? false : $editingId;
$editingTopic = $editingId ? $forum->topic((int) $editingId) : null;
if ($invalidEditingId || ($editingId && $editingTopic === null)) {
    flash('error', 'El tema solicitado no existe.');
}
$topics = $forum->topics();
$pageTitle = 'Gestión de temas';
require __DIR__ . '/../views/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h2 mb-1">Gestión de temas</h1>
        <p class="text-secondary mb-0">Crea y organiza los espacios de conversación del foro.</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= e(app_url('/publications.php')) ?>">Ver publicaciones</a>
</div>

<section class="card shadow-sm mb-4">
    <div class="card-body">
        <h2 class="h5"><?= $editingTopic ? 'Editar tema' : 'Crear tema' ?></h2>
        <form method="post" action="<?= e(app_url('/admin/topics.php')) ?>" class="row g-3">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="<?= $editingTopic ? 'update' : 'create' ?>">
            <?php if ($editingTopic): ?>
                <input type="hidden" name="id" value="<?= e($editingTopic['id']) ?>">
            <?php endif; ?>
            <div class="col-md-4">
                <label class="form-label" for="topic-name">Nombre</label>
                <input class="form-control" id="topic-name" name="nombre" maxlength="100" required
                       value="<?= e($editingTopic['nombre'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="topic-description">Descripción</label>
                <textarea class="form-control" id="topic-description" name="descripcion"
                          maxlength="500" rows="2" required><?= e($editingTopic['descripcion'] ?? '') ?></textarea>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="topic-status">Estado</label>
                <select class="form-select" id="topic-status" name="estado">
                    <option value="activo" <?= ($editingTopic['estado'] ?? 'activo') === 'activo' ? 'selected' : '' ?>>Activo</option>
                    <option value="archivado" <?= ($editingTopic['estado'] ?? '') === 'archivado' ? 'selected' : '' ?>>Archivado</option>
                </select>
            </div>
            <div class="col-12">
                <button class="btn btn-primary" type="submit"><?= $editingTopic ? 'Guardar cambios' : 'Crear tema' ?></button>
                <?php if ($editingTopic): ?>
                    <a class="btn btn-outline-secondary" href="<?= e(app_url('/admin/topics.php')) ?>">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</section>

<section>
    <h2 class="h4">Temas registrados <span class="badge text-bg-secondary"><?= count($topics) ?></span></h2>
    <?php if (!$topics): ?>
        <p class="alert alert-info">Todavía no hay temas.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped bg-white align-middle">
                <thead class="table-light">
                <tr>
                    <th scope="col">Tema</th>
                    <th scope="col">Publicaciones</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Acciones</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($topics as $topic): ?>
                    <tr>
                        <td>
                            <strong><?= e($topic['nombre']) ?></strong>
                            <div class="text-secondary"><?= e($topic['descripcion']) ?></div>
                            <small class="text-secondary">Slug: <?= e($topic['slug']) ?></small>
                        </td>
                        <td><?= e($topic['publicaciones_count']) ?></td>
                        <td><?= e($topic['estado']) ?></td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-outline-primary"
                               href="<?= e(app_url('/admin/topics.php?edit=' . $topic['id'])) ?>">Editar</a>
                            <form method="post" action="<?= e(app_url('/admin/topics.php')) ?>" class="d-inline"
                                  onsubmit="return confirm('¿Eliminar este tema? Solo es posible si no contiene publicaciones.');">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= e($topic['id']) ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../views/footer.php'; ?>
