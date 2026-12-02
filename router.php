<?php
declare(strict_types=1);

// Expose only application pages and public assets in the local preview.
$requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = is_string($requestPath) ? rawurldecode($requestPath) : '';
if ($path === '/favicon.ico') {
    header('Location: /assets/favicon-black.png', true, 302);
    return true;
}

$pages = [
    '/', '/index.html',
    '/html/categorie1.html', '/html/categorie2.html', '/html/categorie3.html',
    '/html/promo.html', '/html/cartPage.html', '/html/favoris.html',
    '/php/index.php', '/php/login.php', '/php/signUp.php', '/php/logout.php',
    '/php/api/session-status.php', '/php/api/wishlist.php',
];
if (in_array($path, $pages, true) || preg_match(
    '~\A/(?:css/[a-z0-9-]+\.css|js/[a-z0-9-]+\.js|assets/favicon-black\.png)\z~i',
    $path
)) {
    return false;
}

$storefrontMedia = json_decode(file_get_contents(__DIR__ . '/storefront-media.json'), true);
if (is_array($storefrontMedia) && in_array($path, $storefrontMedia, true)) {
    return false;
}

http_response_code(404);
echo 'Not found';
