<?php
/**
 * includes/session.php
 * Démarre la session avec des cookies sécurisés et charge les helpers.
 * À inclure en première ligne de chaque page (à la place de session_start()).
 */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/security.php';
