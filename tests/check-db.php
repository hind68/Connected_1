<?php
declare(strict_types=1);

try {
    require __DIR__ . '/../php/connect.php';
    foreach (['users', 'wishlists'] as $table) {
        $result = $conn->query("SHOW TABLES LIKE '" . $conn->real_escape_string($table) . "'");
        if ($result->num_rows !== 1) throw new RuntimeException("Table manquante : $table");
    }
    fwrite(STDOUT, "Connexion MySQL et schéma : OK\n");
} catch (Throwable $error) {
    fwrite(STDERR, "Échec du contrôle MySQL : " . $error->getMessage() . "\n");
    exit(1);
}
