<?php
declare(strict_types=1);

final class AttachmentStorage
{
    public const MAX_BYTES = 5242880;

    private const ALLOWED_TYPES = [
        'application/pdf' => ['pdf'],
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
    ];

    private string $directory;

    public function __construct()
    {
        $configuredDirectory = getenv('UPLOAD_STORAGE_PATH');
        $this->directory = $configuredDirectory !== false && $configuredDirectory !== ''
            ? $configuredDirectory
            : dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'attachments';
    }

    public function inspect(array $upload): array
    {
        $error = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error !== UPLOAD_ERR_OK) {
            $message = match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'El archivo supera el tamaño permitido.',
                UPLOAD_ERR_PARTIAL => 'El archivo se recibió incompleto. Intenta subirlo nuevamente.',
                UPLOAD_ERR_NO_FILE => 'Selecciona un archivo para adjuntar.',
                UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'El servidor no pudo guardar el archivo temporal.',
                UPLOAD_ERR_EXTENSION => 'Una extensión del servidor rechazó la carga.',
                default => 'No se pudo recibir el archivo.',
            };
            throw new DomainException($message);
        }

        $temporaryPath = $upload['tmp_name'] ?? '';
        if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
            throw new DomainException('La carga recibida no es un archivo válido.');
        }

        $size = filesize($temporaryPath);
        if ($size === false || $size < 1 || $size > self::MAX_BYTES) {
            throw new DomainException('El archivo debe tener entre 1 byte y 5 MB.');
        }

        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file($temporaryPath);
        if (!is_string($mimeType) || !isset(self::ALLOWED_TYPES[$mimeType])) {
            throw new DomainException('Tipo de archivo rechazado. Solo se permiten PDF, JPG y PNG.');
        }

        $originalName = $this->safeOriginalName($upload['name'] ?? '');
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($extension, self::ALLOWED_TYPES[$mimeType], true)) {
            throw new DomainException('La extensión del archivo no coincide con su contenido.');
        }

        if (str_starts_with($mimeType, 'image/')) {
            $imageInfo = getimagesize($temporaryPath);
            if ($imageInfo === false || ($imageInfo['mime'] ?? null) !== $mimeType) {
                throw new DomainException('La imagen está dañada o no coincide con su tipo declarado.');
            }
        }

        return [
            'tmp_name' => $temporaryPath,
            'name' => $originalName,
            'mime_type' => $mimeType,
            'size' => (int) $size,
        ];
    }

    public function store(array $file): string
    {
        if (!is_uploaded_file($file['tmp_name'])) {
            throw new DomainException('La carga recibida no es un archivo válido.');
        }

        if (!is_dir($this->directory)
            && !mkdir($this->directory, 0750, true)
            && !is_dir($this->directory)) {
            throw new RuntimeException('No se pudo crear el directorio privado de adjuntos.');
        }

        $storageKey = $this->uuid();
        $destination = $this->pathFor($storageKey);
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('No se pudo guardar el archivo adjunto en el almacenamiento privado.');
        }
        if (!chmod($destination, 0640)) {
            if (!unlink($destination)) {
                throw new RuntimeException('No se pudieron aplicar permisos privados ni retirar el archivo recién cargado.');
            }
            throw new RuntimeException('No se pudieron aplicar permisos privados al archivo adjunto.');
        }

        return $storageKey;
    }

    public function pathFor(string $storageKey): string
    {
        if (!preg_match('/^[a-f0-9-]{36}$/i', $storageKey)) {
            throw new InvalidArgumentException('Clave de almacenamiento no válida.');
        }

        return $this->directory . DIRECTORY_SEPARATOR . strtolower($storageKey) . '.bin';
    }

    public function remove(string $storageKey): void
    {
        $path = $this->pathFor($storageKey);
        if (is_file($path) && !unlink($path)) {
            throw new RuntimeException('No se pudo eliminar el archivo físico del almacenamiento privado.');
        }
    }

    private function safeOriginalName(mixed $name): string
    {
        if (!is_string($name)) {
            throw new DomainException('El nombre del archivo no es válido.');
        }

        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name);
        $name = trim((string) $name);

        if ($name === '' || mb_strlen($name) > 255) {
            throw new DomainException('El nombre del archivo está vacío o supera los 255 caracteres.');
        }

        return $name;
    }

    private function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12)
        );
    }
}
