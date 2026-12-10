<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "supercar";  

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Erreur de connexion MySQLi : " . mysqli_connect_error());
}
mysqli_set_charset($conn, "utf8mb4");

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    $bdd = $pdo;
} catch (PDOException $e) {
    die("Erreur de connexion PDO : " . $e->getMessage());
}

require_once __DIR__ . '/includes/session_config.php';

$audit_prenom = trim($_SESSION['prenom'] ?? '');
$audit_nom    = trim($_SESSION['nom'] ?? '');
$audit_id     = $_SESSION['user_id'] ?? null;

if (!empty($_SESSION['connected'])) {
    $audit_nom_complet = trim($audit_prenom . ' ' . $audit_nom);
    if ($audit_nom_complet === '') {
        $audit_nom_complet = 'Utilisateur';
    }
    $audit_acteur = $audit_nom_complet;
    $audit_id_sql = (is_numeric($audit_id) && (int) $audit_id > 0) ? (string) (int) $audit_id : 'NULL';
} else {
    $audit_acteur = 'Système';
    $audit_id_sql = 'NULL';
}

mysqli_query(
    $conn,
    "SET @audit_acteur = '" . mysqli_real_escape_string($conn, $audit_acteur) . "'"
    . ", @audit_acteur_id = " . $audit_id_sql
);

if (isset($pdo)) {
    $pdo->exec("SET @audit_acteur = " . $pdo->quote($audit_acteur) . ", @audit_acteur_id = " . $audit_id_sql);
}
