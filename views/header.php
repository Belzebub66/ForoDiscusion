<?php
$pageTitle = $pageTitle ?? 'Foro ML';
$signedInUser = current_user($pdo);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | Foro ML</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(app_url('/assets/css/app.css')) ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="<?= e(app_url('/index.php')) ?>">Foro ML</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Abrir navegación">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <div class="navbar-nav me-auto">
                <a class="nav-link" href="<?= e(app_url('/index.php')) ?>">Inicio</a>
                <?php if ($signedInUser): ?>
                    <a class="nav-link" href="<?= e(app_url('/publications.php')) ?>">Publicaciones</a>
                    <a class="nav-link" href="<?= e(app_url('/search.php')) ?>">Búsqueda</a>
                    <a class="nav-link" href="<?= e(app_url('/reports.php')) ?>">Reportes</a>
                <?php endif; ?>
                <?php if ($signedInUser && $signedInUser['rol'] === 'administrador'): ?>
                    <a class="nav-link" href="<?= e(app_url('/admin/topics.php')) ?>">Temas</a>
                    <a class="nav-link" href="<?= e(app_url('/admin/users.php')) ?>">Usuarios</a>
                <?php endif; ?>
            </div>
            <div class="navbar-nav align-items-lg-center gap-lg-2">
                <?php if ($signedInUser): ?>
                    <span class="navbar-text"><?= e($signedInUser['nombre']) ?> (<?= e($signedInUser['rol']) ?>)</span>
                    <form action="<?= e(app_url('/logout.php')) ?>" method="post" class="d-inline">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <button class="btn btn-outline-light btn-sm" type="submit">Cerrar sesión</button>
                    </form>
                <?php else: ?>
                    <a class="nav-link" href="<?= e(app_url('/login.php')) ?>">Iniciar sesión</a>
                    <a class="btn btn-outline-light btn-sm" href="<?= e(app_url('/register.php')) ?>">Crear cuenta</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<main class="container py-4">
    <?php if ($message = flash('success')): ?>
        <div class="alert alert-success" role="status"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($message = flash('error')): ?>
        <div class="alert alert-danger" role="alert"><?= e($message) ?></div>
    <?php endif; ?>
