<?php
require_once __DIR__ . '/../includes/session_config.php';
require_once '../connex.php';

// Si déjà connecté, rediriger
if (isset($_SESSION['connected']) && $_SESSION['connected'] === true) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: index_admin.php");
        exit();
    } else {
        // Un client tente d'accéder au login admin
        header("Location: ../UI/index.php");
        exit();
    }
}

$message = "";
$message_type = "";

if (isset($_POST['submit'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $message = "Veuillez remplir tous les champs.";
        $message_type = "error";
    } else {
        $stmt = $conn->prepare("
            SELECT l.email, l.role, l.mdp AS hashed_password, l.id_user, u.nom, u.prenom
            FROM login l
            JOIN utilisateurs u ON l.id_user = u.id_user
            WHERE l.email = ?
        ");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $resultat = $stmt->get_result();
        $user = $resultat->fetch_assoc();
        
        if ($user && password_verify($password, $user['hashed_password'])) {
            if ($user['role'] !== 'admin') {
                $message = "Accès refusé. Cette page est réservée aux administrateurs.";
                $message_type = "error";
            } else {
                session_regenerate_id(true);
                
                $_SESSION['connected'] = true;
                $_SESSION['user_id'] = $user['id_user'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role']; 
                $_SESSION['nom'] = $user['nom'];
                $_SESSION['prenom'] = $user['prenom'];
                
                header("Location: index_admin.php");
                exit();
            }
        } else {
            $message = "Email ou mot de passe incorrect.";
            $message_type = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SuperCAR - Administration</title>
    <link href="../assets/css/material-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/ADMIN CSS/login_admin.css">
</head>
<body>

    <div class="login-container">
        <div class="login-header">
            <img src="../images/logo.webp" alt="Logo SuperCar">
            <h2>Super<span>Car</span></h2>
            <p>Espace Administration</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?= $message_type ?>">
                <i class="material-icons" style="font-size: 18px;">error_outline</i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form action="login_admin.php" method="POST">
            <div class="form-group">
                <label for="email">Adresse Email</label>
                <input type="email" id="email" name="email" placeholder="admin@supercar.com" required 
                       value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
            </div>
            
            <div class="form-group">
                <label for="password">Mot de Passe</label>
                <input type="password" id="password" name="password" placeholder="••••••••" required>
            </div>
            
            <button type="submit" name="submit" class="btn-login">Connexion Sécurisée</button>
        </form>

        <a href="index.php" class="back-link">Retourner au site public</a>
    </div>

</body>
</html>
