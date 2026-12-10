<?php
header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/includes/session_config.php';
require_once 'connex.php';

// Tous les essais "Confirmé" dont la date et l'heure sont passées deviennent "Terminé"
$conn->query("UPDATE demande_d_essai 
              SET statut = 'Terminé' 
              WHERE statut = 'Confirmé' 
                AND CONCAT(date_souhaite, ' ', heure) < NOW()");

// Sécurité : Si pas connecté, on redirige vers le login
if (!isset($_SESSION['connected']) || !$_SESSION['connected']) {
    header("Location: login.php");
    exit();
}

// Récupérer l'ID de l'utilisateur connecté
$id_user = $_SESSION['user_id'];

// 1. Récupérer les infos de l'utilisateur
$stmt_user = $conn->prepare("SELECT nom, prenom, email, date_inscription FROM utilisateurs WHERE id_user = ?");
$stmt_user->bind_param("i", $id_user);
$stmt_user->execute();
$user = $stmt_user->get_result()->fetch_assoc();

if (!$user) {
    header("Location: logout.php");
    exit();
}

$prenom_affiche = $user['prenom'];

// 2. Récupérer les demandes d'essai du client avec jointure voiture
$stmt_essais = $conn->prepare("SELECT d.ref_demande, d.date_souhaite, d.heure, d.modele_souhaite, d.id_voiture, d.statut, v.image, v.marque
                               FROM demande_d_essai d
                               LEFT JOIN voitures v ON d.id_voiture = v.id_voiture
                               WHERE d.id_user = ?
                               ORDER BY d.date_souhaite DESC, d.heure DESC");
$stmt_essais->bind_param("i", $id_user);
$stmt_essais->execute();
$result_essais = $stmt_essais->get_result();
$essais = $result_essais->fetch_all(MYSQLI_ASSOC);

// Statistiques demandes d'essai
$total_essais     = count($essais);
$total_confirmes  = 0;
$total_encours    = 0;
$total_termines   = 0;
$total_refuses    = 0;

foreach ($essais as $e) {
    $st = $e['statut'] ?? 'En cours';
    if ($st === 'Confirmé') $total_confirmes++;
    elseif ($st === 'Terminé') $total_termines++;
    elseif ($st === 'Refusé' || $st === 'Annulé') $total_refuses++;
    else $total_encours++;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Demandes d'Essai - SuperCar</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/material-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/UI_CSS/Accueil.css">
    <link rel="stylesheet" href="assets/css/UI_CSS/profil.css">
    <link rel="stylesheet" href="assets/css/UI_CSS/anime-navbar.css">
</head>
<body>
    <!-- HEADER NAVBAR -->
    <div class="header" id="mainHeader">
        <a href="index.php" class="logo" style="text-decoration:none; color:inherit; cursor:pointer;">
            <img src="images/logo.webp" alt="Logo SuperCar" class="logo-image">
            <div class="logo-text">SUPERCAR</div>
        </a>
        <!-- BOUTON HAMBURGER POUR MOBILE -->
        <button class="hamburger" id="hamburger-btn" aria-label="Menu Mobile">
            <span></span>
            <span></span>
            <span></span>
        </button>
        <div class="nav">
            <div class="nav-item"><a href="index.php">Accueil</a></div>
            <div class="nav-item"><a href="Voitures.php">Voitures</a></div>
            <div class="nav-item"><a href="service.php">Services</a></div>
            <div class="nav-item"><a href="reservation.php">Demande d'essai</a></div>
            <div class="nav-item"><a href="Contact.php">Contact</a></div>
            <div class="nav-item user-info">
                <a href="profile.php" style="display:flex;align-items:center;gap:8px;color:white;text-decoration:none;">
                    <i class="material-icons" style="font-size: 24px; color: white;">account_circle</i>
                    <span class="welcome-text"><?= htmlspecialchars($prenom_affiche) ?></span>
                </a>
                <a href="logout.php">Déconnexion</a>
            </div>
        </div>
    </div>

    <!-- PROFILE HERO SECTION -->
    <div class="profile-hero text-center">
        <div class="container">
            <div class="avatar-circle"><?= strtoupper(substr($user['prenom'], 0, 1)) ?></div>
            <h2 class="mb-1 font-weight-bold"><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></h2>
            <p class="opacity-75 mb-0"><?= htmlspecialchars($user['email']) ?></p>
        </div>
    </div>

    <!-- CONTENU PRINCIPAL : MES DEMANDES D'ESSAI -->
    <div class="container" style="margin-top: 65px;">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <!-- CARTES DE STATISTIQUES -->
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-3">
                        <div class="stat-box">
                            <div class="stat-num"><?= $total_essais ?></div>
                            <div class="stat-label">Total Demandes</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-box">
                            <div class="stat-num text-success"><?= $total_confirmes ?></div>
                            <div class="stat-label">Confirmées</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-box">
                            <div class="stat-num text-warning"><?= $total_encours ?></div>
                            <div class="stat-label">En cours</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-box">
                            <div class="stat-num text-info"><?= $total_termines ?></div>
                            <div class="stat-label">Terminées</div>
                        </div>
                    </div>
                </div>

                <!-- CARTE TABLEAU DES DEMANDES -->
                <div class="profile-card">
                    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                        <h5 class="m-0 fw-bold d-flex align-items-center">
                            <i class="material-icons me-2" style="color:#ff6600;">event_available</i>
                            Historique de mes essais
                        </h5>
                        <a href="reservation.php" class="btn btn-sm btn-orange">
                            <i class="material-icons me-1 align-middle" style="font-size:16px;">add</i> Réserver un essai
                        </a>
                    </div>

                    <?php if (count($essais) > 0): ?>
                        <div class="table-responsive shadow-sm">
                            <table class="table profile-table align-middle">
                                <thead>
                                    <tr>
                                        <th style="width: 100px;">Réf</th>
                                        <th>Véhicule</th>
                                        <th style="width: 160px;">Date d'essai</th>
                                        <th style="width: 120px;">Heure</th>
                                        <th style="width: 160px; text-align: center;">Statut</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($essais as $essai): ?>
                                        <tr>
                                            <td>
                                                <span class="badge-ref">#<?= htmlspecialchars((string)$essai['ref_demande']) ?></span>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <?php 
                                                        $essaiImg = $essai['image'] ?? '';
                                                        if (!empty($essaiImg) && !file_exists(__DIR__ . '/images/' . $essaiImg)) {
                                                            $bName = pathinfo($essaiImg, PATHINFO_FILENAME);
                                                            if (file_exists(__DIR__ . '/images/' . $bName . '.webp')) {
                                                                $essaiImg = $bName . '.webp';
                                                            }
                                                        }
                                                        if (empty($essaiImg) || !file_exists(__DIR__ . '/images/' . $essaiImg)) {
                                                            $essaiImg = 'default-car.webp';
                                                        }
                                                    ?>
                                                    <div class="car-thumb-box">
                                                        <img src="images/<?= htmlspecialchars($essaiImg) ?>" 
                                                             alt="<?= htmlspecialchars($essai['modele_souhaite']) ?>" 
                                                             class="car-thumb"
                                                             style="width: 76px; height: 50px; object-fit: cover; border-radius: 9px;"
                                                             loading="lazy"
                                                             onerror="this.onerror=null; this.src='images/default-car.webp';">
                                                    </div>
                                                    <div>
                                                        <div class="car-model-name"><?= htmlspecialchars($essai['modele_souhaite']) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="table-date-time">
                                                    <i class="material-icons">calendar_today</i>
                                                    <span><?= date('d/m/Y', strtotime($essai['date_souhaite'])) ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="table-date-time">
                                                    <i class="material-icons">schedule</i>
                                                    <span><?= date('H:i', strtotime($essai['heure'])) ?></span>
                                                </div>
                                            </td>
                                            <td style="text-align: center;">
                                                <?php 
                                                    $s = trim($essai['statut'] ?? 'En cours');
                                                    if ($s === 'Confirmé') {
                                                        echo '<span class="badge-status status-confirmed"><i class="material-icons">check_circle</i> Confirmé</span>';
                                                    } elseif ($s === 'Refusé' || $s === 'Annulé') {
                                                        echo '<span class="badge-status status-cancelled"><i class="material-icons">cancel</i> ' . htmlspecialchars($s) . '</span>';
                                                    } elseif ($s === 'Terminé') {
                                                        echo '<span class="badge-status status-completed"><i class="material-icons">task_alt</i> Terminé</span>';
                                                    } else {
                                                        echo '<span class="badge-status status-pending"><i class="material-icons">schedule</i> En cours</span>';
                                                    }
                                                ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5 text-muted">
                            <i class="material-icons" style="font-size: 56px; opacity: 0.25;">directions_car</i>
                            <p class="mt-3 fs-6">Vous n'avez pas encore effectué de demande d'essai.</p>
                            <a href="Voitures.php" class="btn btn-orange mt-2">Découvrir les véhicules</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- GLOBAL FOOTER & NAVBAR SCRIPTS -->
    <?php require_once __DIR__ . '/includes/footer_global.php'; afficher_footer_global('mt-5'); ?>

    <!-- BOOTSTRAP 5 BUNDLE JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
