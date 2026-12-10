<?php
require_once __DIR__ . '/includes/session_config.php';
$est_connecte = isset($_SESSION['connected']) && $_SESSION['connected'] === true;
$prenom_affiche = $est_connecte ? $_SESSION['prenom'] : "Visiteur";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SuperCar - Mentions Légales</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/material-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/UI_CSS/legal.css">
</head>
<body>

<!-- HEADER -->
<div class="header" id="mainHeader">
    <a href="index.php" class="logo" style="text-decoration:none; color:inherit; cursor:pointer;">
        <img src="images/logo.webp" alt="Logo SuperCar" class="logo-image">
        <div class="logo-text">SUPERCAR</div>
    </a>
    <button class="hamburger" id="hamburgerBtn" aria-label="Menu">
        <span></span>
        <span></span>
        <span></span>
    </button>

    <div class="nav" id="navMenu">
        <div class="nav-item"><a href="index.php">Accueil</a></div>
        <div class="nav-item"><a href="Voitures.php">Voitures</a></div>
        <div class="nav-item"><a href="service.php">Services</a></div>
        <div class="nav-item"><a href="<?= $est_connecte ? 'reservation.php' : 'login.php?redirect=reservation.php' ?>">Demande d'essai</a></div>
        <div class="nav-item"><a href="Contact.php">Contact</a></div>
        
        <!-- SECTION UTILISATEUR -->
        <div class="nav-item user-info">
            <?php if ($est_connecte): ?>
            <a href="profile.php" style="display: flex; align-items: center; gap: 8px; color: white; text-decoration: none;">
                <i class="material-icons" style="font-size: 24px; color: white;">account_circle</i>
                <span class="welcome-text"><?= htmlspecialchars($prenom_affiche) ?></span>
            </a>
            <a href="logout.php" style="color: white; font-size: 12px; margin-left: 10px; text-decoration: none; background: #444; padding: 5px 10px; border-radius: 4px;">Déconnexion</a>
            <?php else: ?>
            <i class="material-icons" style="font-size: 24px; color: white;">account_circle</i>
            <span class="welcome-text"><?= htmlspecialchars($prenom_affiche) ?></span>
            <a href="login.php" style="color: white; font-size: 12px; text-decoration: none;">Connexion</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="slide">
    <h1 class="page-title">Mentions Légales</h1>
    
    <div class="content-card">
        <div class="content-section">
            <h2><i class="material-icons">badge</i> Éditeur du Site</h2>
            <p>Ce site web est un projet pédagogique universitaire et éducatif nommé <strong>SuperCar</strong>.</p>
            <p>Réalisé par : <strong>Annah & Hoby</strong> dans le cadre d'un projet éducatif. Ce site n'a aucune vocation commerciale ou professionnelle.</p>
        </div>

        <div class="content-section">
            <h2><i class="material-icons">dns</i> Hébergement</h2>
            <p>Ce site est hébergé localement sur un serveur de développement WampServer local, à des fins exclusives de démonstration académique.</p>
        </div>

        <div class="content-section">
            <h2><i class="material-icons">copyright</i> Propriété Intellectuelle</h2>
            <p>Toutes les marques commerciales de constructeurs automobiles affichées sur ce site (telles que Mercedes-Benz, BMW, Audi, etc.) ainsi que les visuels et logos correspondants sont la propriété exclusive de leurs détenteurs respectifs.</p>
            <p>Les photographies et images de véhicules sont utilisées dans un cadre d'illustration et d'apprentissage.</p>
        </div>

        <div class="content-section">
            <h2><i class="material-icons">gavel</i> Limitation de Responsabilité</h2>
            <p>Les données techniques, tarifs fictifs et disponibilités des véhicules présents sur ce site ne sont fournis qu'à titre indicatif et ne correspondent à aucun service ou véhicule réel.</p>
        </div>

        <div class="footer-action">
            <a href="index.php" class="btn-secondary">
                <i class="material-icons">arrow_back</i> Accueil
            </a>
            <a href="Confidentialite.php" class="btn-orange">
                <i class="material-icons">security</i> Politique de Confidentialité
            </a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer_global.php'; afficher_footer_global(); ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
