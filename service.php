<?php
// 1. GESTION DE LA SESSION & CONNEXION BDD
require_once __DIR__ . '/includes/session_config.php';
require_once __DIR__ . '/connex.php';

$est_connecte = isset($_SESSION['connected']) && $_SESSION['connected'] === true;
$prenom_affiche = $est_connecte ? $_SESSION['prenom'] : "Visiteur";

$count_inspection = 0;
$count_garantie = 0;
$count_total = 0;
$res_services = false;

if ($conn) {
    // Requêtes pour les compteurs
    $sql_inspection = "SELECT COUNT(*) as total FROM service WHERE type = 'Inspection Complète'";
    $res_inspection = mysqli_query($conn, $sql_inspection);
    if ($res_inspection) {
        $row_inspection = mysqli_fetch_assoc($res_inspection);
        $count_inspection = $row_inspection['total'] ?? 0;
    }
    
    $annee_limite = date('Y') - 3;
    $sql_garantie = "SELECT COUNT(*) as total FROM voitures WHERE annee >= $annee_limite";
    $res_garantie = mysqli_query($conn, $sql_garantie);
    if ($res_garantie) {
        $row_garantie = mysqli_fetch_assoc($res_garantie);
        $count_garantie = $row_garantie['total'] ?? 0;
    }
    
    $sql_total = "SELECT COUNT(*) as total FROM voitures";
    $res_total = mysqli_query($conn, $sql_total);
    if ($res_total) {
        $row_total = mysqli_fetch_assoc($res_total);
        $count_total = $row_total['total'] ?? 0;
    }
    
    // RÉCUPÉRATION DES SERVICES DEPUIS LA BASE
    $sql_services = "SELECT * FROM service ORDER BY ref_service ASC";
    $res_services = mysqli_query($conn, $sql_services);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SuperCar - Services</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/material-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/UI_CSS/service.css">
</head>
<body>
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
        <div class="nav-item user-info">
            <i class="material-icons" style="font-size: 24px; color: white;">account_circle</i>
            <span class="welcome-text"><?= htmlspecialchars($prenom_affiche) ?></span>
            <?php if ($est_connecte): ?>
            <a href="logout.php" style="color: white; font-size: 12px; margin-left: 10px; text-decoration: none; background: #444; padding: 5px 10px; border-radius: 4px;">Déconnexion</a>
            <?php else: ?>
            <a href="login.php" style="color: white; font-size: 12px; text-decoration: none;">Connexion</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="slide">
    <h1 class="page-title">NOS SERVICES D'OCCASION</h1>
    
    <div class="content">
        <div class="hero">
            <div class="hero-overlay"></div>
            <div class="hero-content">
                <h2 class="hero-title">L'Excellence au Service de Votre Voiture d'Occasion</h2>
                <p class="hero-subtitle">Des services premium adaptés au marché mauricien pour votre tranquillité (<?= $count_total ?> véhicules en stock)</p>
            </div>
        </div>

        <div class="alert-custom">
            <i class="material-icons alert-icon">new_releases</i>
            <div>
                <strong>Offre spéciale:</strong> Bénéficiez d'une inspection gratuite et d'une garantie étendue sur nos <strong><?= $count_garantie ?> véhicules récents</strong> jusqu'à la fin du mois!
            </div>
        </div>

        <div class="services-grid">
            <?php
            if ($conn && $res_services && mysqli_num_rows($res_services) > 0):
                while($s = mysqli_fetch_assoc($res_services)):
                    $imgSrv = $s['image_service'];
                    if (!file_exists(__DIR__ . '/images/' . $imgSrv)) {
                        $baseSrv = pathinfo($imgSrv, PATHINFO_FILENAME);
                        if (file_exists(__DIR__ . '/images/' . $baseSrv . '.webp')) {
                            $imgSrv = $baseSrv . '.webp';
                        }
                    }
            ?>
            <div class="card service-card">
                <img src="images/<?= htmlspecialchars($imgSrv) ?>" 
                     class="card-img-top" 
                     alt="<?= htmlspecialchars($s['type']) ?>"
                     onerror="this.src='images/service-inspection.webp'">
                <div class="card-header">
                    <i class="material-icons card-header-icon">verified</i>
                    <h3 class="card-header-title"><?= htmlspecialchars($s['type']) ?></h3>
                </div>
                <div class="card-body">
                    <p class="card-text"><?= htmlspecialchars($s['description']) ?></p>
                    <ul class="service-features">
                        <?php
                        $points = explode(',', $s['points_cles']);
                        foreach($points as $p): ?>
                        <li class="service-feature">
                            <i class="material-icons feature-icon">check_circle</i>
                            <?= htmlspecialchars(trim($p)) ?>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <?php
                endwhile;
            else:
            ?>
            <div class="alert alert-warning">
                <i class="material-icons">warning</i>
                Aucun service disponible pour le moment.
            </div>
            <?php endif; ?>
        </div>

        <div class="cta-section">
            <button class="btn-orange" onclick="window.location.href='Contact.php'">Nous contacter</button>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer_global.php'; afficher_footer_global(); ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const serviceCards = document.querySelectorAll('.service-card');
    serviceCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            const icon = this.querySelector('.card-header-icon');
            if (icon) icon.style.transform = 'rotate(15deg) scale(1.1)';
        });
        card.addEventListener('mouseleave', function() {
            const icon = this.querySelector('.card-header-icon');
            if (icon) icon.style.transform = '';
        });
    });
});
</script>
</body>
</html>
