<?php

declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string)($_POST['email'] ?? ''));
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $stmt = $pdo->prepare('SELECT id, name FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))')
                ->execute([$user['id'], hash('sha256', $token)]);
            $link = BASE_URL . '/reset-password.php?token=' . urlencode($token);
            $sent = function_exists('mail') && mail(
                $email,
                'HAM password reset',
                "Hello {$user['name']},\n\nReset your password using this link (valid for one hour):\n{$link}"
            );
            if (!$sent) {
                error_log('HAM password reset email could not be sent for user ID ' . $user['id'] . '. Check the PHP mail transport.');
            }
        }
        $message = 'If that email belongs to an active account, a reset link has been sent.';
    } else {
        $message = 'Enter a valid email address.';
    }
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Password reset | HAM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="<?= e(BASE_URL) ?>/assets/js/theme-init.js?v=<?= (int)filemtime(BASE_PATH . '/assets/js/theme-init.js') ?>"></script>
    <link href="<?= e(BASE_URL) ?>/assets/css/base.css?v=<?= (int)filemtime(BASE_PATH . '/assets/css/base.css') ?>" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/css/pages/auth.css?v=<?= (int)filemtime(BASE_PATH . '/assets/css/pages/auth.css') ?>" rel="stylesheet">
</head>

<body class="login-page">
    <main class="login-card">
        <div class="brand-mark brand-mark-large">🏍</div>
        <h1 class="text-center">Reset password</h1>
        <p class="text-muted text-center">Enter your account email and we’ll send a reset link.</p>
        <?php if ($message): ?><div class="alert alert-info"><?= e($message) ?></div><?php endif; ?>
        <form method="post"><?= csrf_field() ?><label class="form-label" for="email">Email address</label><input class="form-control mb-3" id="email" name="email" type="email" required><button class="btn btn-primary w-100">Send reset link</button></form>
        <div class="text-center mt-3"><a href="<?= e(BASE_URL) ?>/login.php">Back to sign in</a></div>
    </main>
</body>

</html>