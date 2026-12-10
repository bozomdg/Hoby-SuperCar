<?php
require_once __DIR__ . '/../includes/session_config.php';
require_once '../connex.php';

// Vérifier si admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login_admin.php");
    exit();
}

// --- ACTION : SUPPRIMER UNE DEMANDE ---
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM demande_d_essai WHERE ref_demande = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: gestion_essais.php?msg=deleted");
    exit();
}

// --- AJOUT : ACTION CONFIRMER / ANNULER / TERMINER ---
if (isset($_GET['status']) && isset($_GET['ref'])) {
    $ref = intval($_GET['ref']);
    if ($_GET['status'] == 'confirm') {
        $nouveau_statut = 'Confirmé';
    } elseif ($_GET['status'] == 'cancel') {
        $nouveau_statut = 'Refusé';
    } elseif ($_GET['status'] == 'complete') {
        $nouveau_statut = 'Terminé';
    } else {
        $nouveau_statut = 'En cours';
    }
    $stmt = $conn->prepare("UPDATE demande_d_essai SET statut = ? WHERE ref_demande = ?");
    $stmt->bind_param("si", $nouveau_statut, $ref);
    $stmt->execute();
    header("Location: gestion_essais.php?msg=updated");
    exit();
}

// --- AUTO-UPDATE : ESSAIS PASSÉS ---
// Tous les essais "Confirmé" dont la date et l'heure sont passées deviennent "Terminé"
$conn->query("UPDATE demande_d_essai 
              SET statut = 'Terminé' 
              WHERE statut = 'Confirmé' 
                AND CONCAT(date_souhaite, ' ', heure) < NOW()");

// --- FILTRE STATUT ---
// Liste blanche : seuls les statuts réellement connus sont acceptés,
// et la valeur part dans la requête en tant que paramètre préparé.
$statuts_valides = ['En cours', 'Confirmé', 'Terminé', 'Refusé'];
$filter_statut = (isset($_GET['filter_statut']) && in_array($_GET['filter_statut'], $statuts_valides, true))
    ? $_GET['filter_statut'] : '';

$where_clause = "";
$types_f = "";
$params_f = [];
if (!empty($filter_statut)) {
    if ($filter_statut === 'En cours') {
        $where_clause = " WHERE (d.statut = ? OR d.statut = 'En attente' OR d.statut IS NULL OR d.statut = '') ";
    } else {
        $where_clause = " WHERE d.statut = ? ";
    }
    $types_f = "s";
    $params_f[] = $filter_statut;
}

// --- CHARGEMENT DES DEMANDES ---
// AJOUT : sélection du champ 'statut'
$sql = "SELECT d.*, d.statut,
                u.nom, u.prenom, u.email,
                (SELECT l.role FROM login l WHERE l.email = u.email LIMIT 1) AS role,
                v.marque, v.modele, v.image 
        FROM demande_d_essai d
        LEFT JOIN utilisateurs u ON d.id_user = u.id_user
        LEFT JOIN voitures v ON d.id_voiture = v.id_voiture
        $where_clause
        ORDER BY d.ref_demande DESC"; 

if ($types_f !== '') {
    $essais_stmt = $conn->prepare($sql);
    $essais_stmt->bind_param($types_f, ...$params_f);
    $essais_stmt->execute();
    $essais = $essais_stmt->get_result();
} else {
    $essais = $conn->query($sql);
}

if (!$essais) {
    die("Erreur SQL : " . $conn->error);
}

// --- FONCTION POUR TROUVER L'IMAGE D'UNE VOITURE (pour les essais) ---
function getEssaiImagePath($row) {
    // 1. Si la BDD a un nom d'image valide
    if (!empty($row['image'])) {
        $chemin = '../images/' . $row['image'];
        if (file_exists($chemin)) {
            return $chemin;
        }
    }

    // 2. Construire des noms possibles
    if (!empty($row['marque']) && !empty($row['modele'])) {
        $marque = strtolower(str_replace([' ', '-'], '_', $row['marque']));
        $modele = strtolower(str_replace([' ', '-'], '_', $row['modele']));
        $premier_mot = explode('_', $modele)[0];

        $noms = [];
        $noms[] = $marque . '_' . $modele;
        $noms[] = $marque . '_' . $premier_mot;
        $noms[] = $row['marque'] . ' ' . $row['modele'];

        if (!empty($row['image'])) {
            $noms[] = pathinfo($row['image'], PATHINFO_FILENAME);
        }

        $extensions = ['webp', 'WEBP', 'jpg', 'jpeg', 'png', 'JPG', 'JPEG', 'PNG'];
        $vues = ['', '_profil', '_derriere'];

        foreach ($noms as $nom) {
            foreach ($vues as $vue) {
                foreach ($extensions as $ext) {
                    $chemin = '../images/' . $nom . $vue . '.' . $ext;
                    if (file_exists($chemin)) {
                        return $chemin;
                    }
                }
            }
        }
    }

    return '../images/default-car.webp';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SuperCAR | Gestion Essais</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/material-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/ADMIN CSS/gestion_essais.css">
    <link rel="stylesheet" href="../assets/css/ADMIN CSS/admin-responsive.css">
</head>
<body>

    
    <!-- Burger mobile (CSS pur via checkbox, motif identique sur toutes les pages) -->
    <input type="checkbox" id="nav-toggle" class="nav-toggle-checkbox" hidden>
    <label for="nav-toggle" class="nav-toggle-btn" aria-label="Ouvrir le menu de navigation"><i class="material-icons">menu</i></label>

    <div class="sidebar">
        <div class="sidebar-header">
            <img src="../images/logo.webp" alt="Logo">
            <div class="brand">Super<span>Car</span></div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section-label">Menu</div>
            <a href="index_admin.php"><i class="material-icons">dashboard</i> Pannel admin</a>
            <a href="statistiques.php"><i class="material-icons">analytics</i> Statistiques</a>
            <a href="gestion_index.php"><i class="material-icons">home</i> Accueil</a>
            <a href="gestion_voiture.php"><i class="material-icons">inventory</i> Véhicules</a>
            <a href="gestion_contacts.php"><i class="material-icons">message</i> Contacts</a>
            <a href="gestion_service.php"><i class="material-icons">build</i> Services</a>
            <a href="gestion_essais.php" class="active"><i class="material-icons">event</i> Essais</a>
            <a href="journal.php"><i class="material-icons">history</i> Journal</a>
             <div class="nav-section-label">Site</div>
            <a href="../index.php" target="_blank"><i class="material-icons">open_in_new</i> Voir le site</a>
        </nav>
        <div class="sidebar-footer">
            <a href="logout.php"><i class="material-icons">logout</i> Déconnexion</a>
        </div>
    </div>

    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">Planning des essais</h1>
            <span class="count-pill"><?= $essais->num_rows ?> demande(s)</span>
        </div>

        <?php if(isset($_GET['msg'])): ?>
            <div class="alert-success-custom">
                <i class="material-icons" style="font-size:18px;">check_circle</i>
                <?= $_GET['msg'] == 'deleted' ? 'Demande supprimée.' : 'Statut mis à jour.' ?>
            </div>
        <?php endif; ?>

        <!-- FILTRES -->
        <div class="mb-4 d-flex gap-2 flex-wrap">
            <a href="gestion_essais.php" class="filter-btn <?= empty($filter_statut) ? 'active' : '' ?>">Tous</a>
            <a href="gestion_essais.php?filter_statut=En cours" class="filter-btn <?= $filter_statut === 'En cours' ? 'active' : '' ?>">En cours</a>
            <a href="gestion_essais.php?filter_statut=Confirmé" class="filter-btn <?= $filter_statut === 'Confirmé' ? 'active' : '' ?>">Confirmé</a>
            <a href="gestion_essais.php?filter_statut=Terminé" class="filter-btn <?= $filter_statut === 'Terminé' ? 'active' : '' ?>">Terminé</a>
            <a href="gestion_essais.php?filter_statut=Refusé" class="filter-btn <?= $filter_statut === 'Refusé' ? 'active' : '' ?>">Refusé</a>
        </div>

        <div class="table-card">
            <?php if($essais->num_rows > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Client</th>
                            <th>Véhicule</th>
                            <th>Date / Heure</th>
                            <th>Statut</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $essais->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="client-name">
                                    <?= htmlspecialchars($row['prenom'] . ' ' . $row['nom']) ?>
                                    <?php if(!empty($row['role'])): ?>
                                        <span class="badge bg-primary ms-1" style="font-size: 0.6rem; vertical-align: middle;"><?= strtoupper($row['role']) ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary ms-1" style="font-size: 0.6rem; vertical-align: middle;">INVITÉ</span>
                                    <?php endif; ?>
                                </div>
                                <div class="client-email"><?= htmlspecialchars($row['email']) ?></div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <img src="<?= getEssaiImagePath($row) ?>" class="car-thumb" onerror="this.onerror=null; this.src='../images/default-car.webp'">
                                    <div>
                                        <div class="car-name"><?= htmlspecialchars($row['modele_souhaite']) ?></div>
                                        <div class="car-brand"><?= htmlspecialchars($row['marque']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="date-chip">
                                    <i class="material-icons">calendar_today</i>
                                    <?= date('d/m/Y', strtotime($row['date_souhaite'])) ?>
                                </span>
                                <div class="time-text mt-1 ms-1"><?= htmlspecialchars($row['heure']) ?></div>
                            </td>
                            <td>
                                <?php 
                                    $s = $row['statut'] ?? 'En cours';
                                    $badge_class = 'bg-waiting';
                                    if($s == 'Confirmé') $badge_class = 'bg-confirmed';
                                    if($s == 'Refusé') $badge_class = 'bg-cancelled';
                                    if($s == 'Terminé') $badge_class = 'bg-completed';
                                ?>
                                <span class="status-badge <?= $badge_class ?>"><?= $s ?></span>
                            </td>
                            <td class="text-center">
                                <a href="?status=confirm&ref=<?= $row['ref_demande'] ?>" class="btn-action success" title="Confirmer">
                                    <i class="material-icons">check</i>
                                </a>
                                <a href="?status=complete&ref=<?= $row['ref_demande'] ?>" class="btn-action complete" title="Terminer">
                                    <i class="material-icons">done_all</i>
                                </a>
                                <a href="?status=cancel&ref=<?= $row['ref_demande'] ?>" class="btn-action danger" title="Refuser">
                                    <i class="material-icons">close</i>
                                </a>
                                <a href="?delete=<?= $row['ref_demande'] ?>" class="btn-action danger" title="Supprimer" onclick="return confirm('Confirmer la suppression ?')">
                                    <i class="material-icons">delete</i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="material-icons">event_busy</i>
                    <p>Aucune demande d'essai trouvée.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

</body>
</html>