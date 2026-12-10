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
    <title>SuperCar - Politique de Confidentialité</title>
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
    <h1 class="page-title">Politique de Confidentialité</h1>
    
    <div class="content-card">
        <div class="content-section">
            <h2><i class="material-icons">cloud_upload</i> Collecte des données</h2>
            <p>Nous collectons et traitons des informations personnelles uniquement lorsque vous utilisez nos services interactifs :</p>
            <ul>
                <li><strong>Création de Compte & Connexion</strong> : Votre nom, prénom, adresse e-mail et mot de passe.</li>
                <li><strong>Demande d'Essai de Véhicule</strong> : Le modèle sélectionné, la date et l'heure souhaitées.</li>
                <li><strong>Formulaire de Contact</strong> : Vos coordonnées de contact ainsi que le message envoyé.</li>
            </ul>
        </div>

        <div class="content-section">
            <h2><i class="material-icons">settings</i> Utilisation des données</h2>
            <p>Vos informations sont traitées dans un but unique :</p>
            <ul>
                <li>Gérer votre espace client et mémoriser vos demandes d'essais.</li>
                <li>Permettre aux administrateurs de confirmer, terminer ou annuler vos réservations d'essai.</li>
                <li>Répondre aux messages envoyés via le formulaire de contact.</li>
            </ul>
        </div>

        <div class="content-section">
            <h2><i class="material-icons">security</i> Sécurité des informations</h2>
            <p>Nous apportons un soin particulier à la sécurisation de vos données personnelles :</p>
            <p>Tous les mots de passe sont hachés de manière sécurisée dans notre base de données (utilisation de l'algorithme robuste de hachage bcrypt). Les administrateurs n'ont aucun accès à vos mots de passe en clair.</p>
        </div>

        <div class="content-section">
            <h2><i class="material-icons">info</i> Durée de conservation et Droits (RGPD)</h2>
            <p>Vos données sont conservées uniquement pour le besoin d'évaluation du projet éducatif.</p>
            <p>Conformément au Règlement Général sur la Protection des Données (RGPD), vous disposez des droits suivants : accès, modification, rectification et suppression de vos données personnelles. Pour toute demande de suppression, vous pouvez contacter les administrateurs du projet ou supprimer votre compte.</p>
        </div>

        <div class="footer-action">
            <a href="index.php" class="btn-secondary">
                <i class="material-icons">arrow_back</i> Accueil
            </a>
            <a href="Mlegales.php" class="btn-orange">
                <i class="material-icons">gavel</i> Mentions Légales
            </a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer_global.php'; afficher_footer_global(); ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
