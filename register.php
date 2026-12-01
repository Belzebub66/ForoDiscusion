<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

if (current_user($pdo) !== null) {
    redirect('/index.php');
}

$name = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!valid_csrf_token($_POST['csrf_token'] ?? null)) {
        flash('error', 'El formulario expiró. Inténtalo nuevamente.');
        redirect('/register.php');
    }

    $name = trim(input_string($_POST, 'nombre'));
    $email = strtolower(trim(input_string($_POST, 'correo')));
    $password = input_string($_POST, 'password');
    $passwordConfirmation = input_string($_POST, 'password_confirmation');

    if ($name === '' || mb_strlen($name) > 100) {
        flash('error', 'Ingresa un nombre de hasta 100 caracteres.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        flash('error', 'Ingresa un correo electrónico válido.');
    } elseif (strlen($password) < 12 || strlen($password) > 72) {
        flash('error', 'La contraseña debe tener entre 12 y 72 bytes.');
    } elseif (!hash_equals($password, $passwordConfirmation)) {
        flash('error', 'Las contraseñas no coinciden.');
    } else {
        $role = $pdo->prepare("SELECT id FROM roles WHERE nombre = 'miembro'");
        $role->execute();
        $roleId = $role->fetchColumn();

        if ($roleId === false) {
            throw new RuntimeException('Falta el rol miembro. Importa db/install.sql antes de registrar usuarios.');
        }

        try {
            (new UserRepository($pdo))->create($name, $email, $password, (int) $roleId, 'activo');
            flash('success', 'Cuenta creada. Ya puedes iniciar sesión.');
            redirect('/login.php');
        } catch (PDOException $exception) {
            if (($exception->errorInfo[1] ?? null) !== 1062) {
                throw $exception;
            }
            flash('error', 'No se pudo crear la cuenta. Comprueba que el correo no esté registrado.');
        }
    }
}

$pageTitle = 'Crear cuenta';
require __DIR__ . '/views/header.php';
?>
<section class="card auth-card shadow-sm">
    <div class="card-body p-4">
        <h1 class="h3 mb-3">Crear cuenta</h1>
        <p class="text-secondary">Las cuentas nuevas se crean con el rol de miembro.</p>
        <form method="post" action="<?= e(app_url('/register.php')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="mb-3">
                <label class="form-label" for="nombre">Nombre</label>
                <input class="form-control" id="nombre" name="nombre" maxlength="100"
                       autocomplete="name" required value="<?= e($name) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label" for="correo">Correo electrónico</label>
                <input class="form-control" id="correo" name="correo" type="email" maxlength="190"
                       autocomplete="email" required value="<?= e($email) ?>">
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Contraseña</label>
                <input class="form-control" id="password" name="password" type="password"
                       minlength="12" maxlength="72" autocomplete="new-password" required>
                <div class="form-text">Usa entre 12 y 72 caracteres.</div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password_confirmation">Confirmar contraseña</label>
                <input class="form-control" id="password_confirmation" name="password_confirmation"
                       type="password" minlength="12" maxlength="72" autocomplete="new-password" required>
            </div>
            <button class="btn btn-primary w-100" type="submit">Crear cuenta</button>
        </form>
    </div>
</section>
<?php require __DIR__ . '/views/footer.php'; ?>
