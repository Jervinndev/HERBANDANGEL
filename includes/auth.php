<?php
declare(strict_types=1);

if (isset($_SESSION['user'])) {
    if (time() - (int)($_SESSION['last_activity'] ?? time()) > (int)$config['session_timeout']) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('warning', 'Your session expired due to inactivity. Please sign in again.');
        redirect('login.php');
    }
    $accountStatus = $pdo->prepare(
        'SELECT u.is_active, (u.branch_id IS NULL OR b.is_active = 1) AS branch_active
         FROM users u LEFT JOIN branches b ON b.id = u.branch_id WHERE u.id = ?'
    );
    $accountStatus->execute([$_SESSION['user']['id']]);
    $status = $accountStatus->fetch();
    if (!$status || (int)$status['is_active'] !== 1 || (int)$status['branch_active'] !== 1) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('warning', 'This account or branch is inactive. Contact a manager for help.');
        redirect('login.php');
    }
    $_SESSION['last_activity'] = time();
}
