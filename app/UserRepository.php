<?php
declare(strict_types=1);

final class UserRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function all(): array
    {
        return $this->pdo->query(
            'SELECT u.id, u.nombre, u.correo, u.estado, u.creado_en, r.nombre AS rol
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id
             ORDER BY u.id'
        )->fetchAll();
    }

    public function roles(): array
    {
        return $this->pdo->query('SELECT id, nombre FROM roles ORDER BY id')->fetchAll();
    }

    public function updateProfile(int $userId, string $name, string $description): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE usuarios
             SET nombre = :nombre, descripcion = :descripcion
             WHERE id = :id AND estado = :estado'
        );
        $statement->execute([
            'nombre' => $name,
            'descripcion' => $description,
            'id' => $userId,
            'estado' => 'activo',
        ]);

        if ($statement->rowCount() === 0) {
            $check = $this->pdo->prepare(
                'SELECT EXISTS(
                    SELECT 1 FROM usuarios WHERE id = :id AND estado = :estado
                )'
            );
            $check->execute(['id' => $userId, 'estado' => 'activo']);
            if (!(bool) $check->fetchColumn()) {
                throw new DomainException('No se pudo encontrar la cuenta activa para actualizar el perfil.');
            }
        }
    }

    public function create(
        string $name,
        string $email,
        string $password,
        int $roleId,
        string $status
    ): void {
        $statement = $this->pdo->prepare(
            'INSERT INTO usuarios (rol_id, nombre, correo, password_hash, estado)
             VALUES (:rol_id, :nombre, :correo, :password_hash, :estado)'
        );
        $statement->execute([
            'rol_id' => $roleId,
            'nombre' => $name,
            'correo' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'estado' => $status,
        ]);
    }

    public function update(
        int $id,
        string $name,
        string $email,
        int $roleId,
        string $status,
        ?string $password,
        int $actingUserId
    ): void {
        $this->pdo->beginTransaction();

        try {
            $this->lockAdministratorRole();
            $target = $this->findForUpdate($id);
            if ($target === null) {
                throw new DomainException('La cuenta seleccionada ya no existe.');
            }

            if ($id === $actingUserId && (
                $target['rol'] !== 'administrador'
                || $roleId !== (int) $target['rol_id']
                || $status !== 'activo'
            )) {
                throw new DomainException('No puedes cambiar tu propio rol ni desactivar tu cuenta.');
            }

            $willRemainAdmin = $target['rol'] === 'administrador'
                && $roleId === (int) $target['rol_id']
                && $status === 'activo';
            $this->protectLastAdministrator($target, $willRemainAdmin);

            $sql = 'UPDATE usuarios
                    SET nombre = :nombre, correo = :correo, rol_id = :rol_id, estado = :estado';
            $parameters = [
                'nombre' => $name,
                'correo' => $email,
                'rol_id' => $roleId,
                'estado' => $status,
                'id' => $id,
            ];

            if ($password !== null) {
                $sql .= ', password_hash = :password_hash';
                $parameters['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            }

            $sql .= ' WHERE id = :id';
            $statement = $this->pdo->prepare($sql);
            $statement->execute($parameters);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function delete(int $id, int $actingUserId): void
    {
        if ($id === $actingUserId) {
            throw new DomainException('No puedes eliminar tu propia cuenta.');
        }

        $this->pdo->beginTransaction();

        try {
            $this->lockAdministratorRole();
            $target = $this->findForUpdate($id);
            if ($target === null) {
                throw new DomainException('La cuenta seleccionada ya no existe.');
            }

            $this->protectLastAdministrator($target, false);

            $statement = $this->pdo->prepare('DELETE FROM usuarios WHERE id = :id');
            $statement->execute(['id' => $id]);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function lockAdministratorRole(): void
    {
        $this->pdo->query(
            "SELECT id FROM roles WHERE nombre = 'administrador' FOR UPDATE"
        )->fetch();
    }

    private function findForUpdate(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT u.id, u.rol_id, u.estado, r.nombre AS rol
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id
             WHERE u.id = :id
             FOR UPDATE'
        );
        $statement->execute(['id' => $id]);

        return $statement->fetch() ?: null;
    }

    private function protectLastAdministrator(array $target, bool $willRemainAdmin): void
    {
        if ($target['rol'] !== 'administrador' || $target['estado'] !== 'activo' || $willRemainAdmin) {
            return;
        }

        $count = $this->pdo->query(
            "SELECT COUNT(*)
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id
             WHERE r.nombre = 'administrador' AND u.estado = 'activo'"
        )->fetchColumn();

        if ((int) $count <= 1) {
            throw new DomainException('Debe permanecer al menos una cuenta administradora activa.');
        }
    }
}
