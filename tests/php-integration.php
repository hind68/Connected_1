<?php
declare(strict_types=1);

$database = getenv('DB_NAME') ?: '';
if (!str_ends_with($database, '_test')) {
    fwrite(STDERR, "Refus : DB_NAME doit se terminer par _test.\n");
    exit(1);
}
require __DIR__ . '/../php/connect.php';

$failures = 0;
function verify(bool $condition, string $label): void {
    global $failures;
    echo ($condition ? '[OK] ' : '[ECHEC] ') . $label . PHP_EOL;
    if (!$condition) $failures++;
}

$email = 'integration-' . bin2hex(random_bytes(6)) . '@example.test';
$password = 'Test-pass-2026';
$conn->begin_transaction();
try {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $statement = $conn->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
    $name = 'Test Connected';
    $statement->bind_param('sss', $name, $email, $hash);
    $statement->execute();
    $userId = $conn->insert_id;
    verify($userId > 0, 'inscription enregistrée en base de test');

    $statement = $conn->prepare('SELECT password_hash FROM users WHERE email = ?');
    $statement->bind_param('s', $email);
    $statement->execute();
    $stored = $statement->get_result()->fetch_assoc();
    verify(password_verify($password, $stored['password_hash']), 'connexion avec le bon mot de passe');
    verify(!password_verify('mauvais-mot-de-passe', $stored['password_hash']), 'mauvais mot de passe refusé');

    $key = hash('sha256', 'Produit test|/test.jpg');
    $product = 'Produit test'; $price = 99.50; $image = '/test.jpg';
    $statement = $conn->prepare('INSERT INTO wishlists (user_id, product_key, product_name, price, image_path) VALUES (?, ?, ?, ?, ?)');
    $statement->bind_param('issds', $userId, $key, $product, $price, $image);
    $statement->execute();
    verify($statement->affected_rows === 1, 'favori ajouté');

    $statement = $conn->prepare('SELECT COUNT(*) AS total FROM wishlists WHERE user_id = ?');
    $statement->bind_param('i', $userId);
    $statement->execute();
    verify((int) $statement->get_result()->fetch_assoc()['total'] === 1, 'favori persistant après nouvelle requête');

    $statement = $conn->prepare('DELETE FROM wishlists WHERE user_id = ? AND product_key = ?');
    $statement->bind_param('is', $userId, $key);
    $statement->execute();
    verify($statement->affected_rows === 1, 'favori supprimé');
} finally {
    $conn->rollback();
}
exit($failures === 0 ? 0 : 1);
