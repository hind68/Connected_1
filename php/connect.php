<?php
declare(strict_types=1);

function envValue(string $key, string $default = ''): string
{
    $value = getenv($key);
    return $value === false ? $default : $value;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(
        envValue('DB_HOST', '127.0.0.1'),
        envValue('DB_USER', 'connected_portfolio'),
        envValue('DB_PASSWORD'),
        envValue('DB_NAME', 'connected_portfolio'),
        (int) envValue('DB_PORT', '3306')
    );
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $exception) {
    error_log('Database connection failed: ' . $exception->getMessage());
    if (PHP_SAPI === 'cli') {
        throw $exception;
    }
    http_response_code(503);
    exit('Le service est temporairement indisponible. Vérifiez la configuration de la base de données.');
}
