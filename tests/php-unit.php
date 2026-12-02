<?php
declare(strict_types=1);
ob_start();
require __DIR__ . '/../php/auth-validation.php';
require __DIR__ . '/../php/csrf.php';
require __DIR__ . '/../php/session.php';
require __DIR__ . '/../php/catalog.php';

$sessionDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'connected-test-sessions';
if (!is_dir($sessionDirectory)) mkdir($sessionDirectory, 0700, true);
putenv('SESSION_SAVE_PATH=' . $sessionDirectory);
startAppSession();

$failures = 0;
function check(bool $condition, string $label): void {
    global $failures;
    echo ($condition ? '[OK] ' : '[ECHEC] ') . $label . PHP_EOL;
    if (!$condition) $failures++;
}

check(catalogProductPrice('Samsung Galaxy Watch 7 EU Green', '/Image/Promo/watch%208.png') === null, 'ancienne référence sans offre refusée');
check(catalogProductPrice('Samsung Galaxy Watch 7 EU Green', '/Image/Promo/watch%208.png?offer=promotion') === 1799.0, 'prix promotionnel distinct');
check(registrationError('Hind Test', 'hind@example.test', 'motdepasse', 'motdepasse') === '', 'inscription valide');
check(registrationError('H', 'hind@example.test', 'motdepasse', 'motdepasse') !== '', 'nom invalide refusé');
check(registrationError('Hind Test', 'invalide', 'motdepasse', 'motdepasse') !== '', 'email invalide refusé');
check(registrationError('Hind Test', 'hind@example.test', 'court', 'court') !== '', 'mot de passe court refusé');
check(registrationError('Hind Test', 'hind@example.test', 'motdepasse', 'different') !== '', 'confirmation différente refusée');
check(registrationError(['Hind Test'], 'hind@example.test', 'motdepasse', 'motdepasse') !== '', 'nom de type tableau refusé');
check(registrationError('Hind Test', 'hind@example.test', str_repeat('a', 73), str_repeat('a', 73)) !== '', 'mot de passe trop long refusé');
check(loginValidationError('hind@example.test', 'motdepasse') === '', 'connexion valide');
check(loginValidationError('invalide', 'motdepasse') !== '', 'connexion invalide refusée');
check(loginValidationError('hind@example.test', ['motdepasse']) !== '', 'mot de passe de type tableau refusé');

$_SESSION = [];
$token = csrfToken();
check(strlen($token) === 64, 'jeton CSRF généré');
check(csrfIsValid($token), 'jeton CSRF accepté');
check(!csrfIsValid('incorrect'), 'mauvais jeton CSRF refusé');
check(!csrfIsValid([$token]), 'jeton CSRF de type tableau refusé');
check(!isAuthenticated(), 'page protégée refuse une session anonyme');
$_SESSION['user_id'] = 42;
check(isAuthenticated(), 'session authentifiée reconnue');
clearAppSession();
check(session_status() !== PHP_SESSION_ACTIVE && $_SESSION === [], 'déconnexion détruit la session');
ob_end_flush();
exit($failures === 0 ? 0 : 1);
