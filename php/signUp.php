<?php
declare(strict_types=1);
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth-validation.php';
startAppSession();
$error = '';
$name = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedName = $_POST['name'] ?? '';
    $submittedEmail = $_POST['email'] ?? '';
    $name = is_string($submittedName) ? trim($submittedName) : '';
    $email = is_string($submittedEmail) ? trim($submittedEmail) : '';
    $password = $_POST['password'] ?? '';
    $passwordConfirmation = $_POST['password_confirmation'] ?? '';
    if (!csrfIsValid($_POST['csrf_token'] ?? null)) {
        $error = 'Votre session a expiré. Rechargez la page et réessayez.';
    } else {
        $error = registrationError(is_string($submittedName) ? $name : $submittedName, is_string($submittedEmail) ? $email : $submittedEmail, $password, $passwordConfirmation);
    }
    if ($error === '') {
        require __DIR__ . '/connect.php';
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $statement = $conn->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
            $statement->bind_param('sss', $name, $email, $passwordHash);
            $statement->execute();
            session_regenerate_id(true);
            $_SESSION['user_id'] = $conn->insert_id;
            $_SESSION['name'] = $name;
            $_SESSION['email'] = $email;
            header('Location: index.php');
            exit;
        } catch (mysqli_sql_exception $exception) {
            if ($exception->getCode() === 1062) $error = 'Un compte existe déjà avec cette adresse e-mail.';
            else { error_log('Registration failed: ' . $exception->getMessage()); $error = 'Impossible de créer le compte pour le moment.'; }
        }
    }
}
?>
<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="icon" type="image/png" href="/assets/favicon-black.png"><link rel="stylesheet" href="../css/style.css"><link rel="stylesheet" href="../css/app.css"><script defer src="../js/components.js"></script><script defer src="../js/wishlist.js"></script><title>Inscription — Connected</title></head>
<body class="auth-page"><header></header><main class="login-box"><div class="login-header"><h1>Créer un compte</h1><p>Rejoignez Connected</p></div>
<?php if ($error !== ''): ?><p class="form-message form-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<form method="post" action="signUp.php"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><div class="input-box"><label for="name">Nom complet</label><input id="name" type="text" name="name" class="input-field" value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" autocomplete="name" minlength="2" maxlength="80" required></div><div class="input-box"><label for="email">Adresse e-mail</label><input id="email" type="email" name="email" class="input-field" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" autocomplete="email" required></div><div class="input-box"><label for="password">Mot de passe</label><input id="password" type="password" name="password" class="input-field" autocomplete="new-password" minlength="8" required></div><div class="input-box"><label for="password_confirmation">Confirmer le mot de passe</label><input id="password_confirmation" type="password" name="password_confirmation" class="input-field" autocomplete="new-password" minlength="8" required></div><div class="input-submit"><button type="submit" class="submit-btn">S'inscrire</button></div></form>
<div class="sign-up-link"><p>Déjà inscrite ? <a href="login.php">Se connecter</a></p></div></main><footer></footer></body></html>
