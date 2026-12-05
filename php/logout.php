<?php
require_once __DIR__ . '/../includes/session.php';

$wasAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'] ?? '/',
        $params['domain'] ?? '',
        (bool) ($params['secure'] ?? false),
        (bool) ($params['httponly'] ?? true)
    );
}

session_destroy();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$redirectUrl = $wasAdmin ? '../pages/connection.php?logout=1' : '../Acceuil.php?logout=1';
header('Location: ' . $redirectUrl);
exit();
?>
