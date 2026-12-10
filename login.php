<?php
require_once __DIR__ . '/includes/session_config.php';
require_once 'connex.php';

// DÉFINIR LES VARIABLES POUR LE HEADER
$est_connecte = isset($_SESSION['connected']) && $_SESSION['connected'] === true;
$prenom_affiche = $est_connecte ? ($_SESSION['prenom'] ?? 'Visiteur') : 'Visiteur';

$message = "";
$message_type = "";

$redirect_url = 'reservation.php';
if (!empty($_GET['redirect'])) {
    $redirect_page = basename($_GET['redirect']);
    $allowed_redirects = ['reservation.php', 'index.php', 'Voitures.php', 'Contact.php', 'profile.php'];

    if (in_array($redirect_page, $allowed_redirects, true)) {
        $query_params = [];
        if (!empty($_GET['modele'])) {
            $query_params['modele'] = $_GET['modele'];
        }
        if (!empty($_GET['id']) && is_numeric($_GET['id'])) {
            $query_params['id'] = (int) $_GET['id'];
        }

        $redirect_url = $redirect_page;
        if (!empty($query_params)) {
            $redirect_url .= '?' . http_build_query($query_params);
        }
    }
}

// Si déjà connecté, rediriger selon le rôle
if ($est_connecte) {
    header("Location: " . $redirect_url);
    exit();
}

if (isset($_POST['submit'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    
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
            session_regenerate_id(true);
            
            $_SESSION['connected'] = true;
            $_SESSION['user_id'] = $user['id_user'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role']; 
            $_SESSION['nom'] = $user['nom'];
            $_SESSION['prenom'] = $user['prenom'];
            
            if ($remember) {
                setcookie('user_email', $email, time() + (86400 * 30), "/");
            }
            
            header("Location: " . $redirect_url);
            exit();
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
    <title>SuperCar - Connexion</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/material-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/UI_CSS/login.css">
</head>
<body>
    <!-- Background Video -->
    <video autoplay muted loop playsinline id="bg-video">
        <source src="images/login_video.mp4" type="video/mp4">
    </video>
<!-- Header -->
<div class="header" id="mainHeader">
    <a href="index.php" class="logo" style="text-decoration:none; color:inherit; cursor:pointer;">
        <img src="images/logo.webp" alt="Logo SuperCar" class="logo-image">
        <div class="logo-text">SUPERCAR</div>
    </a>
    
    <!-- Bouton Hamburger Mobile -->
    <button class="hamburger" id="hamburgerBtn" aria-label="Menu">
        <span></span>
        <span></span>
        <span></span>
    </button>

    <div class="nav" id="navMenu">
        <div class="nav-item"><a href="index.php">Accueil</a></div>
        <div class="nav-item"><a href="Voitures.php">Voitures</a></div>
        <div class="nav-item"><a href="service.php">Services</a></div>
        <div class="nav-item"><a href="reservation.php">Demande d'essai</a></div>
        <div class="nav-item"><a href="Contact.php">Contact</a></div>
        <div class="nav-item user-info">
            <span class="material-icons" style="color: #ff6600; font-size: 20px;">account_circle</span>
            <?php if ($est_connecte): ?>
                <span class="welcome-text"><?= htmlspecialchars($prenom_affiche) ?></span>
                <a href="logout.php" style="color: white; font-size: 12px; margin-left: 5px; text-decoration: none; background: #444; padding: 5px 10px; border-radius: 4px;">Déconnexion</a>
            <?php else: ?>
                <span class="welcome-text">Visiteur</span>
                <a href="login.php" style="color: white; font-size: 12px; text-decoration: none;">CONNEXION</a>
            <?php endif; ?>
        </div>
    </div>
</div>

    <!-- CONTENU PRINCIPAL -->
    <div class="login-main">
        <div class="login-horizontal">
            <!-- Colonne gauche -->
            <div class="login-info">
                <h2>Bienvenue</h2>
                <p>Connectez-vous à votre espace pour accéder à vos services personnalisés.</p>
                <div class="features-list">
                    <div class="feature-item">
                        <i class="material-icons">directions_car</i>
                        <span>Gestion de vos essais</span>
                    </div>
                    <div class="feature-item">
                        <i class="material-icons">favorite</i>
                        <span>Véhicules favoris</span>
                    </div>
                    <div class="feature-item">
                        <i class="material-icons">notifications</i>
                        <span>Alertes personnalisées</span>
                    </div>
                    <div class="feature-item">
                        <i class="material-icons">history</i>
                        <span>Historique complet</span>
                    </div>
                </div>
            </div>

            <!-- Colonne droite -->
            <div class="login-form">
                <h3>Connexion</h3>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?= $message_type ?>">
                        <i class="material-icons" style="font-size: 18px;">
                            <?= $message_type == 'error' ? 'error' : 'check_circle' ?>
                        </i>
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <form id="loginForm" action="login.php<?= !empty($_SERVER['QUERY_STRING']) ? '?' . htmlspecialchars($_SERVER['QUERY_STRING']) : '' ?>" method="POST">
                    <div class="form-group">
                        <label for="email">Adresse email</label>
                        <input type="email" id="email" name="email" placeholder="nom@gmail.com" 
                               value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" 
                               required>
                    </div>
                    <div class="form-group">
                        <label for="password">Mot de passe</label>
                        <input type="password" id="password" name="password" placeholder="Votre mot de passe" required>
                    </div>
                    <div class="form-options">
                        <div class="remember">
                            <input type="checkbox" id="remember" name="remember">
                            <label for="remember">Se souvenir de moi</label>
                        </div>
                        <a href="#" class="forgot-link" id="forgotLink">Mot de passe oublié ?</a>
                    </div>
                    <button type="submit" name="submit" class="btn-login">Se connecter</button>
                    
                    <div class="register-link">
                        Pas encore de compte ? <a href="inscription.php" id="registerLink">S'inscrire</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php require_once __DIR__ . '/includes/footer_global.php'; afficher_footer_global(); ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.body.style.opacity = '0';
            setTimeout(() => {
                document.body.style.transition = 'opacity 0.5s ease';
                document.body.style.opacity = '1';
            }, 100);
        });

        document.getElementById('forgotLink').addEventListener('click', function(e) {
            e.preventDefault();
            const email = prompt('Entrez votre adresse email :');
            if (email) {
                alert('Un email de réinitialisation vous a été envoyé.');
            }
        });

        document.querySelectorAll('input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.02)';
            });
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });
    </script>
</body>
</html>
