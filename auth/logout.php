<?php
/**
 * Logout Handler
 * Destroys active student/admin sessions and revokes remember-me token cleanly.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

$wasAdmin = !empty($_SESSION['admin_id']);

// Revoke remember-me token in database if student is logging out
if (!empty($_SESSION['student_id'])) {
    try {
        $pdo->prepare('UPDATE students SET remember_token_hash = NULL WHERE id = :id')
            ->execute([':id' => (int)$_SESSION['student_id']]);
    } catch (Throwable $e) {
        // Proceed with local session teardown even if DB cleanup fails
    }
}

clearRememberCookie();

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}
session_destroy();

// Start fresh session to carry logout confirmation flash
session_start();
setFlash('info', 'You have been signed out securely.');

redirect($wasAdmin ? 'auth/admin-login.php' : 'auth/student-login.php');
