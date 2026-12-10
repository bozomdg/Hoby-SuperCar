<?php
if (session_status() === PHP_SESSION_NONE) {
    // Vérifier si le script exécuté se trouve dans le dossier Admin
    // Utilisation de SCRIPT_NAME qui est plus fiable que REQUEST_URI lors d'un déploiement
    if (strpos($_SERVER['SCRIPT_NAME'], '/Admin/') !== false) {
        session_name('SUPERCAR_ADMIN_SESSION');
    } else {
        session_name('SUPERCAR_CLIENT_SESSION');
    }
    
    // Sécurité supplémentaire pour le déploiement
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    
    session_start();
}
