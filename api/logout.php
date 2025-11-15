<?php
session_start();
// clear session data
$_SESSION = [];
// destroy session cookie server-side
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

header('Content-Type: application/json');
echo json_encode(['success' => true]);
?>
