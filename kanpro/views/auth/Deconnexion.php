<?php
require_once __DIR__ . '/../../config/session.php';

// vider session
$_SESSION = [];

// supprimer cookie session
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// détruire session
session_destroy();

// IMPORTANT : redirection vers index avec refresh
header("Location: /kanpro/index.php?page=login");
exit();