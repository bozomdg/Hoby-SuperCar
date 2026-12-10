<?php
require_once __DIR__ . '/includes/session_config.php';
require_once __DIR__ . '/connex.php';

$est_connecte = isset($_SESSION['connected']) && $_SESSION['connected'] === true;
$prenom_affiche = $est_connecte ? $_SESSION['prenom'] : "Visiteur";

if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/includes/session_config.php';
}

$slides = $bdd->query("SELECT * FROM accueil_slides")->fetchAll(PDO::FETCH_ASSOC);
$brands = $bdd->query("SELECT * FROM accueil_brands")->fetchAll(PDO::FETCH_ASSOC);
$features = $bdd->query("SELECT * FROM accueil_features")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SuperCar - Page d'accueil</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/material-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/UI_CSS/Accueil.css">
</head>
<body>
    
<!-- HEADER MODIFIÉ -->
<div class="header" id="mainHeader">
    <a href="index.php" class="logo" style="text-decoration:none; color:inherit; cursor:pointer;">
        <img src="images/logo.webp" alt="Logo SuperCar" class="logo-image">
        <div class="logo-text">SUPERCAR</div>
    </a>
    <!-- BOUTON HAMBURGER AJOUTÉ ICI -->
    <button class="hamburger" id="hamburger-btn" aria-label="Menu Mobile">
        <span></span>
        <span></span>
        <span></span>
    </button>
    <div class="nav">
        <div class="nav-item"><a href="index.php">Accueil</a></div>
        <div class="nav-item"><a href="Voitures.php">Voitures</a></div>
        <div class="nav-item"><a href="service.php">Services</a></div>
        <div class="nav-item"><a href="<?= $est_connecte ? 'reservation.php' : 'login.php?redirect=reservation.php' ?>">Demande d'essai</a></div>
        <div class="nav-item"><a href="Contact.php">Contact</a></div>
        
        <!-- SECTION UTILISATEUR : Lien vers profile.php ajouté -->
        <div class="nav-item user-info">
            <?php if ($est_connecte): ?>
            <a href="profile.php" style="display: flex; align-items: center; gap: 8px; color: white; text-decoration: none;">
                <i class="material-icons" style="font-size: 24px;">account_circle</i>
                <span class="welcome-text"><?= htmlspecialchars($prenom_affiche) ?></span>
            </a>
            <a href="logout.php" style="color: white; font-size: 12px; margin-left: 10px; text-decoration: none; background: #444; padding: 5px 10px; border-radius: 4px;">Déconnexion</a>
            <?php else: ?>
            <i class="material-icons" style="font-size: 24px; color: white;">account_circle</i>
            <span class="welcome-text"><?= htmlspecialchars($prenom_affiche) ?></span>
            <a href="login.php" style="color: white; font-size: 12px; margin-left: 10px; text-decoration: none;">Connexion</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="slide content-wrapper">
    <div id="carCarousel" class="carousel slide carousel-container" data-bs-ride="carousel">
        <div class="carousel-indicators">
            <?php foreach($slides as $index => $slide): ?>
                <button type="button" data-bs-target="#carCarousel" data-bs-slide-to="<?= $index ?>" class="<?= $index === 0 ? 'active' : '' ?>"></button>
            <?php endforeach; ?>
        </div>
        <div class="carousel-inner">
            <?php foreach($slides as $index => $slide): 
                $imgSlide = $slide['image'];
                if (!file_exists(__DIR__ . '/images/' . $imgSlide)) {
                    $baseSlide = pathinfo($imgSlide, PATHINFO_FILENAME);
                    if (file_exists(__DIR__ . '/images/' . $baseSlide . '.webp')) {
                        $imgSlide = $baseSlide . '.webp';
                    }
                }
            ?>
            <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>" style="background-image: url('images/<?= htmlspecialchars($imgSlide) ?>')">
                <div class="carousel-overlay">
                    <div class="carousel-content">
                        <h1 class="carousel-title"><?= htmlspecialchars($slide['titre']) ?></h1>
                        <p class="carousel-subtitle"><?= htmlspecialchars($slide['sous_titre']) ?></p>
                        <a href="<?= htmlspecialchars($slide['btn_link']) ?>" class="cta-button"><?= htmlspecialchars($slide['btn_text']) ?></a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#carCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon"></span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#carCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon"></span>
        </button>
    </div>

    <div class="brands">
        <?php foreach($brands as $brand): ?>
        <div class="brand"><?= htmlspecialchars($brand['nom']) ?></div>
        <?php endforeach; ?>
    </div>

    <div class="features">
        <?php foreach($features as $feature): ?>
        <div class="feature">
            <i class="material-icons feature-icon"><?= htmlspecialchars($feature['icon']) ?></i>
            <h3 class="feature-title"><?= htmlspecialchars($feature['titre']) ?></h3>
            <p class="feature-desc"><?= htmlspecialchars($feature['description']) ?></p>
        </div>
        <?php endforeach; ?>
    </div>

    <?php require_once __DIR__ . '/includes/footer_global.php'; afficher_footer_global(); ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// script d'affichage des elements
document.addEventListener('DOMContentLoaded', function() {
    document.querySelector('.content-wrapper').style.opacity = '0';
    setTimeout(() => {
        document.querySelector('.content-wrapper').style.transition = 'opacity 0.5s ease';
        document.querySelector('.content-wrapper').style.opacity = '1';
    }, 100);
    const animatedElements = document.querySelectorAll('.feature, .brand');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animationPlayState = 'running';
            }
        });
    }, { threshold: 0.1 });
    animatedElements.forEach(element => {
        observer.observe(element);
    });
});
</script>
</body>
</html>
