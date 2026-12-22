<?php

declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$error = '';
$success = false;
$stmt = $pdo->prepare('SELECT id, user_id FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1');
$stmt->execute([hash('sha256', $token)]);
$reset = $token !== '' ? $stmt->fetch() : false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    if (!$reset) {
        $error = 'This reset link is invalid or expired.';
    } elseif (strlen($password) < 10 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $error = 'Use at least 10 characters, including a letter and a number.';
    } elseif ($password !== $confirm) {
        $error = 'The passwords do not match.';
    } else {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $reset['user_id']]);
        $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')->execute([$reset['user_id']]);
        $pdo->commit();
        $success = true;
    }
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Choose a password | HAM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="<?= e(BASE_URL) ?>/assets/js/theme-init.js?v=<?= (int)filemtime(BASE_PATH . '/assets/js/theme-init.js') ?>"></script>
    <link href="<?= e(BASE_URL) ?>/assets/css/base.css?v=<?= (int)filemtime(BASE_PATH . '/assets/css/base.css') ?>" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/css/pages/auth.css?v=<?= (int)filemtime(BASE_PATH . '/assets/css/pages/auth.css') ?>" rel="stylesheet">
</head>

<body class="login-page">
    <main class="login-card">
        <h1 class="text-center">Choose a new password</h1>
        <?php if ($success): ?><div class="alert alert-success">Password updated. <a href="<?= e(BASE_URL) ?>/login.php">Sign in</a>.</div>
        <?php elseif (!$reset): ?><div class="alert alert-danger">This reset link is invalid or expired. Request a new one.</div>
            <?php else: ?><?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
            <label class="form-label" for="password">New password</label><input class="form-control mb-3" id="password" name="password" type="password" minlength="10" required>
            <label class="form-label" for="confirm_password">Confirm password</label><input class="form-control mb-3" id="confirm_password" name="confirm_password" type="password" required><button class="btn btn-primary w-100">Update password</button>
        </form><?php endif; ?>
    <div class="text-center mt-3"><a href="<?= e(BASE_URL) ?>/login.php">Back to sign in</a></div>
    </main>
</body>

</html>