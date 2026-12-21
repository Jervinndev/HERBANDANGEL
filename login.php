<?php

declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
  redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  verify_csrf();
  $email = trim((string)($_POST['email'] ?? ''));
  $password = (string)($_POST['password'] ?? '');
  if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    $error = 'Enter a valid email address and password.';
  } else {
    $stmt = $pdo->prepare(
      'SELECT u.id, u.branch_id, u.name, u.email, u.password_hash, u.is_active, r.role_key, r.name AS role_name,
                    b.name AS branch_name
             FROM users u JOIN roles r ON r.id = u.role_id
             LEFT JOIN branches b ON b.id = u.branch_id WHERE u.email = ? AND (u.branch_id IS NULL OR b.is_active = 1) LIMIT 1'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && (int)$user['is_active'] === 1 && password_verify($password, $user['password_hash'])) {
      unset($user['password_hash']);
      session_regenerate_id(true);
      $_SESSION['user'] = $user;
      $_SESSION['last_activity'] = time();
      $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);
      log_activity($pdo, 'login', 'user', (string)$user['id']);
      redirect('index.php');
    }
    $error = 'The email or password is incorrect, or this account is inactive.';
  }
}
$message = take_flash();
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sign in | Herb &amp; Angel Motorshop</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(BASE_URL) ?>/assets/css/base.css?v=<?= (int)filemtime(BASE_PATH . '/assets/css/base.css') ?>" rel="stylesheet">
  <link href="<?= e(BASE_URL) ?>/assets/css/pages/login.css?v=<?= (int)filemtime(BASE_PATH . '/assets/css/pages/login.css') ?>" rel="stylesheet">
</head>

<body class="login-page">
  <main class="login-card">
    <div class="logos-herb" style="align-items: center; justify-content: center; display: flex;">
      <img class="images" style="width: 48px; height: 48px; align-items: center; justify-content: center; display: flex; margin-bottom: 15px;" src="<?= e(BASE_URL) ?>/assets/img/logo.png" alt="Herb &amp; Angel Motorshop logo">
    </div>
    <p class="eyebrow text-center">DALIG · BINANGONAN, RIZAL</p>
    <h1 class="text-center">Herb &amp; Angel<br><span>Motorshop</span></h1>
    <p class="text-center text-muted mb-4">Inventory &amp; Service Management</p>
    <?php if ($message): ?><div class="alert alert-<?= e($message['type']) ?>"><?= e($message['message']) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="on">
      <?= csrf_field() ?>
      <label class="form-label" for="email">Email address</label>
      <input class="form-control mb-3" id="email" name="email" type="email" required autocomplete="username" autofocus>
      <label class="form-label" for="password">Password</label>
      <div class="input-group mb-3">
        <input class="form-control" id="password" name="password" type="password" required autocomplete="current-password" aria-describedby="togglePassword">
        <button class="btn btn-outline-secondary" type="button" id="togglePassword" aria-label="Show password" title="Show password">
          <i class="bi bi-eye" aria-hidden="true"></i>
        </button>
      </div>
      <button class="btn btn-primary w-100 py-2" type="submit">Sign in</button>
    </form>
    <div class="text-center mt-3"><a href="<?= e(BASE_URL) ?>/forgot-password.php" class="small text-success">Forgot your password?</a></div>
  </main>
</body>

<script>
  const passwordInput = document.getElementById('password');
  const togglePassword = document.getElementById('togglePassword');
  if (passwordInput && togglePassword) {
    togglePassword.addEventListener('click', () => {
      const isPassword = passwordInput.type === 'password';
      passwordInput.type = isPassword ? 'text' : 'password';
      togglePassword.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
      togglePassword.setAttribute('title', isPassword ? 'Hide password' : 'Show password');
      togglePassword.querySelector('i')?.setAttribute('class', isPassword ? 'bi bi-eye-slash' : 'bi bi-eye');
    });
  }
</script>

</html>