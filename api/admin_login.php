<?php
require_once __DIR__ . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) { session_name(SESSION_NAME); session_start(); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = isset($_POST['user']) ? trim($_POST['user']) : '';
    $pass = isset($_POST['pass']) ? $_POST['pass'] : '';
    if (admin_check_credentials($user, $pass)) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user'] = ADMIN_USER;
        header('Location: admin.php');
        exit;
    } else {
        $error = 'Invalid credentials';
    }
}
?>
<!doctype html>
<html>
  <head><meta charset="utf-8"><title>Admin Login</title></head>
  <body style="font-family:Arial,sans-serif;padding:18px;">
    <h1>Admin Login</h1>
    <?php if ($error): ?><p style="color:red"><?php safe_echo($error); ?></p><?php endif; ?>
    <form method="post">
      <label>Username<br><input name="user" value="<?php safe_echo(ADMIN_USER); ?>" required></label><br><br>
      <label>Password<br><input type="password" name="pass" required></label><br><br>
      <button type="submit">Log in</button>
    </form>
    <p>Tip: to set a secure password store a hash in `ADMIN_PASS_HASH`. Generate with: <code>php -r "echo password_hash('yourpass', PASSWORD_DEFAULT);"</code></p>
  </body>
</html>
