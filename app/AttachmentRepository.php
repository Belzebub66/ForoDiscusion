<?php
declare(strict_types=1);

final class AttachmentRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function forPublication(int $publicationId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT a.id, a.publicacion_id, a.subido_por, a.nombre_original,
                    a.clave_almacenamiento, a.tipo_mime, a.tamano_bytes, a.creado_en,
                    u.nombre AS uploader
             FROM adjuntos a
             LEFT JOIN usuarios u ON u.id = a.subido_por
             WHERE a.publicacion_id = :publication_id
             ORDER BY a.creado_en, a.id'
        );
        $statement->execute(['publication_id' => $publicationId]);

        return $statement->fetchAll();
    }

    public function forAccess(int $attachmentId, int $viewerId, bool $isAdmin): ?array
    {
        $sql =
            'SELECT a.id, a.publicacion_id, a.subido_por, a.nombre_original,
                    a.clave_almacenamiento, a.tipo_mime, a.tamano_bytes, a.creado_en,
                    p.estado AS publicacion_estado, p.autor_id AS autor_publicacion
             FROM adjuntos a
             INNER JOIN publicaciones p ON p.id = a.publicacion_id
             WHERE a.id = :id';
        $parameters = ['id' => $attachmentId];
        if (!$isAdmin) {
            $sql .= ' AND (p.estado = :published OR p.autor_id = :viewer_id)';
            $parameters['published'] = 'publicada';
            $parameters['viewer_id'] = $viewerId;
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetch() ?: null;
    }

    public function canManagePublication(int $publicationId, int $actorId, bool $isAdmin): bool
    {
        $sql = 'SELECT EXISTS(SELECT 1 FROM publicaciones WHERE id = :id';
        $parameters = ['id' => $publicationId];
        if (!$isAdmin) {
            $sql .= ' AND autor_id = :actor_id';
            $parameters['actor_id'] = $actorId;
        }
        $sql .= ')';

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        return (bool) $statement->fetchColumn();
    }

    public function add(
        int $publicationId,
        int $uploaderId,
        string $originalName,
        string $storageKey,
        string $mimeType,
        int $size
    ): void {
        $statement = $this->pdo->prepare(
            'INSERT INTO adjuntos
                (publicacion_id, subido_por, nombre_original, clave_almacenamiento, tipo_mime, tamano_bytes)
             VALUES
                (:publication_id, :uploader_id, :original_name, :storage_key, :mime_type, :size)'
        );
        $statement->execute([
            'publication_id' => $publicationId,
            'uploader_id' => $uploaderId,
            'original_name' => $originalName,
            'storage_key' => $storageKey,
            'mime_type' => $mimeType,
            'size' => $size,
        ]);
    }

    public function delete(int $attachmentId, int $actorId, bool $isAdmin): array
    {
        $this->pdo->beginTransaction();

        try {
            $sql = 'SELECT a.id, a.publicacion_id, a.subido_por, a.clave_almacenamiento
                    FROM adjuntos a
                    INNER JOIN publicaciones p ON p.id = a.publicacion_id
                    WHERE a.id = :id';
            $parameters = ['id' => $attachmentId];
            if (!$isAdmin) {
                $sql .= ' AND (p.estado = :published OR p.autor_id = :viewer_id)';
                $parameters['published'] = 'publicada';
                $parameters['viewer_id'] = $actorId;
            }

            $statement = $this->pdo->prepare($sql);
            $statement->execute($parameters);
            $attachment = $statement->fetch();

            if (!$attachment) {
                throw new DomainException('El archivo no existe o no tienes permiso para acceder a él.');
            }
            if (!$isAdmin && (int) $attachment['subido_por'] !== $actorId) {
                throw new DomainException('Solo quien subió el archivo o un administrador puede eliminarlo.');
            }

            $delete = $this->pdo->prepare('DELETE FROM adjuntos WHERE id = :id');
            $delete->execute(['id' => $attachmentId]);
            $this->pdo->commit();

            return $attachment;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
}
