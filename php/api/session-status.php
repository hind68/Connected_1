<?php
declare(strict_types=1);
require_once __DIR__ . '/../session.php';
require_once __DIR__ . '/../csrf.php';
startAppSession();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$name = (string) ($_SESSION['name'] ?? '');
echo json_encode([
    'authenticated' => isAuthenticated(),
    'firstName' => $name === '' ? null : explode(' ', trim($name))[0],
    'csrfToken' => csrfToken(),
], JSON_UNESCAPED_UNICODE);
