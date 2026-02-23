<?php
// ─── Complete Session Destruction ────────────────────────────────────────────
// SECURITY FIX #27: The original session_destroy() call alone does not clear
//                   the $_SESSION superglobal or invalidate the session cookie
//                   in the browser.  The secure pattern is:
//                   1. Unset all session variables
//                   2. Destroy the server-side session
//                   3. Expire the client-side cookie immediately
// ─────────────────────────────────────────────────────────────────────────────
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Strict');

session_start();

// 1. Wipe all session variables
$_SESSION = [];

// 2. Delete the session cookie from the browser
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,          // Expire in the past
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// 3. Destroy the server-side session data
session_destroy();

header("Location: login.php");
exit();
?>
