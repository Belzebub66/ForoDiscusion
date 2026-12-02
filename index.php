<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
$user = current_user($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = require_login($pdo);
    if (!valid_csrf_token($_POST['csrf_token'] ?? null)) {
        flash('error', 'El formulario expiró. Inténtalo nuevamente.');
        redirect('/index.php');
    }

    if (input_string($_POST, 'action') !== 'update_profile') {
        http_response_code(400);
        exit('Acción de perfil no válida.');
    }

    $name = trim(input_string($_POST, 'nombre'));
    $description = trim(input_string($_POST, 'descripcion'));
    if ($name === '' || mb_strlen($name) > 100) {
        flash('error', 'El nombre es obligatorio y no debe superar 100 caracteres.');
    } elseif (mb_strlen($description) > 500) {
        flash('error', 'La descripción no debe superar 500 caracteres.');
    } else {
        (new UserRepository($pdo))->updateProfile((int) $user['id'], $name, $description);
        flash('success', 'Tu perfil se actualizó correctamente.');
    }

    redirect('/index.php');
}

$pageTitle = 'Inicio';
require __DIR__ . '/views/header.php';
?>
<section class="p-4 p-md-5 bg-white rounded-3 shadow-sm">
    <p class="text-uppercase text-primary fw-semibold mb-2">Foro de discusión</p>
    <h1 class="h2">Modelos primitivos de machine learning</h1>
    <?php if ($user !== null): ?>
        <p class="lead mb-3">Hola, <?= e($user['nombre']) ?>.</p>
    <?php else: ?>
        <p class="lead mb-3">Explora las conversaciones públicas y descubre los fundamentos del aprendizaje automático.</p>
    <?php endif; ?>
    <p class="mb-0">Este espacio reúne conversaciones sobre regresión, clasificación, agrupamiento y fundamentos de aprendizaje automático.</p>
    <div class="mt-4 d-flex flex-wrap gap-2">
        <a class="btn btn-primary" href="<?= e(app_url('/publications.php')) ?>">Explorar publicaciones</a>
        <?php if ($user === null): ?>
            <a class="btn btn-outline-primary" href="<?= e(app_url('/login.php')) ?>">Iniciar sesión para participar</a>
        <?php endif; ?>
    </div>
</section>

<?php if ($user === null): ?>
    <?php
    $publicPosts = (new ForumRepository($pdo))->publications(null, false);
    ?>
    <section class="mt-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h4 mb-0">Conversaciones recientes</h2>
            <a href="<?= e(app_url('/search.php')) ?>">Buscar en el foro</a>
        </div>
        <?php if (!$publicPosts): ?>
            <p class="alert alert-info">Todavía no hay publicaciones públicas.</p>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach (array_slice($publicPosts, 0, 5) as $post): ?>
                    <div class="col-12">
                        <article class="card">
                            <div class="card-body">
                                <span class="badge text-bg-primary"><?= e($post['tema']) ?></span>
                                <h3 class="h5 mt-2">
                                    <a class="text-decoration-none"
                                       href="<?= e(app_url('/publication.php?id=' . $post['id'])) ?>">
                                        <?= e($post['titulo']) ?>
                                    </a>
                                </h3>
                                <p class="mb-2"><?= nl2br(e(mb_strimwidth($post['contenido'], 0, 260, '…'))) ?></p>
                                <small class="text-secondary">
                                    Por <?= e($post['autor'] ?? 'Cuenta eliminada') ?>
                                    · <?= e($post['creado_en']) ?>
                                </small>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<section class="mt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h4 mb-0">Participa en el foro</h2>
        <a class="btn btn-primary" href="<?= e(app_url('/publications.php')) ?>">Explorar publicaciones</a>
    </div>
    <div class="row g-3">
        <?php if ($user !== null && $user['rol'] === 'administrador'): ?>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <h3 class="h5">Temas</h3>
                        <p class="text-secondary">Organiza las conversaciones del foro por fundamentos, regresión, clasificación y más.</p>
                        <a class="btn btn-outline-primary" href="<?= e(app_url('/admin/topics.php')) ?>">Gestionar temas</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <h3 class="h5">Publicaciones</h3>
                    <p class="text-secondary">
                        <?php if ($user !== null): ?>
                            Consulta, crea y administra conversaciones sobre modelos sencillos de aprendizaje automático.
                        <?php else: ?>
                            Explora las conversaciones públicas sobre modelos sencillos de aprendizaje automático.
                        <?php endif; ?>
                    </p>
                    <a class="btn btn-outline-primary" href="<?= e(app_url('/publications.php')) ?>">Ver publicaciones</a>
                    <?php if ($user !== null): ?>
                        <a class="btn btn-outline-secondary" href="<?= e(app_url('/search.php')) ?>">Buscar</a>
                    <?php else: ?>
                        <a class="btn btn-outline-secondary" href="<?= e(app_url('/login.php')) ?>">Inicia sesión para participar</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if ($user !== null): ?>
<section class="mt-4">
    <h2 class="h4">Tu perfil</h2>
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <h3 class="h5">Editar perfil</h3>
                    <p class="text-secondary">La vista previa se actualiza mientras escribes.</p>
                    <form id="profile-form" method="post" action="<?= e(app_url('/index.php')) ?>">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="mb-3">
                            <label class="form-label" for="profile-name">Nombre</label>
                            <input class="form-control" id="profile-name" name="nombre" maxlength="100"
                                   required value="<?= e($user['nombre']) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="profile-description">Descripción</label>
                            <textarea class="form-control" id="profile-description" name="descripcion"
                                      maxlength="500" rows="4"><?= e($user['descripcion']) ?></textarea>
                            <div class="form-text">Máximo 500 caracteres.</div>
                        </div>
                        <button class="btn btn-primary" type="submit">Guardar perfil</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <article class="card h-100 border-primary-subtle">
                <div class="card-body">
                    <span class="badge text-bg-primary mb-2">Vista previa en vivo</span>
                    <h3 class="h5" id="profile-preview-name"><?= e($user['nombre']) ?></h3>
                    <p class="text-secondary" id="profile-preview-description"><?= e($user['descripcion'] !== '' ? $user['descripcion'] : 'Tu descripción aparecerá aquí.') ?></p>
                    <hr>
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Correo</dt>
                        <dd class="col-sm-8"><?= e($user['correo']) ?></dd>
                        <dt class="col-sm-4">Rol</dt>
                        <dd class="col-sm-8"><?= e($user['rol']) ?></dd>
                    </dl>
                </div>
            </article>
        </div>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/views/footer.php'; ?>
