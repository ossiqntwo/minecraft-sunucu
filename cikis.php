<?php
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    try {
        $db->prepare("UPDATE users SET is_online = 0 WHERE id = ?")->execute([$_SESSION['user_id']]);
    } catch (Exception $e) {}
}

$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
}

session_destroy();
header("Location: index.php");
exit;
