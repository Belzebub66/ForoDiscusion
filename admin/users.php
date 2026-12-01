<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
$actor = require_role($pdo, 'administrador');
$repository = new UserRepository($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!valid_csrf_token($_POST['csrf_token'] ?? null)) {
        flash('error', 'El formulario expiró. Inténtalo nuevamente.');
        redirect('/admin/users.php');
    }

    $action = input_string($_POST, 'action');
    try {
        if ($action === 'create' || $action === 'update') {
            $id = $action === 'update'
                ? filter_var(input_string($_POST, 'id'), FILTER_VALIDATE_INT)
                : null;
            $name = trim(input_string($_POST, 'nombre'));
            $email = strtolower(trim(input_string($_POST, 'correo')));
            $roleId = filter_var(input_string($_POST, 'rol_id'), FILTER_VALIDATE_INT);
            $status = input_string($_POST, 'estado');
            $password = input_string($_POST, 'password');
            $roles = $repository->roles();
            $validRoleIds = array_map(static fn(array $role): int => (int) $role['id'], $roles);

            if (($action === 'update' && (!$id || $id < 1))
                || $name === '' || mb_strlen($name) > 100
                || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190
                || !$roleId || !in_array((int) $roleId, $validRoleIds, true)
                || !in_array($status, ['activo', 'inactivo'], true)) {
                throw new DomainException('Revisa los datos de la cuenta; hay valores vacíos o inválidos.');
            }

            if ($action === 'create') {
                if (strlen($password) < 12 || strlen($password) > 72) {
                    throw new DomainException('La contraseña debe tener entre 12 y 72 bytes.');
                }
                $repository->create($name, $email, $password, (int) $roleId, $status);
                flash('success', 'Cuenta creada correctamente.');
            } else {
                if ($password !== '' && (strlen($password) < 12 || strlen($password) > 72)) {
                    throw new DomainException('La nueva contraseña debe tener entre 12 y 72 bytes.');
                }
                $repository->update(
                    (int) $id,
                    $name,
                    $email,
                    (int) $roleId,
                    $status,
                    $password === '' ? null : $password,
                    (int) $actor['id']
                );
                flash('success', 'Cuenta actualizada correctamente.');
            }
        } elseif ($action === 'delete') {
            $id = filter_var(input_string($_POST, 'id'), FILTER_VALIDATE_INT);
            if (!$id || $id < 1) {
                throw new DomainException('La cuenta seleccionada no es válida.');
            }
            $repository->delete((int) $id, (int) $actor['id']);
            flash('success', 'Cuenta eliminada correctamente.');
        } else {
            throw new DomainException('La acción solicitada no es válida.');
        }
    } catch (DomainException $exception) {
        flash('error', $exception->getMessage());
    } catch (PDOException $exception) {
        if (($exception->errorInfo[1] ?? null) !== 1062) {
            throw $exception;
        }
        flash('error', 'No se pudo guardar la cuenta. Comprueba que el correo no esté registrado.');
    }

    redirect('/admin/users.php');
}

$users = $repository->all();
$roles = $repository->roles();
$pageTitle = 'Gestión de usuarios';
require __DIR__ . '/../views/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h2 mb-1">Gestión de usuarios</h1>
        <p class="text-secondary mb-0">Solo administradores pueden crear, editar o eliminar cuentas.</p>
    </div>
</div>

<section class="card shadow-sm mb-4">
    <div class="card-body">
        <h2 class="h5">Crear cuenta</h2>
        <form method="post" action="<?= e(app_url('/admin/users.php')) ?>" class="row g-3">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="create">
            <div class="col-md-3">
                <label class="form-label" for="new-name">Nombre</label>
                <input class="form-control" id="new-name" name="nombre" maxlength="100" required>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="new-email">Correo</label>
                <input class="form-control" id="new-email" name="correo" type="email" maxlength="190" required>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="new-password">Contraseña temporal</label>
                <input class="form-control" id="new-password" name="password" type="password"
                       minlength="12" maxlength="72" required>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="new-role">Rol</label>
                <select class="form-select" id="new-role" name="rol_id" required>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= e($role['id']) ?>"><?= e($role['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="new-status">Estado</label>
                <select class="form-select" id="new-status" name="estado">
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                </select>
            </div>
            <div class="col-12">
                <button class="btn btn-primary" type="submit">Crear usuario</button>
            </div>
        </form>
    </div>
