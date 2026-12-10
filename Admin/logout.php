<?php
require_once __DIR__ . '/../includes/session_config.php';

// 1. Vider le tableau de session en mémoire
$_SESSION = array();

// 2. Détruire physiquement le fichier de session sur le serveur
session_destroy();

// 3. Supprimer le cookie de session dans le navigateur du client
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 4. Supprimer tes cookies de mémorisation "Se souvenir de moi"

if (isset($_COOKIE['user_email'])) {
    setcookie('user_email', '', time() - 3600, "/");
}
if (isset($_COOKIE['user_id'])) {
    setcookie('user_id', '', time() - 3600, "/");
}

// 5. Redirection propre vers la page de connexion
header("Location: login_admin.php");
exit();
?>