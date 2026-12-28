<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/csrf.php';
require_once __DIR__ . '/../../controllers/AuthController.php';

$feedback = null;
$oldUsername = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oldUsername = trim($_POST['username'] ?? '');
    $auth = new AuthController($pdo);
    $feedback = $auth->register($_POST);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>WashNGo - Student Sign Up</title>
  <link rel="stylesheet" href="/washngo-booking-system/assets/css/register.css">
</head>
<body>
  <div id="n23014" class="register-frame9d">
    <div id="n1213" class="register-frame-student-sign00">
      <div id="n1215" class="register-text-wash-n5u1">
        <p class="register-text-wash-n5u2">WashNGo</p>
      </div>

      <?php if ($feedback !== null): ?>
        <div class="auth-feedback">
          <?= htmlspecialchars($feedback['message'], ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="/washngo-booking-system/public/index.php?page=register">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

        <div id="n1216" class="register-frame-gv">
          <div id="n1220" class="register-text-username-qq1">
            <label for="reg-username" class="register-text-username-qq2">username</label>
          </div>
          <div id="n1217" class="register-frame-rw">
            <input
              id="reg-username"
              class="auth-input"
              type="text"
              name="username"
              value="<?= htmlspecialchars($oldUsername, ENT_QUOTES, 'UTF-8') ?>"
              required
              autocomplete="username"
            >
          </div>

          <div id="n1221" class="register-text-password-fp1">
            <label for="reg-password" class="register-text-password-fp2">password</label>
          </div>
          <div id="n1218" class="register-frame-mp">
            <input
              id="reg-password"
              class="auth-input"
              type="password"
              name="password"
              required
              autocomplete="new-password"
            >
          </div>

          <div id="n1222" class="register-frame-cs">
            <button type="submit" class="auth-submit-btn">SIGNUP</button>
          </div>
        </div>
      </form>

      <img
        src="/washngo-booking-system/assets/img/bubble.png"
        alt="bubble removebg preview 1"
        width="150"
        height="115"
        id="n1224"
        class="register-image-bubble-removebg-yu"
      >
      <div id="n1225" class="register-text-signup-nt1">
        <p class="register-text-signup-nt2">Signup</p>
      </div>
      <a href="/washngo/public/index.php?page=manager-login" id="n1229">
        <div class="register-text-manager-sign-zh1">
          <p class="register-text-manager-sign-zh2">Manager sign in</p>
        </div>
      </a>
      <a href="/washngo/public/index.php?page=login" id="n114119">
        <div class="register-text-login3q1">
          <p class="register-text-login3q2">Login</p>
        </div>
      </a>
      <img
        src="/washngo-booking-system/assets/img/machineIconOutline.png"
        alt="laundry removebg preview 1"
        width="297"
        height="297"
        id="n20745"
        class="register-image-laundry-removebg-sj"
      >
    </div>
  </div>
</body>
</html>