</section>

<section>
    <h2 class="h4">Cuentas registradas <span class="badge text-bg-secondary"><?= count($users) ?></span></h2>
    <?php if (!$users): ?>
        <p class="alert alert-info">No hay cuentas registradas.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped bg-white align-middle">
                <thead class="table-light">
                <tr>
                    <th scope="col">Cuenta</th>
                    <th scope="col">Rol y estado</th>
                    <th scope="col" class="account-actions">Acciones</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td>
                            <strong><?= e($user['nombre']) ?></strong><br>
                            <span class="text-secondary"><?= e($user['correo']) ?></span><br>
                            <small class="text-secondary">ID <?= e($user['id']) ?> · Creada <?= e($user['creado_en']) ?></small>
                        </td>
                        <td>
                            <form method="post" action="<?= e(app_url('/admin/users.php')) ?>" class="row g-2">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="id" value="<?= e($user['id']) ?>">
                                <div class="col-sm-6">
                                    <label class="visually-hidden" for="role-<?= e($user['id']) ?>">Rol</label>
                                    <select class="form-select form-select-sm" id="role-<?= e($user['id']) ?>"
                                            name="rol_id">
                                        <?php foreach ($roles as $role): ?>
                                            <option value="<?= e($role['id']) ?>"
                                                <?= $user['rol'] === $role['nombre'] ? 'selected' : '' ?>>
                                                <?= e($role['nombre']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <label class="visually-hidden" for="status-<?= e($user['id']) ?>">Estado</label>
                                    <select class="form-select form-select-sm" id="status-<?= e($user['id']) ?>"
                                            name="estado">
                                        <option value="activo" <?= $user['estado'] === 'activo' ? 'selected' : '' ?>>Activo</option>
                                        <option value="inactivo" <?= $user['estado'] === 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="visually-hidden" for="name-<?= e($user['id']) ?>">Nombre</label>
                                    <input class="form-control form-control-sm" id="name-<?= e($user['id']) ?>"
                                           name="nombre" maxlength="100" required value="<?= e($user['nombre']) ?>">
                                </div>
                                <div class="col-12">
                                    <label class="visually-hidden" for="email-<?= e($user['id']) ?>">Correo</label>
                                    <input class="form-control form-control-sm" id="email-<?= e($user['id']) ?>"
                                           name="correo" type="email" maxlength="190" required
                                           value="<?= e($user['correo']) ?>">
                                </div>
                                <div class="col-12">
                                    <label class="visually-hidden" for="password-<?= e($user['id']) ?>">Nueva contraseña opcional</label>
                                    <input class="form-control form-control-sm" id="password-<?= e($user['id']) ?>"
                                           name="password" type="password" minlength="12" maxlength="72"
                                           autocomplete="new-password" placeholder="Nueva contraseña (opcional)">
                                </div>
                                <div class="col-12">
                                    <button class="btn btn-sm btn-outline-primary" type="submit">Guardar cambios</button>
                                </div>
                            </form>
                        </td>
                        <td>
                            <form method="post" action="<?= e(app_url('/admin/users.php')) ?>"
                                  onsubmit="return confirm('¿Eliminar esta cuenta? Esta acción no se puede deshacer.');">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= e($user['id']) ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit"
                                    <?= (int) $user['id'] === (int) $actor['id'] ? 'disabled title="No puedes eliminar tu propia cuenta."' : '' ?>>
                                    Eliminar
                                </button>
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
