<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/csrf.php';
require_once __DIR__ . '/../../controllers/AuthController.php';

$feedback = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth     = new AuthController($pdo);
    $feedback = $auth->register($_POST);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>WashNGo - Student Register</title>
  <link rel="stylesheet" href="/washngo/assets/css/auth.css">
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
    <h2>Student Sign Up</h2>
    <?php if ($feedback !== null): ?>
      <div class="alert <?= $feedback['ok'] ? 'alert-ok' : 'alert-err' ?>">
        <?= htmlspecialchars($feedback['message']) ?>
      </div>
    <?php endif; ?>

    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
      <label for="username">Username</label>
      <input id="username" name="username" type="text" required>

      <label for="code">Matric Number</label>
      <input id="code" name="code" type="text" placeholder="e.g. D032510036" required>

      <label for="password">Password</label>
      <input id="password" name="password" type="password" required>

      <button type="submit">Register</button>
    </form>
    <p class="switch">Already have an account? <a href="/washngo/views/auth/login.php">Login</a></p>
  </main>
</body>
</html>