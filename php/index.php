<?php
declare(strict_types=1);
require_once __DIR__ . '/session.php';
startAppSession();
if (!isAuthenticated()) { header('Location: login.php'); exit; }
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="icon" type="image/png" href="/assets/favicon-black.png"><link rel="stylesheet" href="../css/style.css"><link rel="stylesheet" href="../css/app.css"><script defer src="../js/components.js"></script><script defer src="../js/wishlist.js"></script><title>Mon compte — Connected</title></head><body class="auth-page"><header></header><main class="login-box account-box"><div class="login-header"><h1>Mon compte</h1></div><div class="account-details"><p>Bienvenue, <strong><?= htmlspecialchars((string) $_SESSION['name'], ENT_QUOTES, 'UTF-8') ?></strong></p><p class="account-email"><?= htmlspecialchars((string) $_SESSION['email'], ENT_QUOTES, 'UTF-8') ?></p></div></main><footer></footer></body></html>
