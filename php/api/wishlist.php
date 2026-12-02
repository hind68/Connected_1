<?php
declare(strict_types=1);
require_once __DIR__ . '/../session.php';
require_once __DIR__ . '/../csrf.php';
startAppSession();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!isAuthenticated()) {
    http_response_code(401);
    echo json_encode(['error' => 'Authentication required']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST', 'DELETE'], true)) {
    header('Allow: GET, POST, DELETE');
    http_response_code(405);
    exit;
}
if ($method !== 'GET' && !csrfIsValid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid CSRF token']);
    exit;
}

$userId = (int) $_SESSION['user_id'];
if ($method === 'POST' || $method === 'DELETE') {
    $body = file_get_contents('php://input', false, null, 0, 4097);
    if ($body === false || strlen($body) > 4096) {
        http_response_code(413);
        echo json_encode(['error' => 'Request body is too large']);
        exit;
    }
    $payload = json_decode($body);
    $name = $payload->name ?? null;
    $image = $payload->image ?? null;
    if (!is_string($name) || $name === '' || mb_strlen($name) > 160
        || !is_string($image) || $image === '' || mb_strlen($image) > 500) {
        http_response_code(422);
        echo json_encode(['error' => 'Invalid product']);
        exit;
    }
    if ($method === 'POST') {
        require __DIR__ . '/../catalog.php';
        $price = catalogProductPrice($name, $image);
        if ($price === null) {
            http_response_code(422);
            echo json_encode(['error' => 'Unknown catalog product']);
            exit;
        }
    }
}

require __DIR__ . '/../connect.php';
if ($method !== 'GET') {
    $productKey = hash('sha256', $name . '|' . $image);
    if ($method === 'POST') {
        $statement = $conn->prepare('INSERT INTO wishlists (user_id, product_key, product_name, price, image_path) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE product_name = VALUES(product_name), price = VALUES(price), image_path = VALUES(image_path)');
        $statement->bind_param('issds', $userId, $productKey, $name, $price, $image);
    } else {
        $statement = $conn->prepare('DELETE FROM wishlists WHERE user_id = ? AND product_key = ?');
        $statement->bind_param('is', $userId, $productKey);
    }
    $statement->execute();
}

$statement = $conn->prepare('SELECT product_name AS name, price, image_path AS image FROM wishlists WHERE user_id = ? ORDER BY created_at DESC');
$statement->bind_param('i', $userId);
$statement->execute();
echo json_encode(['items' => $statement->get_result()->fetch_all(MYSQLI_ASSOC)], JSON_UNESCAPED_UNICODE);
