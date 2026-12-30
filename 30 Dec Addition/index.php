<?php
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly'=>true, 'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite'=>'Lax']);
session_start();
require __DIR__.'/config.php';
function e($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$error = '';
$mode = ($_GET['mode'] ?? '') === 'register' ? 'register' : 'login';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(403); exit('Invalid request. Reload the page.');
    }
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        $error = 'Enter a valid email address.';
    } elseif ($mode === 'register') {
        $name = trim($_POST['username'] ?? '');
        if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $name)) {
            $error = 'Username must be 3–30 letters, numbers or underscores.';
        } elseif (strlen($password) < 12 || strlen($password) > 72) {
            $error = 'Password must be 12–72 bytes.';
        } else {
            try {
                $q = $pdo->prepare('INSERT INTO users (username,email,password_hash) VALUES (?,?,?)');
                $q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
                header('Location: index.php?registered=1'); exit;
            } catch (PDOException $ex) {
                if ($ex->getCode() === '23000') $error = 'Username or email already exists.';
                else { error_log($ex->getMessage()); $error = 'Registration failed.'; }
            }
        }
    } else {
        $q = $pdo->prepare('SELECT id,username,password_hash FROM users WHERE email = ?');
        $q->execute([$email]); $user = $q->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id']; $_SESSION['username'] = $user['username'];
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            header('Location: home.php'); exit;
        }
        $error = 'Invalid email or password.';
    }
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>QED Account</title><link rel="stylesheet" href="style.css"><link rel="stylesheet" href="auth.css"></head>
<body><header><span class="site-title">QED</span><div class="site-description">Account portal</div></header>
<div class="container auth-wrap"><main>
<?php if (isset($_SESSION['user_id'])): ?>
<h1>Account</h1><p>Signed in as <?= e($_SESSION['username']) ?>.</p>
<form action="logout.php" method="post"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><button class="button-primary">Log out</button></form>
<?php else: ?>
<h1><?= $mode === 'register' ? 'Register' : 'Login' ?></h1>
<nav aria-label="Account"><ul><li><a class="<?= $mode==='login'?'active':'' ?>" href="index.php">Login</a></li><li><a class="<?= $mode==='register'?'active':'' ?>" href="index.php?mode=register">Register</a></li></ul></nav>
<?php if (isset($_GET['registered'])): ?><p role="status">Account created. Please log in.</p><?php endif; ?>
<?php if ($error): ?><p class="auth-error" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" action="index.php?mode=<?= e($mode) ?>">
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
<?php if ($mode === 'register'): ?><label for="username">Username</label><input id="username" name="username" type="text" required minlength="3" maxlength="30" autocomplete="username"><?php endif; ?>
<label for="email">Email</label><input id="email" name="email" type="email" required maxlength="254" autocomplete="email">
<label for="password">Password</label><input id="password" name="password" type="password" required autocomplete="<?= $mode==='register'?'new-password':'current-password' ?>" <?= $mode==='register'?'minlength="12"':'' ?>>
<button class="button-primary" type="submit"><?= $mode==='register'?'Create account':'Login' ?></button>
</form>
<?php endif; ?>
</main></div><footer>QED Account Portal</footer></body></html>
