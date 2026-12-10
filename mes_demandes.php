<?php
require_once __DIR__ . '/includes/session_config.php';
require_once 'connex.php';

// Redirection directe vers l'onglet 'demandes' de la page profil
header("Location: profile.php?tab=demandes");
exit();
