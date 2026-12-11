<?php
require_once __DIR__ . '/../config/security.php';
  //Start session
  session_start();

  //Remove all session variables
  session_unset();

  // Remove session cookie
if (ini_get("session.use_cookies")) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 3600,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

  //Destroy session
  session_destroy();

  //Redirect user to login page
  header("Location: login.php");

  exit();

?>