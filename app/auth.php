<?php
declare(strict_types=1);

function current_user(PDO $pdo): ?array
{
    static $loaded = false;
    static $user = null;

    if ($loaded) {
        return $user;
    }
    $loaded = true;

    $userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$userId) {
        return null;
    }

    $statement = $pdo->prepare(
        'SELECT u.id, u.nombre, u.descripcion, u.correo, u.estado, r.nombre AS rol
         FROM usuarios u
         INNER JOIN roles r ON r.id = u.rol_id
         WHERE u.id = :id AND u.estado = :estado'
    );
    $statement->execute(['id' => $userId, 'estado' => 'activo']);
    $user = $statement->fetch() ?: null;

    if ($user === null) {
        unset($_SESSION['user_id']);
    }

    return $user;
}

function require_login(PDO $pdo): array
{
    $user = current_user($pdo);
    if ($user === null) {
        flash('error', 'Inicia sesión para continuar.');
        redirect('/login.php');
    }

    return $user;
}

function require_role(PDO $pdo, string $role): array
{
    $user = require_login($pdo);
    if ($user['rol'] !== $role) {
        http_response_code(403);
        exit('No tienes permisos para acceder a esta sección.');
    }

    return $user;
}

function authenticate(PDO $pdo, string $email, string $password): bool
{
    $statement = $pdo->prepare(
        'SELECT id, password_hash
         FROM usuarios
         WHERE correo = :correo AND estado = :estado
         LIMIT 1'
    );
    $statement->execute(['correo' => $email, 'estado' => 'activo']);
    $user = $statement->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }

    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $update = $pdo->prepare('UPDATE usuarios SET password_hash = :hash WHERE id = :id');
        $update->execute([
            'hash' => password_hash($password, PASSWORD_DEFAULT),
            'id' => $user['id'],
        ]);
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    unset($_SESSION['csrf_token']);

    return true;
}

function logout(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $parameters = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $parameters['path'],
            'domain' => $parameters['domain'],
            'secure' => $parameters['secure'],
            'httponly' => $parameters['httponly'],
            'samesite' => $parameters['samesite'] ?? 'Lax',
        ]);
    }

    session_destroy();
}
