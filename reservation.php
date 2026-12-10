<?php
// 1. DÉMARRAGE DE LA SESSION & CONNEXION BDD
require_once __DIR__ . '/includes/session_config.php';
require_once __DIR__ . '/connex.php';

// 2. VÉRIFICATION DE L'ÉTAT DE CONNEXION
$est_connecte = isset($_SESSION['connected']) && $_SESSION['connected'] === true;
$prenom_affiche = $est_connecte ? $_SESSION['prenom'] : "Visiteur";

/* --- RÉCUPÉRATION DES CRÉNEAUX DÉJÀ CONFIRMÉS --- */
$indisponibles = [];
$checkStmt = $pdo->query("SELECT date_souhaite, heure, modele_souhaite FROM demande_d_essai WHERE statut = 'Confirmé'");
while($row = $checkStmt->fetch(PDO::FETCH_ASSOC)) {
    $h = date("H:i", strtotime($row['heure']));
    $indisponibles[] = $row['modele_souhaite'] . '|' . $row['date_souhaite'] . '|' . $h;
}
$json_indisponibles = json_encode($indisponibles);

/* --- TRAITEMENT DU FORMULAIRE --- */
$message_status = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    if (!$est_connecte) {
        $message_status = "not_logged_in";
    } else {
        // Nettoyage des données
        $prenom = trim($_POST['firstName'] ?? '');
        $nom = trim($_POST['lastName'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $modele_nom = trim($_POST['carModel'] ?? '');
        $date_souhaite = trim($_POST['date'] ?? '');
        $heure_souhaite = trim($_POST['time'] ?? '');
        
        try {
            /* --- MODIFICATION : VÉRIFICATION SÉCURITÉ CÔTÉ SERVEUR --- */
            $stmtVerif = $pdo->prepare("SELECT COUNT(*) FROM demande_d_essai WHERE date_souhaite = ? AND heure = ? AND modele_souhaite = ? AND statut = 'Confirmé'");
            $stmtVerif->execute([$date_souhaite, $heure_souhaite, $modele_nom]);
            
            if ($stmtVerif->fetchColumn() > 0) {
                $message_status = "already_taken";
            } else {
               
                $id_user = $_SESSION['user_id'] ?? ($_SESSION['id_user'] ?? null);
                
                if (!$id_user) {
                    // Secours : chercher l'ID par l'email si la session ne contient que le prénom
                    $stmtUser = $pdo->prepare("SELECT id_user FROM utilisateurs WHERE email = ?");
                    $stmtUser->execute([$email]);
                    $user_found = $stmtUser->fetch();
                    $id_user = $user_found ? $user_found['id_user'] : null;
                }
                
                // Trouver l'ID de la voiture
                $stmtCar = $pdo->prepare("SELECT id_voiture FROM voitures WHERE modele = ? LIMIT 1");
                $stmtCar->execute([$modele_nom]);
                $voiture = $stmtCar->fetch();
                $id_voiture = $voiture ? $voiture['id_voiture'] : null;
                
                if ($id_voiture && $id_user) {
                    $sql = "INSERT INTO demande_d_essai (date_souhaite, modele_souhaite, heure, id_user, id_voiture, statut, date_demande)
                            VALUES (?, ?, ?, ?, ?, 'En cours', CURDATE())";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$date_souhaite, $modele_nom, $heure_souhaite, $id_user, $id_voiture]);
                    $message_status = "success";
                } else {
                    $message_status = "car_not_found";
                }
            }
        } catch (Exception $e) {
            $message_status = "error";
            error_log("Erreur reservation.php : " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SuperCar - Demande d'essai</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/material-icons.css" rel="stylesheet">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/UI_CSS/reservation.css">
</head>
<body>

<div class="header" id="mainHeader">
    <a href="index.php" class="logo" style="text-decoration:none; color:inherit; cursor:pointer;">
        <img src="images/logo.webp" alt="Logo SuperCar" class="logo-image">
        <div class="logo-text">SUPERCAR</div>
    </a>
    
    <!-- Bouton Burger (Classe harmonisée avec .hamburger) -->
    <button class="hamburger" id="mobile-menu" aria-label="Menu">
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
            <?php if ($est_connecte): ?>
            <a href="profile.php" style="display: flex; align-items: center; gap: 8px; color: white; text-decoration: none;">
                <i class="material-icons" style="font-size: 24px;">account_circle</i>
                <span class="welcome-text"><?= htmlspecialchars($prenom_affiche) ?></span>
            </a>
             <a href="logout.php" style="color: white; font-size: 12px; margin-left: 10px; text-decoration: none; background: #444; padding: 5px 10px; border-radius: 4px;">Déconnexion</a>
            <?php else: ?>
            <i class="material-icons" style="font-size: 24px;">account_circle</i>
            <span class="welcome-text"><?= htmlspecialchars($prenom_affiche) ?></span>
            <a href="login.php" class="login-link" style="color: white; text-decoration: none; margin-left: 5px;">Connexion</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="slide">
    <h1 class="page-title text-center my-4">RÉSERVEZ VOTRE ESSAI D'OCCASION</h1>
    
    <div class="content container mb-5">
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="hero-card position-relative overflow-hidden rounded shadow mb-4">
                    <img src="https://sfile.chatglm.cn/images-ppt/743d3d99c804.jpg" alt="Test de conduite" class="hero-image w-100" style="height: 250px; object-fit: cover;">
                    <div class="hero-overlay position-absolute top-0 start-0 w-100 h-100 d-flex align-items: center; p-4" style="background: rgba(0,0,0,0.5);">
                        <div class="hero-content text-white">
                            <h2 class="hero-title fs-4">TESTEZ NOS VOITURES D'OCCASION</h2>
                            <p class="hero-subtitle mb-0">Essayez le véhicule de vos rêves dans nos 4 entrepôts</p>
                        </div>
                    </div>
                </div>
                
                <div class="benefits-card p-4 bg-white rounded shadow">
                    <h3 class="benefits-title fs-5 mb-3 d-flex align-items-center gap-2">
                        <i class="material-icons benefits-icon text-primary">verified</i> POURQUOI SUPERCAR?
                    </h3>
                    <div class="benefit-item d-flex align-items-center gap-2 mb-2">
                        <i class="material-icons benefit-check text-success">check_circle</i> 
                        <span>Véhicules inspectés 150 points</span>
                    </div>
                    <div class="benefit-item d-flex align-items-center gap-2 mb-2">
                        <i class="material-icons benefit-check text-success">check_circle</i> 
                        <span>Essai de 30 minutes minimum</span>
                    </div>
                    <div class="benefit-item d-flex align-items-center gap-2">
                        <i class="material-icons benefit-check text-success">check_circle</i> 
                        <span>Garantie 2 ans incluse</span>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6">
                <div class="form-section p-4 bg-white rounded shadow">
                    <h2 class="form-title fs-4 mb-3">FORMULAIRE DE RÉSERVATION</h2>
                    
                    <?php if($message_status == "success"): ?>
                    <div class="alert alert-success mt-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div>
                            <i class="material-icons align-middle me-1">check_circle</i> Réservation enregistrée avec succès !
                        </div>
                        <a href="profile.php" class="btn btn-sm btn-outline-success">Consulter mes demandes &rarr;</a>
                    </div>
                    <?php elseif($message_status == "already_taken"): ?>
                    <div class="alert alert-danger mt-3 mb-3">
                        <i class="material-icons align-middle">error</i> Ce créneau est déjà réservé pour ce modèle.
                    </div>
                    <?php elseif($message_status == "not_logged_in"): ?>
                    <div class="alert alert-danger mt-3 mb-3">
                        <i class="material-icons align-middle">lock</i> <strong>Accès refusé :</strong> Vous devez être <b>connecté</b> pour réserver.
                        <a href="login.php" class="alert-link">Se connecter ici</a>.
                    </div>
                    <?php elseif($message_status == "error"): ?>
                    <div class="alert alert-danger mt-3 mb-3">Une erreur technique est survenue.</div>
                    <?php elseif($message_status == "car_not_found"): ?>
                    <div class="alert alert-warning mt-3 mb-3">Le modèle sélectionné n'est pas disponible.</div>
                    <?php endif; ?>
                    
                    <form id="reservationForm" method="POST">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="firstName" class="form-label">Prénom</label>
                                <input type="text" name="firstName" class="form-control" id="firstName"
                                       placeholder="Jean"
                                       value="<?= $est_connecte ? htmlspecialchars($_SESSION['prenom'] ?? '') : '' ?>"
                                       required>
                            </div>
                            <div class="col-md-6">
                                <label for="lastName" class="form-label">Nom</label>
                                <input type="text" name="lastName" class="form-control" id="lastName"
                                       placeholder="Dupont"
                                       value="<?= $est_connecte ? htmlspecialchars($_SESSION['nom'] ?? '') : '' ?>"
                                       required>
                            </div>
                        </div>
                       
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" id="email"
                                   placeholder="jean.dupont@email.com"
                                   value="<?= $est_connecte ? htmlspecialchars($_SESSION['email'] ?? '') : '' ?>"
                                   required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="carModel" class="form-label">Modèle d'occasion souhaité</label>
                            <select class="form-select" name="carModel" id="carModel" required onchange="verifierDispo()">
                                <option value="" selected disabled>Sélectionnez un modèle</option>
                                <?php
                                $stmtCars = $pdo->query("SELECT modele FROM voitures ORDER BY modele ASC");
                                while($car = $stmtCars->fetch()) {
                                    echo "<option value=\"".htmlspecialchars($car['modele'])."\">".htmlspecialchars($car['modele'])."</option>";
                                }
                                ?>
                            </select>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="date" class="form-label">Date souhaitée</label>
                                <input type="date" name="date" class="form-control" id="date" required onchange="verifierDispo()">
                            </div>
                            <div class="col-md-6">
                                <label for="time" class="form-label">Heure souhaitée</label>
                                <select class="form-select" name="time" id="time" required onchange="verifierDispo()">
                                    <option value="" selected disabled>Sélectionnez une heure</option>
                                    <option>09:00</option>
                                    <option>10:00</option>
                                    <option>11:00</option>
                                    <option>14:00</option>
                                    <option>15:00</option>
                                    <option>16:00</option>
                                    <option>17:00</option>
                                </select>
                            </div>
                        </div>

                        <div id="js-error" class="text-danger small mb-3" style="display:none; font-weight: bold;"></div>
                        
                        <div class="mb-3 form-check">
                            <p> LA RESERVATION DOIT ETRE FAITE 24H EN AVANT</p>
                            <input type="checkbox" class="form-check-input" id="terms" required>
                            <label class="form-check-label" for="terms">J'accepte les conditions générales</label>
                        </div>
                        
                        <button type="submit" id="submitBtn" class="btn btn-primary w-100">Réserver mon essai</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
   <?php require_once __DIR__ . '/includes/footer_global.php'; afficher_footer_global('mt-auto'); ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Récupération des créneaux depuis PHP
const slotsPris = <?= $json_indisponibles ?>;

function verifierDispo() {
    const model = document.getElementById('carModel').value;
    const date = document.getElementById('date').value;
    const time = document.getElementById('time').value;
    const errorDiv = document.getElementById('js-error');
    const btn = document.getElementById('submitBtn');

    if(model && date && time) {
        const cle = model + '|' + date + '|' + time;
        if(slotsPris.includes(cle)) {
            errorDiv.innerText = "Désolé, ce véhicule est déjà réservé à ce créneau.";
            errorDiv.style.display = "block";
            btn.disabled = true;
            btn.style.opacity = "0.5";
        } else {
            errorDiv.style.display = "none";
            btn.disabled = false;
            btn.style.opacity = "1";
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Bloquer les dates passées
    const dateInput = document.getElementById('date');
    const today = new Date();
    today.setDate(today.getDate() + 1);
    dateInput.min = today.toISOString().split('T')[0];
    
    // Récupérer le modèle via l'URL si besoin
    const urlParams = new URLSearchParams(window.location.search);
    const modele = urlParams.get('modele');
    if (modele) {
        const select = document.getElementById('carModel');
        for (let i = 0; i < select.options.length; i++) {
            if (select.options[i].value === modele) {
                select.selectedIndex = i;
                break;
            }
        }
    }
});
</script>

</body>
</html>
