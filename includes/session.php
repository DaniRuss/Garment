<?php

const APP_SESSION_LIFETIME = 28800; // 8 hours

function start_app_session()
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    ini_set('session.gc_maxlifetime', (string) APP_SESSION_LIFETIME);

    $params = session_get_cookie_params();
    session_set_cookie_params([
        'lifetime' => APP_SESSION_LIFETIME,
        'path' => $params['path'] ?: '/',
        'domain' => $params['domain'],
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();

    if (session_id() !== '') {
        setcookie(session_name(), session_id(), [
            'expires' => time() + APP_SESSION_LIFETIME,
            'path' => $params['path'] ?: '/',
            'domain' => $params['domain'],
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

?>
