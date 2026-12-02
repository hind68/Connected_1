<?php
declare(strict_types=1);
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth-validation.php';
startAppSession();
if (isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }
$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedEmail = $_POST['email'] ?? '';
    $email = is_string($submittedEmail) ? trim($submittedEmail) : '';
    $password = $_POST['password'] ?? '';
    if (!csrfIsValid($_POST['csrf_token'] ?? null)) {
        $error = 'Votre session a expiré. Rechargez la page et réessayez.';
    } else {
        $error = loginValidationError($email, $password);
    }
    if ($error === '') {
        require __DIR__ . '/connect.php';
        $statement = $conn->prepare('SELECT id, name, email, password_hash FROM users WHERE email = ? LIMIT 1');
        $statement->bind_param('s', $email);
        $statement->execute();
        $user = $statement->get_result()->fetch_assoc();
        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            header('Location: index.php');
            exit;
        }
        $error = 'Adresse e-mail ou mot de passe incorrect.';
    }
}
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="icon" type="image/png" href="/assets/favicon-black.png"><link rel="stylesheet" href="../css/style.css"><link rel="stylesheet" href="../css/app.css"><script defer src="../js/components.js"></script><script defer src="../js/wishlist.js"></script><title>Connexion — Connected</title></head>
<body class="auth-page"><header></header><main class="login-box"><div class="login-header"><h1>Connexion</h1><p>Bienvenue chez Connected</p></div>
<?php if ($error !== ''): ?><p class="form-message form-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<form method="post" action="login.php"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><div class="input-box"><label for="email">Adresse e-mail</label><input id="email" type="email" name="email" class="input-field" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" autocomplete="email" required></div><div class="input-box"><label for="password">Mot de passe</label><input id="password" type="password" name="password" class="input-field" autocomplete="current-password" required></div><div class="input-submit"><button type="submit" class="submit-btn">Se connecter</button></div></form>
<div class="sign-up-link"><p>Pas encore de compte ? <a href="signUp.php">Créer un compte</a></p></div></main><footer></footer></body></html>
