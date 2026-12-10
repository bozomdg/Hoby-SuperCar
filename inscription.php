<?php
require_once __DIR__ . '/includes/session_config.php';
require_once 'connex.php';

$message = "";
$message_type = "";
$form_data = [];

if (isset($_POST['submit'])) {
    $form_data = [
        'prenom' => trim($_POST['prenom'] ?? ''),
        'nom' => trim($_POST['nom'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'telephone' => trim($_POST['telephone'] ?? ''),
        'date_naissance' => trim($_POST['date_naissance'] ?? '')
    ];

    $prenom = mysqli_real_escape_string($conn, $form_data['prenom']);
    $nom = mysqli_real_escape_string($conn, $form_data['nom']);
    $email = mysqli_real_escape_string($conn, $form_data['email']);
    $telephone = mysqli_real_escape_string($conn, $form_data['telephone']);
    $date_naissance = mysqli_real_escape_string($conn, $form_data['date_naissance']);
    
    $mdp = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    // Récupérer le rôle (défaut: client)
    $role = isset($_POST['role']) ? mysqli_real_escape_string($conn, $_POST['role']) : 'client';
    
    // Vérifier si l'email existe déjà dans la base
    $check_email = mysqli_query($conn, "SELECT id_user FROM utilisateurs WHERE email = '$email'");
    if (mysqli_num_rows($check_email) > 0) {
        $message = "Cette adresse email est déjà associée à un compte. Veuillez vous connecter ou utiliser une autre adresse.";
        $message_type = "error";
    } else {
        // 1. Insérer dans utilisateurs
        $sql_user = "INSERT INTO utilisateurs (nom, prenom, email) VALUES ('$nom', '$prenom', '$email')";
        
        if (mysqli_query($conn, $sql_user)) {
            $new_id_user = mysqli_insert_id($conn);
            
            // 2. Insérer dans login AVEC le rôle sélectionné
            $sql_login = "INSERT INTO login (email, role, mdp, id_user)
                          VALUES ('$email', '$role', '$mdp', '$new_id_user')";
            
            if (mysqli_query($conn, $sql_login)) {
                $message = "Inscription réussie ! Redirection en cours...";
                $message_type = "success";
                header("refresh:2;url=login.php");
            } else {
                $message = "Erreur table login : " . mysqli_error($conn);
                $message_type = "error";
            }
        } else {
            $message = "Erreur table utilisateurs : " . mysqli_error($conn);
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
    <title>SuperCar - Inscription</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/material-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/UI_CSS/inscription.css">
</head>
<body>
    <!-- Header -->
    <div class="header" id="mainHeader">
        <a href="index.php" class="logo" style="text-decoration:none; color:inherit; cursor:pointer;">
            <img src="images/logo.webp" alt="Logo SuperCar" class="logo-image">
            <div class="logo-text">SUPERCAR</div>
        </a>

        <!-- Bouton Hamburger -->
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
                <span class="welcome-text">Visiteur</span>
                <a href="login.php" style="color: white; font-size: 12px; margin-left: 5px; text-decoration: none;">CONNEXION</a>
            </div>
        </div>
    </div>

    <!-- CONTENU PRINCIPAL -->
    <div class="register-main">
        <div class="register-horizontal">
            <!-- Colonne gauche -->
            <div class="register-info">
                <h2>Rejoignez-nous</h2>
                <p>Créez votre compte SuperCar et profitez d'une expérience automobile unique et personnalisée.</p>
                <div class="features-list">
                    <div class="feature-item"><i class="material-icons">directions_car</i><span>Essais à la demande</span></div>
                    <div class="feature-item"><i class="material-icons">favorite</i><span>Favoris & comparateur</span></div>
                    <div class="feature-item"><i class="material-icons">notifications_active</i><span>Alertes sur mesure</span></div>
                    <div class="feature-item"><i class="material-icons">verified_user</i><span>Espace client sécurisé</span></div>
                </div>
            </div>
            
            <!-- Colonne droite : formulaire -->
            <div class="register-form">
                <h3>Créer un compte</h3>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?= $message_type ?>">
                        <i class="material-icons"><?= $message_type == 'error' ? 'error_outline' : 'check_circle' ?></i>
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <form id="registerForm" method="POST" action="inscription.php" novalidate>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="prenom">Prénom *</label>
                            <input type="text" id="prenom" name="prenom" placeholder="Jean" 
                                   value="<?= htmlspecialchars($form_data['prenom'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="nom">Nom *</label>
                            <input type="text" id="nom" name="nom" placeholder="Dupont" 
                                   value="<?= htmlspecialchars($form_data['nom'] ?? '') ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="email">Adresse email *</label>
                            <input type="email" id="email" name="email" placeholder="nom@gmail.com" 
                                   value="<?= htmlspecialchars($form_data['email'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="telephone">Téléphone</label>
                            <input type="tel" id="telephone" name="telephone" placeholder="+230 5000 0000"
                                   value="<?= htmlspecialchars($form_data['telephone'] ?? '') ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group" style="flex: 1;">
                            <label for="password">Mot de passe *</label>
                            <input type="password" id="password" name="password" placeholder="Minimum 8 caractères" required>
                            <div class="password-strength" id="strengthBar">
                                <div class="strength-bar" id="strengthFill"></div>
                            </div>
                            <div class="strength-label" id="strengthLabel"></div>
                        </div>
                        <div class="form-group" style="flex: 1;">
                            <label for="confirmPassword">Confirmer le mot de passe *</label>
                            <input type="password" id="confirmPassword" name="confirm_password" placeholder="Répéter le mot de passe" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group" style="flex: 1;">
                            <label for="dateNaissance">Date de naissance</label>
                            <input type="date" id="dateNaissance" name="date_naissance" 
                                   value="<?= htmlspecialchars($form_data['date_naissance'] ?? '') ?>">
                        </div>
                    </div>
                    
                    <button type="submit" name="submit" class="btn-register">Créer mon compte</button>
                    <div class="login-link">
                        Déjà inscrit ? <a href="login.php" id="loginLink">Se connecter</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Footer global -->
    <?php require_once __DIR__ . '/includes/footer_global.php'; afficher_footer_global(); ?>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.body.style.opacity = '0';
            setTimeout(() => {
                document.body.style.transition = 'opacity 0.5s ease';
                document.body.style.opacity = '1';
            }, 100);
        });

        const passwordInput = document.getElementById('password');
        const strengthBar = document.getElementById('strengthBar');
        const strengthFill = document.getElementById('strengthFill');
        const strengthLabel = document.getElementById('strengthLabel');
        const confirmInput = document.getElementById('confirmPassword');

        if (passwordInput) {
            passwordInput.addEventListener('input', function () {
                const val = this.value;
                if (!strengthBar || !strengthFill || !strengthLabel) return;

                if (!val) {
                    strengthBar.classList.remove('visible');
                    strengthFill.style.width = '0%';
                    strengthLabel.textContent = '';
                    return;
                }

                strengthBar.classList.add('visible');

                let score = 0;
                if (val.length >= 8) score++;
                if (/[A-Z]/.test(val)) score++;
                if (/[0-9]/.test(val)) score++;
                if (/[^A-Za-z0-9]/.test(val)) score++;

                const levels = [
                    { width: '25%', color: '#dc3545', text: 'Très faible' },
                    { width: '50%', color: '#fd7e14', text: 'Faible' },
                    { width: '75%', color: '#ffc107', text: 'Moyen' },
                    { width: '100%', color: '#28a745', text: 'Fort' },
                ];

                const lvl = levels[Math.min(score, 4) - 1] || levels[0];
                strengthFill.style.width = lvl.width;
                strengthFill.style.background = lvl.color;
                strengthLabel.style.color = lvl.color;
                strengthLabel.textContent = lvl.text;
            });
        }

        if (confirmInput && passwordInput) {
            confirmInput.addEventListener('input', function () {
                if (this.value && this.value !== passwordInput.value) {
                    this.style.borderColor = '#dc3545';
                } else {
                    this.style.borderColor = '';
                }
            });
        }

        document.querySelectorAll('input').forEach(input => {
            input.addEventListener('focus', function () {
                const group = this.closest('.form-group');
                if (group) {
                    group.style.transform = 'scale(1.015)';
                    group.style.transition = 'transform 0.2s ease';
                }
            });
            input.addEventListener('blur', function () {
                const group = this.closest('.form-group');
                if (group) {
                    group.style.transform = 'scale(1)';
                }
            });
        });
    </script>
</body>
</html>
