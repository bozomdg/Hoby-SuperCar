<?php
require_once __DIR__ . '/includes/session_config.php';
require_once 'connex.php';

// --- LOGIQUE HEADER DYNAMIQUE ---
$est_connecte = isset($_SESSION['connected']) && $_SESSION['connected'] === true;
$prenom_affiche = $est_connecte ? $_SESSION['prenom'] : "Visiteur";

// Vérifier la connexion
if (!$conn || $conn->connect_error) {
    die("Erreur : Connexion à la base de données échouée - " . $conn->connect_error);
}

// Récupérer et sécuriser les filtres depuis l'URL
$marque = isset($_GET['marque']) ? strtoupper(trim($conn->real_escape_string($_GET['marque']))) : '';
$annee  = isset($_GET['annee'])  ? $conn->real_escape_string($_GET['annee'])  : '';
$km     = isset($_GET['km'])     ? $conn->real_escape_string($_GET['km'])     : '';
$prix   = isset($_GET['prix'])   ? $conn->real_escape_string($_GET['prix'])   : '';

// Construire la requête SQL de base (sans LIMIT pour compter le total)
$sql_base = "SELECT * FROM voitures WHERE 1=1";

if (!empty($marque)) {
    $sql_base .= " AND marque = '" . $marque . "'";
}

if (!empty($annee)) {
    switch($annee) {
        case '2023-2024':  $sql_base .= " AND annee >= 2023"; break;
        case '2021-2022':  $sql_base .= " AND annee >= 2021 AND annee <= 2022"; break;
        case '2019-2020':  $sql_base .= " AND annee >= 2019 AND annee <= 2020"; break;
        case 'Avant 2019': $sql_base .= " AND annee < 2019"; break;
    }
}

if (!empty($km)) {
    switch($km) {
        case 'Moins de 20 000 km':    $sql_base .= " AND nbr_km < 20000"; break;
        case '20 000 - 50 000 km':    $sql_base .= " AND nbr_km >= 20000 AND nbr_km <= 50000"; break;
        case '50 000 - 100 000 km':   $sql_base .= " AND nbr_km >= 50000 AND nbr_km <= 100000"; break;
        case 'Plus de 100 000 km':    $sql_base .= " AND nbr_km > 100000"; break;
    }
}

if (!empty($prix)) {
    switch($prix) {
        case 'Moins de 1 500 000 MUR':       $sql_base .= " AND prix < 1500000"; break;
        case '1 500 000 - 3 000 000 MUR':    $sql_base .= " AND prix >= 1500000 AND prix <= 3000000"; break;
        case 'Plus de 3 000 000 MUR':        $sql_base .= " AND prix > 3000000"; break;
    }
}

// --- PAGINATION ---

// 1. Compter le total de résultats SANS le LIMIT
$resultat_complet = $conn->query($sql_base);
$totalRows = $resultat_complet->num_rows;

// 2. Nombre de voitures par page
$limit = 6;

// 3. Récupérer la page actuelle 
$page = (isset($_GET['page']) && is_numeric($_GET['page'])) ? (int)$_GET['page'] : 1;

// 4. Calculer le nombre total de pages
$totalPages = ($totalRows > 0) ? ceil($totalRows / $limit) : 1;

// 5. Sécurité : rester dans les bornes
if ($page < 1)           $page = 1;
if ($page > $totalPages) $page = $totalPages;

// 6. Calculer l'offset (à partir de quelle ligne on affiche)
$offset = ($page - 1) * $limit;

// 7. Requête finale avec LIMIT
$sql_final = $sql_base . " LIMIT " . $offset . ", " . $limit;
$result = $conn->query($sql_final);

if (!$result) {
    die("Erreur SQL : " . $conn->error);
}

// Construire l'URL de base pour la pagination 
$url_filtres = "Voitures.php?";
if ($marque) $url_filtres .= "marque=" . urlencode($marque) . "&";
if ($annee)  $url_filtres .= "annee="  . urlencode($annee)  . "&";
if ($km)     $url_filtres .= "km="     . urlencode($km)     . "&";
if ($prix)   $url_filtres .= "prix="   . urlencode($prix)   . "&";


// --- Récupérer les marques pour le menu déroulant 
$marquesStmt = $conn->query("SELECT DISTINCT marque FROM voitures ORDER BY marque");
$marques = [];
if ($marquesStmt) {
    while($row = $marquesStmt->fetch_assoc()) {
        $marques[] = $row['marque'];
    }
}

