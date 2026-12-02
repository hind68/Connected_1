<?php
declare(strict_types=1);
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/csrf.php';
startAppSession();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfIsValid($_POST['csrf_token'] ?? null)) { http_response_code(403); exit('Requête invalide.'); }
clearAppSession();
header('Location: login.php');
exit;
