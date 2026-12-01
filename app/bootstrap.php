<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('foro_ml_session');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

$configuredBasePath = getenv('APP_BASE_PATH');
if ($configuredBasePath !== false) {
    $basePath = '/' . trim($configuredBasePath, '/');
    $basePath = $basePath === '/' ? '' : $basePath;
} else {
    $projectRoot = realpath(dirname(__DIR__));
    $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $relativePath = ($projectRoot !== false && $documentRoot !== false
        && str_starts_with($projectRoot, $documentRoot))
        ? substr($projectRoot, strlen($documentRoot))
        : '';
    $basePath = str_replace(DIRECTORY_SEPARATOR, '/', $relativePath);
    $basePath = rtrim($basePath, '/');
}
define('APP_BASE_PATH', $basePath);

$pdo = require __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/UserRepository.php';
require_once __DIR__ . '/ForumRepository.php';
require_once __DIR__ . '/AttachmentRepository.php';
require_once __DIR__ . '/AttachmentStorage.php';

function app_url(string $path): string
{
    return APP_BASE_PATH . '/' . ltrim($path, '/');
}

function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input_string(array $input, string $key): string
{
    $value = $input[$key] ?? '';

    return is_string($value) ? $value : '';
}

function slugify(string $value): string
{
    $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
    if ($ascii === false) {
        throw new RuntimeException('No se pudo convertir el nombre del tema a formato slug.');
    }

    $slug = strtolower($ascii);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim((string) $slug, '-');

    return $slug !== '' ? substr($slug, 0, 120) : 'tema';
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function valid_csrf_token(mixed $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }

    $stored = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);

    return is_string($stored) ? $stored : null;
}

function redirect(string $path): never
{
    header('Location: ' . app_url($path));
    exit;
}