// --- Fonction pour trouver l'image d'une voiture ---
function getImagePath($conn, $voiture) {
    if (isset($voiture['image']) && !empty($voiture['image'])) {
        $testPath = 'images/' . $voiture['image'];
        if (file_exists($testPath)) return $testPath;
    }

    $marque_clean = strtolower(str_replace([' ', '-'], '_', $voiture['marque']));
    $modele_clean = strtolower(str_replace([' ', '-'], '_', $voiture['modele']));
    $modele_split = explode(' ', $voiture['modele']);
    $modele_short = strtolower(str_replace([' ', '-'], '_', $modele_split[0]));

    $prefixes = [
        $marque_clean . '_' . $modele_clean,
        $marque_clean . '_' . $modele_short
    ];

    if (!empty($voiture['image'])) {
        $dbImageBaseNameRaw = pathinfo($voiture['image'], PATHINFO_FILENAME);
        if (!in_array($dbImageBaseNameRaw, $prefixes)) $prefixes[] = $dbImageBaseNameRaw;
        $dbImageBaseName = strtolower(str_replace([' ', '-'], '_', $dbImageBaseNameRaw));
        if (!in_array($dbImageBaseName, $prefixes)) $prefixes[] = $dbImageBaseName;
    }

    $extensions = ['.webp', '.WEBP', '.jpg', '.jpeg', '.png', '.JPG', '.JPEG', '.PNG'];
    $vues = ['', '_profil', '_derriere'];

    foreach($vues as $vue) {
        foreach($prefixes as $prefix) {
            foreach($extensions as $ext) {
                $testPath = 'images/' . $prefix . $vue . $ext;
                if (file_exists($testPath)) return $testPath;
            }
        }
    }

    return 'images/default-car.webp';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SuperCar - Voitures d'occasion</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/material-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/UI_CSS/Voitures.css">
</head>
<body>

<!-- HEADER -->
<div class="header" id="mainHeader">
    <a href="index.php" class="logo" style="text-decoration:none; color:inherit; cursor:pointer;">
        <img src="images/logo.webp" alt="Logo SuperCar" class="logo-image">
        <div class="logo-text">SUPERCAR</div>
    </a>

    <!-- BOUTON HAMBURGER -->
    <button class="hamburger" id="hamburger-btn" aria-label="Menu Mobile">
        <span></span>
        <span></span>
        <span></span>
    </button>

    <div class="nav">
        <div class="nav-item"><a href="index.php">Accueil</a></div>
        <div class="nav-item"><a href="Voitures.php">Voitures</a></div>
        <div class="nav-item"><a href="service.php">Services</a></div>
        <div class="nav-item">
            <a href="<?= $est_connecte ? 'reservation.php' : 'login.php?redirect=reservation.php' ?>">Demande d'essai</a>
        </div>
        <div class="nav-item"><a href="Contact.php">Contact</a></div>

        <div class="nav-item user-info">
            <?php if ($est_connecte): ?>
                <a href="profile.php" style="display:flex;align-items:center;gap:8px;color:white;text-decoration:none;">
                    <i class="material-icons" style="font-size:24px;color:white;">account_circle</i>
                    <span class="welcome-text"><?= htmlspecialchars($prenom_affiche) ?></span>
                </a>
                <a href="logout.php" style="color:white;font-size:12px;margin-left:10px;text-decoration:none;background:#444;padding:5px 10px;border-radius:4px;">Déconnexion</a>
            <?php else: ?>
                <i class="material-icons" style="font-size:24px;color:white;">account_circle</i>
                <span class="welcome-text"><?= htmlspecialchars($prenom_affiche) ?></span>
                <a href="login.php" style="color:white;font-size:12px;text-decoration:none;">Connexion</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="slide">
    <h1 class="page-title">NOTRE COLLECTION D'OCCASION</h1>

    <div class="content">

        <!-- Avantages -->
        <div class="benefits">
            <i class="material-icons benefits-icon">verified</i>
            <div class="benefits-content">
                <h3 class="benefits-title">AVANTAGES D'ACHETER D'OCCASION CHEZ SUPERCAR</h3>
                <div class="benefits-list">
                    <div class="benefit-item"><i class="material-icons benefit-icon">check_circle</i><span>Garantie 2 ans</span></div>
                    <div class="benefit-item"><i class="material-icons benefit-icon">check_circle</i><span>Inspection 150 points</span></div>
                    <div class="benefit-item"><i class="material-icons benefit-icon">check_circle</i><span>Historique complet</span></div>
                    <div class="benefit-item"><i class="material-icons benefit-icon">check_circle</i><span>Financement</span></div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="accordion filters-section" id="filterAccordion">
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne">
                        <i class="material-icons me-2">filter_list</i> Filtrer les véhicules
                    </button>
                </h2>
                <div id="collapseOne" class="accordion-collapse collapse show" data-bs-parent="#filterAccordion">
                    <div class="accordion-body">
                        <form method="GET" action="Voitures.php">
                            <div class="row">
                                <div class="col-md-3">
                                    <label class="filter-label">Marque</label>
                                    <select class="form-select" name="marque">
                                        <option value="">Toutes</option>
                                        <?php foreach($marques as $m): ?>
                                            <option value="<?= $m ?>" <?= $marque === $m ? 'selected' : '' ?>><?= $m ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="filter-label">Année</label>
                                    <select class="form-select" name="annee">
                                        <option value="">Toutes</option>
                                        <option value="2023-2024" <?= $annee === '2023-2024' ? 'selected' : '' ?>>2023-2024</option>
                                        <option value="2021-2022" <?= $annee === '2021-2022' ? 'selected' : '' ?>>2021-2022</option>
                                        <option value="Avant 2019" <?= $annee === 'Avant 2019' ? 'selected' : '' ?>>Avant 2019</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="filter-label">Kilométrage</label>
                                    <select class="form-select" name="km">
                                        <option value="">Tous</option>
                                        <option value="Moins de 20 000 km" <?= $km === 'Moins de 20 000 km' ? 'selected' : '' ?>>- 20k km</option>
                                        <option value="Plus de 100 000 km" <?= $km === 'Plus de 100 000 km' ? 'selected' : '' ?>>+ 100k km</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="filter-label">Prix</label>
                                    <select class="form-select" name="prix">
                                        <option value="">Tous les prix</option>
                                        <option value="Moins de 1 500 000 MUR" <?= $prix === 'Moins de 1 500 000 MUR' ? 'selected' : '' ?>>- 1.5M MUR</option>
                                        <option value="Entre 1 500 000 MUR et 3 000 000 MUR" <?= $prix === 'Entre 1 500 000 MUR et 3 000 000 MUR' ? 'selected' : '' ?>>1.5M - 3M MUR</option>
                                        <option value="Plus de 3 000 000 MUR" <?= $prix === 'Plus de 3 000 000 MUR' ? 'selected' : '' ?>>+ 3M MUR</option>
                                    </select>
                                </div>
                            </div>
                            <div class="filter-buttons mt-3">
                                <button type="submit" class="btn btn-primary">Filtrer</button>
                                <a href="Voitures.php" class="btn btn-outline-secondary">Reset</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Compteur de résultats -->
        <div class="results-count mt-3">
            <strong><?= $totalRows ?></strong> véhicule(s) trouvé(s)
        </div>

        <!-- Grille de voitures -->
        <div class="car-grid">
            <?php if ($result->num_rows > 0): ?>
                <?php while($voiture = $result->fetch_assoc()): ?>
                    <?php $imgPath = getImagePath($conn, $voiture); ?>
                    <div class="car-card">
                        <img src="<?= $imgPath ?>" class="car-image" alt="<?= htmlspecialchars($voiture['marque'] . ' ' . $voiture['modele']) ?>">
                        <div class="car-info">
                            <div class="car-brand"><?= htmlspecialchars($voiture['marque']) ?></div>
                            <div class="car-model"><?= htmlspecialchars($voiture['modele']) ?></div>
                            <div class="car-price"><?= number_format($voiture['prix'], 0, ',', ' ') ?> MUR</div>
                            <div class="car-actions">
                                <a href="VoitureDetails.php?id=<?= $voiture['id_voiture'] ?>" class="btn btn-sm btn-dark w-100 mb-1">Détails</a>
                                <?php if ($est_connecte): ?>
                                    <a href="reservation.php?modele=<?= urlencode($voiture['modele']) ?>" class="btn btn-sm btn-outline-warning w-100">Essai</a>
                                <?php else: ?>
                                    <a href="login.php?redirect=reservation.php&modele=<?= urlencode($voiture['modele']) ?>" class="btn btn-sm btn-outline-warning w-100">Essai</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="mt-3">Aucun véhicule trouvé pour ces critères.</p>
            <?php endif; ?>
        </div>

        <!-- PAGINATION  -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination mt-4 d-flex justify-content-center gap-2 flex-wrap">

            <!-- Bouton Précédent  -->
            <?php if ($page > 1): ?>
                <a href="<?= $url_filtres ?>page=<?= $page - 1 ?>" class="btn btn-outline-secondary">← Précédent</a>
            <?php endif; ?>

            <!-- Numéros de page -->
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php
                    $style = ($i == $page) ? 'btn-dark' : 'btn-outline-secondary';
                ?>
                <a href="<?= $url_filtres ?>page=<?= $i ?>" class="btn <?= $style ?>"><?= $i ?></a>
            <?php endfor; ?>

            <!-- Bouton Suivant  -->
            <?php if ($page < $totalPages): ?>
                <a href="<?= $url_filtres ?>page=<?= $page + 1 ?>" class="btn btn-outline-secondary">Suivant →</a>
            <?php endif; ?>

        </div>
        <?php endif; ?>
        

    </div>
</div>

<!-- Footer global -->
<?php require_once __DIR__ . '/includes/footer_global.php'; afficher_footer_global(); ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>
