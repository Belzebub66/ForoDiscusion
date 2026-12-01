<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
$actor = require_login($pdo);
$forum = new ForumRepository($pdo);
$isAdmin = $actor['rol'] === 'administrador';
$editingValue = input_string($_GET, 'id');
$editingId = $editingValue === '' ? null : filter_var($editingValue, FILTER_VALIDATE_INT);
$publication = null;

if ($editingId !== null) {
    if (!$editingId || $editingId < 1) {
        http_response_code(400);
        exit('Identificador de publicación no válido.');
    }
    $publication = $forum->publication((int) $editingId);
    if ($publication === null) {
        http_response_code(404);
        exit('La publicación solicitada no existe.');
    }
    if (!$isAdmin && (int) $publication['autor_id'] !== (int) $actor['id']) {
        http_response_code(403);
        exit('Solo puedes editar tus propias publicaciones.');
    }
}

$topics = $forum->activeTopics();
if (!$topics) {
    flash('error', 'No hay temas activos disponibles para publicar.');
    redirect('/publications.php');
}

$title = $publication['titulo'] ?? '';
$content = $publication['contenido'] ?? '';
$selectedTopic = isset($publication['tema_id']) ? (int) $publication['tema_id'] : null;
$status = $publication['estado'] ?? 'publicada';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!valid_csrf_token($_POST['csrf_token'] ?? null)) {
        flash('error', 'El formulario expiró. Inténtalo nuevamente.');
        redirect('/publications.php');
    }

    $title = trim(input_string($_POST, 'titulo'));
    $content = trim(input_string($_POST, 'contenido'));
    $selectedTopic = filter_var(input_string($_POST, 'tema_id'), FILTER_VALIDATE_INT);
    $status = input_string($_POST, 'estado');

    if ($title === '' || mb_strlen($title) > 180) {
        flash('error', 'El título es obligatorio y no debe superar 180 caracteres.');
    } elseif ($content === '' || mb_strlen($content) > 60000) {
        flash('error', 'El contenido es obligatorio y no debe superar 60 000 caracteres.');
    } elseif (!$selectedTopic || !in_array($status, ['publicada', 'borrador', 'archivada'], true)) {
        flash('error', 'Selecciona un tema activo y un estado válido.');
    } else {
        try {
            if ($publication === null) {
                $forum->createPublication(
                    (int) $actor['id'],
                    (int) $selectedTopic,
                    $title,
                    $content,
                    $status
                );
                flash('success', 'Publicación creada correctamente.');
            } else {
                $forum->updatePublication(
                    (int) $publication['id'],
                    (int) $actor['id'],
                    $isAdmin,
                    (int) $selectedTopic,
                    $title,
                    $content,
                    $status
                );
                flash('success', 'Publicación actualizada correctamente.');
            }
            redirect('/publications.php');
        } catch (DomainException $exception) {
            flash('error', $exception->getMessage());
        }
    }
}

$pageTitle = $publication ? 'Editar publicación' : 'Nueva publicación';
require __DIR__ . '/views/header.php';
?>
<section class="card shadow-sm">
    <div class="card-body p-4">
        <h1 class="h3"><?= e($pageTitle) ?></h1>
        <p class="text-secondary">Comparte una pregunta o explicación sobre modelos sencillos de machine learning.</p>
        <form method="post" action="<?= e(app_url('/publication-form.php' . ($publication ? '?id=' . $publication['id'] : ''))) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label" for="title">Título</label>
                    <input class="form-control" id="title" name="titulo" maxlength="180" required
                           value="<?= e($title) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="topic">Tema</label>
                    <select class="form-select" id="topic" name="tema_id" required>
                        <option value="">Selecciona un tema</option>
                        <?php foreach ($topics as $topic): ?>
                            <option value="<?= e($topic['id']) ?>"
                                <?= $selectedTopic === (int) $topic['id'] ? 'selected' : '' ?>>
                                <?= e($topic['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="content">Contenido</label>
                    <textarea class="form-control" id="content" name="contenido" rows="10"
                              maxlength="60000" required><?= e($content) ?></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="status">Estado</label>
                    <select class="form-select" id="status" name="estado">
                        <option value="publicada" <?= $status === 'publicada' ? 'selected' : '' ?>>Publicada</option>
                        <option value="borrador" <?= $status === 'borrador' ? 'selected' : '' ?>>Borrador</option>
                        <option value="archivada" <?= $status === 'archivada' ? 'selected' : '' ?>>Archivada</option>
                    </select>
                </div>
            </div>
            <div class="mt-4">
                <button class="btn btn-primary" type="submit"><?= $publication ? 'Guardar cambios' : 'Publicar' ?></button>
                <a class="btn btn-outline-secondary" href="<?= e(app_url('/publications.php')) ?>">Cancelar</a>
            </div>
        </form>
    </div>
</section>
<?php require __DIR__ . '/views/footer.php'; ?>
