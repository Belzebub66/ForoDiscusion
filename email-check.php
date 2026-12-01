<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require_login($pdo);

header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('No');
}

if (!valid_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('No');
}

$email = strtolower(trim(input_string($_POST, 'correo')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
    http_response_code(400);
    exit('No');
}

echo (new ForumRepository($pdo))->emailExists($email) ? 'No' : 'Sí';
