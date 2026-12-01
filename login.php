<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

if (current_user($pdo) !== null) {
    redirect('/index.php');
}

$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!valid_csrf_token($_POST['csrf_token'] ?? null)) {
        flash('error', 'El formulario expiró. Inténtalo nuevamente.');
        redirect('/login.php');
    }

    $email = strtolower(trim(input_string($_POST, 'correo')));
    $password = input_string($_POST, 'password');

    if (filter_var($email, FILTER_VALIDATE_EMAIL) && authenticate($pdo, $email, $password)) {
        flash('success', 'Sesión iniciada correctamente.');
        redirect('/index.php');
    }

    flash('error', 'No se pudo iniciar sesión. Revisa tus datos o el estado de la cuenta.');
}

$pageTitle = 'Iniciar sesión';
require __DIR__ . '/views/header.php';
?>
<section class="card auth-card shadow-sm">
    <div class="card-body p-4">
        <h1 class="h3 mb-3">Iniciar sesión</h1>
        <p class="text-secondary">Accede para participar en el foro de modelos de machine learning.</p>
        <form method="post" action="<?= e(app_url('/login.php')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="mb-3">
                <label class="form-label" for="correo">Correo electrónico</label>
                <input class="form-control" id="correo" name="correo" type="email" maxlength="190"
                       autocomplete="username" required value="<?= e($email) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Contraseña</label>
                <input class="form-control" id="password" name="password" type="password"
                       autocomplete="current-password" required>
            </div>
            <button class="btn btn-primary w-100" type="submit">Entrar</button>
        </form>
        <p class="mb-0 mt-3 text-center">¿No tienes cuenta? <a href="<?= e(app_url('/register.php')) ?>">Regístrate</a>.</p>
    </div>
</section>
<?php require __DIR__ . '/views/footer.php'; ?>
