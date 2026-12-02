<?php
declare(strict_types=1);

final class ForumRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function topics(bool $activeOnly = false): array
    {
        $sql = 'SELECT t.id, t.nombre, t.slug, t.descripcion, t.estado, t.creado_en,
                       u.nombre AS creador,
                       COUNT(p.id) AS publicaciones_count
                FROM temas t
                LEFT JOIN usuarios u ON u.id = t.creado_por
                LEFT JOIN publicaciones p ON p.tema_id = t.id';
        if ($activeOnly) {
            $sql .= " WHERE t.estado = 'activo'";
        }
        $sql .= ' GROUP BY t.id, t.nombre, t.slug, t.descripcion, t.estado, t.creado_en, u.nombre
                  ORDER BY t.nombre';

        return $this->pdo->query($sql)->fetchAll();
    }

    public function topic(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, nombre, slug, descripcion, estado
             FROM temas
             WHERE id = :id'
        );
        $statement->execute(['id' => $id]);

        return $statement->fetch() ?: null;
    }

    public function createTopic(int $creatorId, string $name, string $slug, string $description, string $status): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO temas (creado_por, nombre, slug, descripcion, estado)
             VALUES (:creado_por, :nombre, :slug, :descripcion, :estado)'
        );
        $statement->execute([
            'creado_por' => $creatorId,
            'nombre' => $name,
            'slug' => $slug,
            'descripcion' => $description,
            'estado' => $status,
        ]);
    }

    public function updateTopic(int $id, string $name, string $slug, string $description, string $status): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE temas
             SET nombre = :nombre, slug = :slug, descripcion = :descripcion, estado = :estado
             WHERE id = :id'
        );
        $statement->execute([
            'nombre' => $name,
            'slug' => $slug,
            'descripcion' => $description,
            'estado' => $status,
            'id' => $id,
        ]);

        if ($statement->rowCount() === 0 && $this->topic($id) === null) {
            throw new DomainException('El tema seleccionado ya no existe.');
        }
    }

    public function deleteTopic(int $id): void
    {
        $statement = $this->pdo->prepare('DELETE FROM temas WHERE id = :id');
        $statement->execute(['id' => $id]);

        if ($statement->rowCount() === 0) {
            throw new DomainException('El tema seleccionado ya no existe.');
        }
    }

    public function publications(?int $viewerId, bool $isAdmin, ?int $topicId = null): array
    {
        $conditions = [];
        $parameters = [];

        if (!$isAdmin && $viewerId === null) {
            $conditions[] = "p.estado = 'publicada'";
        } elseif (!$isAdmin) {
            $conditions[] = "(p.estado = 'publicada' OR p.autor_id = :viewer_id)";
            $parameters['viewer_id'] = $viewerId;
        }
        if ($topicId !== null) {
            $conditions[] = 'p.tema_id = :tema_id';
            $parameters['tema_id'] = $topicId;
        }

        $sql = 'SELECT p.id, p.tema_id, p.autor_id, p.titulo, p.contenido, p.estado,
                       p.creado_en, p.actualizado_en, t.nombre AS tema,
                       u.nombre AS autor,
                       (SELECT COUNT(*) FROM comentarios c WHERE c.publicacion_id = p.id) AS comentarios_count
                FROM publicaciones p
                INNER JOIN temas t ON t.id = p.tema_id
                LEFT JOIN usuarios u ON u.id = p.autor_id';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY p.creado_en DESC, p.id DESC';

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public function searchPublications(
        ?int $viewerId,
        bool $isAdmin,
        string $query,
        ?int $topicId,
        ?string $status,
        string $sort,
        ?int $limit = 100
    ): array {
        $conditions = [];
        $parameters = [];

        if (!$isAdmin && $viewerId === null) {
            $conditions[] = "p.estado = 'publicada'";
        } elseif (!$isAdmin) {
            $conditions[] = "(p.estado = 'publicada' OR p.autor_id = :viewer_id)";
            $parameters['viewer_id'] = $viewerId;
        }
        if ($query !== '') {
            $term = strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']);
            $pattern = '%' . $term . '%';
            $conditions[] = "(p.titulo LIKE :title_term ESCAPE '!'
                             OR p.contenido LIKE :content_term ESCAPE '!'
                             OR t.nombre LIKE :topic_term ESCAPE '!'
                             OR u.nombre LIKE :author_term ESCAPE '!')";
            $parameters['title_term'] = $pattern;
            $parameters['content_term'] = $pattern;
            $parameters['topic_term'] = $pattern;
            $parameters['author_term'] = $pattern;
        }
        if ($topicId !== null) {
            $conditions[] = 'p.tema_id = :tema_id';
            $parameters['tema_id'] = $topicId;
        }
        if ($status !== null) {
            $conditions[] = 'p.estado = :estado';
            $parameters['estado'] = $status;
        }

        $orderBy = [
            'newest' => 'p.creado_en DESC, p.id DESC',
            'oldest' => 'p.creado_en ASC, p.id ASC',
            'title' => 'p.titulo ASC, p.id ASC',
        ][$sort] ?? 'p.creado_en DESC, p.id DESC';

        $sql = 'SELECT p.id, p.tema_id, p.autor_id, p.titulo, p.contenido, p.estado,
                       p.creado_en, p.actualizado_en, t.nombre AS tema,
                       u.nombre AS autor,
                       (SELECT COUNT(*) FROM comentarios c WHERE c.publicacion_id = p.id) AS comentarios_count
                FROM publicaciones p
                INNER JOIN temas t ON t.id = p.tema_id
                LEFT JOIN usuarios u ON u.id = p.autor_id';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY ' . $orderBy;
        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, min($limit, 5000));
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public function emailExists(string $email): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT EXISTS(
                SELECT 1 FROM usuarios WHERE correo = :correo
             )'
        );
        $statement->execute(['correo' => $email]);

        return (bool) $statement->fetchColumn();
    }

    public function comments(int $publicationId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT c.id, c.publicacion_id, c.autor_id, c.contenido, c.creado_en,
                    c.actualizado_en, u.nombre AS autor
             FROM comentarios c
             LEFT JOIN usuarios u ON u.id = c.autor_id
             WHERE c.publicacion_id = :publicacion_id
             ORDER BY c.creado_en ASC, c.id ASC'
        );
        $statement->execute(['publicacion_id' => $publicationId]);

        return $statement->fetchAll();
    }

    public function createComment(int $publicationId, int $authorId, bool $isAdmin, string $content): void
    {
        $publication = $this->publication($publicationId);
        if ($publication === null) {
            throw new DomainException('La publicación ya no existe.');
        }
        if ($publication['estado'] !== 'publicada' && !$isAdmin) {
            throw new DomainException('Solo se puede comentar una publicación publicada.');
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO comentarios (publicacion_id, autor_id, contenido)
             VALUES (:publicacion_id, :autor_id, :contenido)'
        );
        $statement->execute([
            'publicacion_id' => $publicationId,
            'autor_id' => $authorId,
            'contenido' => $content,
        ]);
    }

    public function deleteComment(int $commentId, int $actorId, bool $isAdmin): void
    {
        $statement = $this->pdo->prepare(
            'SELECT id, autor_id FROM comentarios WHERE id = :id'
        );
        $statement->execute(['id' => $commentId]);
        $comment = $statement->fetch();

        if (!$comment) {
            throw new DomainException('El comentario ya no existe.');
        }
        if (!$isAdmin && (int) $comment['autor_id'] !== $actorId) {
            throw new DomainException('Solo puedes eliminar tus propios comentarios.');
        }

        $delete = $this->pdo->prepare('DELETE FROM comentarios WHERE id = :id');
        $delete->execute(['id' => $commentId]);
    }

    public function publication(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT p.id, p.tema_id, p.autor_id, p.titulo, p.contenido, p.estado,
                    t.nombre AS tema, u.nombre AS autor
             FROM publicaciones p
             INNER JOIN temas t ON t.id = p.tema_id
             LEFT JOIN usuarios u ON u.id = p.autor_id
             WHERE p.id = :id'
        );
        $statement->execute(['id' => $id]);

        return $statement->fetch() ?: null;
    }

    public function createPublication(
        int $authorId,
        int $topicId,
        string $title,
        string $content,
        string $status
    ): void {
        $this->assertActiveTopic($topicId);
        $statement = $this->pdo->prepare(
            'INSERT INTO publicaciones (tema_id, autor_id, titulo, contenido, estado)
             VALUES (:tema_id, :autor_id, :titulo, :contenido, :estado)'
        );
        $statement->execute([
            'tema_id' => $topicId,
            'autor_id' => $authorId,
            'titulo' => $title,
            'contenido' => $content,
            'estado' => $status,
        ]);
    }

    public function updatePublication(
        int $id,
        int $actorId,
        bool $isAdmin,
        int $topicId,
        string $title,
        string $content,
        string $status
    ): void {
        $publication = $this->publication($id);
        if ($publication === null) {
            throw new DomainException('La publicación seleccionada ya no existe.');
        }
        if (!$isAdmin && (int) $publication['autor_id'] !== $actorId) {
            throw new DomainException('Solo puedes editar tus propias publicaciones.');
        }

        $this->assertActiveTopic($topicId);
        $statement = $this->pdo->prepare(
            'UPDATE publicaciones
             SET tema_id = :tema_id, titulo = :titulo, contenido = :contenido, estado = :estado
             WHERE id = :id'
        );
        $statement->execute([
            'tema_id' => $topicId,
            'titulo' => $title,
            'contenido' => $content,
            'estado' => $status,
            'id' => $id,
        ]);
    }

    public function deletePublication(int $id, int $actorId, bool $isAdmin): void
    {
        $publication = $this->publication($id);
        if ($publication === null) {
            throw new DomainException('La publicación seleccionada ya no existe.');
        }
        if (!$isAdmin && (int) $publication['autor_id'] !== $actorId) {
            throw new DomainException('Solo puedes eliminar tus propias publicaciones.');
        }

        $statement = $this->pdo->prepare('DELETE FROM publicaciones WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    public function activeTopics(): array
    {
        $statement = $this->pdo->query(
            "SELECT id, nombre FROM temas WHERE estado = 'activo' ORDER BY nombre"
        );

        return $statement->fetchAll();
    }

    private function assertActiveTopic(int $topicId): void
    {
        $statement = $this->pdo->prepare(
            "SELECT id FROM temas WHERE id = :id AND estado = 'activo'"
        );
        $statement->execute(['id' => $topicId]);

        if ($statement->fetchColumn() === false) {
            throw new DomainException('Selecciona un tema existente y activo.');
        }
    }
}
