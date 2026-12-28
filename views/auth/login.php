<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/csrf.php';
require_once __DIR__ . '/../../controllers/AuthController.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth = new AuthController($pdo);
    $res  = $auth->login($_POST);
    if ($res['ok']) {
        header('Location: ' . $res['redirect']);
        exit;
    }
    $error = $res['message'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>WashNGo - Login</title>
  <link rel="stylesheet" href="/washngo-booking-system/assets/css/auth.css">
</head>
<body>
  <nav class="topbar">
    <strong>WashNGo</strong>
    <div>
      <a href="/washngo/views/auth/login.php">Login</a>
      <a href="/washngo/views/auth/register.php">Register</a>
    </div>
  </nav>

  <main class="card">
    <h2>Sign In</h2>
    <?php if ($error !== ''): ?>
      <div class="alert alert-err"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
      <label for="username">Username</label>
      <input id="username" name="username" type="text" required>

      <label for="password">Password</label>
      <input id="password" name="password" type="password" required>

      <button type="submit">Login</button>
    </form>
    <p class="switch">New student? <a href="/washngo/views/auth/register.php">Create account</a></p>
  </main>
</body>
</html>