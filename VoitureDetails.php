<?php
require_once __DIR__ . '/includes/session_config.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'connex.php';
$est_connecte = isset($_SESSION['connected']) && $_SESSION['connected'] === true;
$prenom_affiche = $est_connecte ? $_SESSION['prenom'] : "Visiteur";

// Vérifier la connexion
if (!$conn || $conn->connect_error) {
    die("Erreur : Connexion à la base de données échouée");
}

// Récupérer l'ID de la voiture depuis l'URL
$id_voiture = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_voiture <= 0) {
    header("Location: Voitures.php");
    exit();
}

// Récupérer les détails de la voiture
$sql = "SELECT * FROM voitures WHERE id_voiture = $id_voiture";
$result = $conn->query($sql);

if (!$result || $result->num_rows === 0) {
    header("Location: Voitures.php");
    exit();
}

$voiture = $result->fetch_assoc();

// ============================================================
// DÉTECTION : La voiture est indisponible UNIQUEMENT si on est
// PILE dans le créneau d'un essai confirmé (durée : 1 HEURE)
// ============================================================
$est_disponible = true;
$essaiEnCours = null;

$maintenant = new DateTime();
$aujourdhui = $maintenant->format('Y-m-d');
$heure_actuelle = $maintenant->format('H:i');

// On récupère les essais confirmés DU JOUR uniquement
$stmtCreneaux = $conn->prepare("SELECT date_souhaite, heure FROM demande_d_essai 
                                WHERE id_voiture = ? 
                                AND statut = 'Confirmé' 
                                AND date_souhaite = ?");
$stmtCreneaux->bind_param("is", $id_voiture, $aujourdhui);
$stmtCreneaux->execute();
$resultCreneaux = $stmtCreneaux->get_result();

while ($row = $resultCreneaux->fetch_assoc()) {
    $heure_essai_debut = date('H:i', strtotime($row['heure']));
    // DURÉE = 1 HEURE
    $heure_essai_fin   = date('H:i', strtotime($row['heure'] . ' +1 hour'));

    // Si l'heure actuelle est dans le créneau → indisponible
    if ($heure_actuelle >= $heure_essai_debut && $heure_actuelle < $heure_essai_fin) {
        $est_disponible = false;
        $essaiEnCours = [
            'debut' => $heure_essai_debut,
            'fin'   => $heure_essai_fin
        ];
        break;
    }
}
$stmtCreneaux->close();

$status_voiture = $est_disponible ? 'disponible' : 'indisponible';
// ============================================================

$reservation_url = 'reservation.php?modele=' . urlencode($voiture['modele']) . '&id=' . $id_voiture;
$login_url = 'login.php?redirect=reservation.php&modele=' . urlencode($voiture['modele']) . '&id=' . $id_voiture;


// GESTION DES IMAGES 

// FONCTION : Trouver l'image d'une voiture
function getImagePath($voiture) {
    if (!empty($voiture['image'])) {
        $chemin = 'images/' . $voiture['image'];
        if (file_exists($chemin)) {
            return $chemin;
        }
    }

    $marque = strtolower(str_replace([' ', '-'], '_', $voiture['marque']));
    $modele = strtolower(str_replace([' ', '-'], '_', $voiture['modele']));

    $premier_mot_modele = explode('_', $modele)[0];

    $noms_a_tester = [];
    $noms_a_tester[] = $marque . '_' . $modele;        
    $noms_a_tester[] = $marque . '_' . $premier_mot_modele; 

    if (!empty($voiture['image'])) {
        $nom_bdd = pathinfo($voiture['image'], PATHINFO_FILENAME);
        $noms_a_tester[] = $nom_bdd;
    }

    $noms_a_tester[] = $voiture['marque'] . ' ' . $voiture['modele'];

    $extensions = ['webp', 'WEBP', 'jpg', 'jpeg', 'png', 'JPG', 'JPEG', 'PNG'];
    $vues = ['', '_profil', '_derriere'];

    foreach ($noms_a_tester as $nom) {
        foreach ($vues as $vue) {
            foreach ($extensions as $ext) {
                $chemin = "images/" . $nom . $vue . "." . $ext;
                if (file_exists($chemin)) {
                    return $chemin; 
                }
            }
        }
    }
    return 'images/default-car.webp';
}

// GALERIE : Chercher toutes les images de cette voiture
$galleryImages = [];
$extensions = ['webp', 'WEBP', 'jpg', 'jpeg', 'png', 'JPG', 'JPEG', 'PNG'];

// Construire la liste des noms de fichiers de base possibles
$baseNames = [];
if (!empty($voiture['image'])) {
    $dbName = pathinfo($voiture['image'], PATHINFO_FILENAME);
    $baseNames[] = $dbName;
    $cleanDbName = preg_replace('/(_profil|_derriere|_moteur|_interieur|_devant)$/', '', $dbName);
    if (!in_array($cleanDbName, $baseNames)) {
        $baseNames[] = $cleanDbName;
    }
}

$marque_clean = strtolower(str_replace([' ', '-'], '_', $voiture['marque']));
$modele_clean = strtolower(str_replace([' ', '-'], '_', $voiture['modele']));
$premier_mot  = explode(' ', $voiture['modele'])[0];
$premier_mot_clean = strtolower(str_replace([' ', '-'], '_', $premier_mot));

$candidates = [
    $marque_clean . '_' . $modele_clean,
    $marque_clean . '_' . $premier_mot_clean,
    $voiture['marque'] . ' ' . $voiture['modele']
];

foreach ($candidates as $cand) {
    if (!empty($cand) && !in_array($cand, $baseNames)) {
        $baseNames[] = $cand;
    }
}

// Groupes de vues à rechercher dans l'ordre
$vueGroups = [
    ['_profil', '_devant', ''],
    ['_derriere'],
    ['_moteur'],
    ['_interieur']
];

foreach ($vueGroups as $group) {
    $foundForGroup = false;
    foreach ($group as $vue) {
        if ($foundForGroup) break;
        foreach ($baseNames as $base) {
            if ($foundForGroup) break;
            foreach ($extensions as $ext) {
                $chemin = 'images/' . $base . $vue . '.' . $ext;
                if (file_exists($chemin) && !in_array($chemin, $galleryImages)) {
                    $galleryImages[] = $chemin;
                    $foundForGroup = true;
                    break;
                }
            }
        }
    }
}

if (!empty($galleryImages)) {
    $imgPath = $galleryImages[0];
} else {
    $imgPath = 'images/default-car.webp';
    $galleryImages[] = $imgPath;
}

// Récupérer les services associés
$servicesSql = "SELECT * FROM service ORDER BY ref_service ASC";
$servicesResult = $conn->query($servicesSql);
$services = [];
if ($servicesResult && $servicesResult->num_rows > 0) {
    while($row = $servicesResult->fetch_assoc()) {
        $services[] = $row;
    }
}

// Récupérer 3 véhicules similaires
$similarSql = "SELECT * FROM voitures WHERE marque = '" . $conn->real_escape_string($voiture['marque']) . "' 
              AND id_voiture != $id_voiture LIMIT 3";
$similarResult = $conn->query($similarSql);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($voiture['marque'] . ' ' . $voiture['modele']) ?> - SuperCar</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/material-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/UI_CSS/Voitures.css">
    <link rel="stylesheet" href="assets/css/UI_CSS/Details.css">

    <!-- Styles pour la bannière d'essai en cours -->
    <style>
        .alert-essai {
            display: flex;
            align-items: center;
            gap: 12px;
            background: #fff3cd;
            border-left: 5px solid #ff9800;
            color: #856404;
            padding: 15px 20px;
            border-radius: 8px;
            margin: 15px 0 20px 0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .alert-essai i {
            font-size: 28px;
            color: #ff9800;
            flex-shrink: 0;
        }
        .alert-essai strong {
            display: block;
            font-size: 16px;
            margin-bottom: 4px;
            color: #e65100;
        }
        .alert-essai p {
            font-size: 14px;
            margin: 0;
            color: #7a5c00;
        }
        .vehicle-status.status-indisponible {
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>
    
    <!-- Header -->
    <header class="header" id="mainHeader">
        <a href="index.php" class="logo" style="text-decoration:none; color:inherit; cursor:pointer;">
            <img src="images/logo.webp" alt="Logo SuperCar" class="logo-image">
            <div class="logo-text">SUPERCAR</div>
        </a>

        <button class="hamburger" id="hamburger" aria-label="Menu">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <nav class="nav" id="nav-menu">
            <div class="nav-item"><a href="index.php">Accueil</a></div>
            <div class="nav-item"><a href="Voitures.php">Voitures</a></div>
            <div class="nav-item"><a href="service.php">Services</a></div>
            <div class="nav-item"><a href="reservation.php">Demande d'essai</a></div>
            <div class="nav-item"><a href="Contact.php">Contact</a></div>
            
            <div class="user-info">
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
        </nav>
    </header>

    <!-- CONTENU PRINCIPAL -->
    <div class="details-page">
        
        <!-- Bouton Retour -->
        <div class="back-button">
            <a href="Voitures.php" class="btn-back">
                <i class="material-icons">arrow_back</i> Retour aux véhicules
            </a>
        </div>

        <!-- Section Principale -->
        <div class="details-container">
            
            <!-- Galerie Images -->
            <div class="details-gallery">
                <div class="main-image">
                    <img src="<?= $imgPath ?>" 
                         id="mainVehicleImage"
                         alt="<?= htmlspecialchars($voiture['marque'] . ' ' . $voiture['modele']) ?>" 
                         class="img-main"
                         onerror="this.onerror=null; this.src='images/default-car.webp'">
                </div>
                
                <?php if(count($galleryImages) > 1): ?>
                <div class="thumbnail-list">
                    <?php foreach($galleryImages as $index => $img): ?>
                        <img src="<?= $img ?>" 
                             class="thumbnail <?= $index === 0 ? 'active' : '' ?>" 
                             alt="Vue <?= $index ?>"
                             onclick="changeMainImage(this, '<?= $img ?>')">
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Informations Véhicule -->
            <div class="details-info">
                <div class="vehicle-header">
                    <span class="vehicle-brand"><?= htmlspecialchars($voiture['marque']) ?></span>
                    <h1 class="vehicle-model"><?= htmlspecialchars($voiture['modele']) ?></h1>
                    <div class="vehicle-status status-<?= $status_voiture ?>">
                        <i class="material-icons"><?= $est_disponible ? 'check_circle' : 'cancel' ?></i>
                        <span><?= $est_disponible ? 'Disponible' : 'En essai actuellement' ?></span>
                    </div>
                </div>

                <!-- Bannière : essai en cours -->
                <?php if (!$est_disponible && $essaiEnCours): ?>
                <div class="alert-essai">
                    <i class="material-icons">schedule</i>
                    <div>
                        <strong>Véhicule en essai actuellement</strong>
                        <p>Essai en cours de <strong><?= $essaiEnCours['debut'] ?></strong> à <strong><?= $essaiEnCours['fin'] ?></strong>. Repassez plus tard.</p>
                    </div>
                </div>
                <?php endif; ?>

                <div class="vehicle-price">
                    <?= number_format($voiture['prix'], 0, ',', ' ') ?> MUR
                </div>

                <div class="vehicle-specs">
                    <div class="spec-item">
                        <i class="material-icons">calendar_today</i>
                        <div>
                            <span class="spec-label">Année</span>
                            <span class="spec-value"><?= htmlspecialchars($voiture['annee']) ?></span>
                        </div>
                    </div>
                    <div class="spec-item">
                        <i class="material-icons">speed</i>
                        <div>
                            <span class="spec-label">Kilométrage</span>
                            <span class="spec-value"><?= number_format($voiture['nbr_km'], 0, ',', ' ') ?> km</span>
                        </div>
                    </div>
                    <div class="spec-item">
                        <i class="material-icons">people</i>
                        <div>
                            <span class="spec-label">Places</span>
                            <span class="spec-value"><?= htmlspecialchars($voiture['nb_place']) ?></span>
                        </div>
                    </div>
                    <div class="spec-item">
                        <i class="material-icons">local_gas_station</i>
                        <div>
                            <span class="spec-label">Carburant</span>
                            <span class="spec-value">Diesel</span>
                        </div>
                    </div>
                </div>

                <!-- Bouton "Réserver un essai" -->
                <div class="vehicle-actions">
                    <?php if ($est_disponible): ?>
                        <a href="<?= $est_connecte ? $reservation_url : $login_url ?>" class="btn-action btn-primary">
                            <i class="material-icons">event</i> Réserver un essai
                        </a>
                    <?php else: ?>
                        <button class="btn-action btn-primary" disabled style="opacity:0.5; cursor:not-allowed;">
                            <i class="material-icons">block</i> Indisponible (essai en cours)
                        </button>
                    <?php endif; ?>
                    <a href="Contact.php?sujet=<?= urlencode('Intérêt pour ' . $voiture['modele']) ?>" class="btn-action btn-secondary">
                        <i class="material-icons">message</i> Contacter
                    </a>
                </div>

                <div class="vehicle-description">
                    <h3>Description</h3>
                    <p>
                        Découvrez cette <?= htmlspecialchars($voiture['marque'] . ' ' . $voiture['modele']) ?> en excellent état. 
                        Véhicule d'occasion certifié SuperCar avec garantie 2 ans et inspection 150 points complétée.
                        Idéal pour les conducteurs recherchant confort, performance et fiabilité.
                    </p>
                </div>
            </div>
        </div>

        <!-- Section Caractéristiques Techniques -->
        <div class="details-features">
            <h2>Caractéristiques Techniques</h2>
            <div class="features-grid">
                <div class="feature-item">
                    <i class="material-icons">engineering</i>
                    <span>Transmission</span>
                    <strong><?= htmlspecialchars($voiture['transmission'] ?? 'Automatique') ?></strong>
                </div>
                <div class="feature-item">
                    <i class="material-icons">settings</i>
                    <span>Motorisation</span>
                    <strong><?= htmlspecialchars($voiture['motorisation'] ?? '2.0L Turbo') ?></strong>
                </div>
                <div class="feature-item">
                    <i class="material-icons">bug_report</i>
                    <span>Garantie</span>
                    <strong>24 mois</strong>
                </div>
                <div class="feature-item">
                    <i class="material-icons">verified</i>
                    <span>Inspection</span>
                    <strong>150 points</strong>
                </div>
                <div class="feature-item">
                    <i class="material-icons">ac_unit</i>
                    <span>Climatisation</span>
                    <strong><?= htmlspecialchars($voiture['climatisation'] ?? 'Automatique') ?></strong>
                </div>
                <div class="feature-item">
                    <i class="material-icons">security</i>
                    <span>Sécurité</span>
                    <strong><?= htmlspecialchars($voiture['securite'] ?? 'ABS, ESP, Airbags') ?></strong>
                </div>
            </div>
        </div>

        <!-- Section Historique d'Entretien -->
        <div class="service-history mt-5">
            <h3 class="mb-4"><i class="material-icons" style="vertical-align: middle; color: #ff6600;">history</i> Historique d'Entretien</h3>
            
            <?php
            $histSql = $conn->query("SELECT * FROM historique_maintenance WHERE id_voiture = $id_voiture ORDER BY date_service DESC");
            
            if ($histSql && $histSql->num_rows > 0):
            ?>
                <div class="history-list">
                    <?php while($h = $histSql->fetch_assoc()): ?>
                    <div class="history-item">
                        <div class="history-date">
                            <span class="day"><?= date('d', strtotime($h['date_service'])) ?></span>
                            <span class="month"><?= date('M', strtotime($h['date_service'])) ?></span>
                            <span class="year"><?= date('Y', strtotime($h['date_service'])) ?></span>
                        </div>
                        <div class="history-content">
                            <h4><?= htmlspecialchars($h['titre']) ?></h4>
                            <p><?= htmlspecialchars($h['details']) ?></p>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info">Aucun historique d'entretien disponible pour ce véhicule.</div>
            <?php endif; ?>
        </div>

        <!-- Section Véhicules Similaires -->
        <div class="similar-vehicles">
            <h2>Véhicules Similaires</h2>
            <div class="car-grid">
                <?php if($similarResult && $similarResult->num_rows > 0): ?>
                    <?php while($similar = $similarResult->fetch_assoc()): ?>
                        <?php $simImgPath = getImagePath($similar); ?>
                    <div class="car-card">
                        <img src="<?= $simImgPath ?>" 
                             alt="<?= htmlspecialchars($similar['marque']) ?>" 
                             class="car-image"
                             onerror="this.onerror=null; this.src='images/default-car.webp'">
                        <div class="car-info">
                            <div class="car-brand"><?= htmlspecialchars($similar['marque']) ?></div>
                            <div class="car-model"><?= htmlspecialchars($similar['modele']) ?></div>
                            <div class="car-details">
                                <div class="car-detail">
                                    <i class="material-icons detail-icon">calendar_today</i>
                                    <span><?= htmlspecialchars($similar['annee']) ?></span>
                                </div>
                                <div class="car-detail">
                                    <i class="material-icons detail-icon">speed</i>
                                    <span><?= number_format($similar['nbr_km'], 0, ',', ' ') ?> km</span>
                                </div>
                            </div>
                            <div class="car-price"><?= number_format($similar['prix'], 0, ',', ' ') ?> MUR</div>
                            <div class="car-actions">
                                <a href="VoitureDetails.php?id=<?= $similar['id_voiture'] ?>" class="car-btn btn-primary">Voir détails</a>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p>Aucun véhicule similaire disponible.</p>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Footer global -->
    <?php require_once __DIR__ . '/includes/footer_global.php'; afficher_footer_global(); ?>

    <!-- Scripts -->
    <script>
    function changeMainImage(thumbnailElem, newSrc) {
        document.getElementById('mainVehicleImage').src = newSrc;
        
        const thumbnails = document.querySelectorAll('.thumbnail');
        thumbnails.forEach(img => img.classList.remove('active'));
        thumbnailElem.classList.add('active');
        
        const mainImg = document.getElementById('mainVehicleImage');
        mainImg.style.opacity = 0.5;
        setTimeout(() => {
            mainImg.style.opacity = 1;
        }, 50);
    }
    </script>
</body>
</html>
<?php
$conn->close();
?>
