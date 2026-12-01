<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Método no permitido.');
}

if (!valid_csrf_token($_POST['csrf_token'] ?? null)) {
    flash('error', 'El formulario expiró. Inténtalo nuevamente.');
    redirect('/index.php');
}

logout();
redirect('/login.php');
