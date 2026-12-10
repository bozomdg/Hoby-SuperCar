<?php
require_once __DIR__ . '/../includes/session_config.php';
require_once '../connex.php';
require_once __DIR__ . '/../includes/image_helper.php';
// Vérifier si admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login_admin.php");
    exit();
}

// --- ACTION : AJOUTER UN SERVICE ---
if (isset($_POST['add_service'])) {
    $type = $_POST['type'] ?? '';
    $description = $_POST['description'] ?? '';
    $points_cles = $_POST['points_cles'] ?? '';
    $image_name = "service-inspection.webp"; 
    
    if (!empty($_FILES['image_service']['name'])) {
        $safeFileName = pathinfo(str_replace(' ', '_', $_FILES['image_service']['name']), PATHINFO_FILENAME);
        $image_name_base = time() . "_" . $safeFileName;
        $webp_name = uploadAndConvertToWebP($_FILES['image_service']['tmp_name'], "../images/" . $image_name_base);
        if ($webp_name) {
            $image_name = $webp_name;
        } else {
            $image_name = time() . "_" . $_FILES['image_service']['name'];
            move_uploaded_file($_FILES['image_service']['tmp_name'], "../images/" . $image_name);
        }
    }
    
    $stmt = $conn->prepare("INSERT INTO service (type, description, points_cles, image_service) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $type, $description, $points_cles, $image_name);
    $stmt->execute();
    $stmt->close();
    header("Location: gestion_service.php?msg=added");
    exit();
}

// --- ACTION : METTRE À JOUR UN SERVICE ---
if (isset($_POST['update_service'])) {
    $id = intval($_POST['ref_service']);
    $type = $_POST['type'] ?? '';
    $description = $_POST['description'] ?? '';
    $points_cles = $_POST['points_cles'] ?? '';
    
    if (!empty($_FILES['image_service']['name'])) {
        $safeFileName = pathinfo(str_replace(' ', '_', $_FILES['image_service']['name']), PATHINFO_FILENAME);
        $image_name_base = time() . "_" . $safeFileName;
        $webp_name = uploadAndConvertToWebP($_FILES['image_service']['tmp_name'], "../images/" . $image_name_base);
        if ($webp_name) {
            $image_name = $webp_name;
        } else {
            $image_name = time() . "_" . $_FILES['image_service']['name'];
            move_uploaded_file($_FILES['image_service']['tmp_name'], "../images/" . $image_name);
        }
        $stmt = $conn->prepare("UPDATE service SET type=?, description=?, points_cles=?, image_service=? WHERE ref_service=?");
        $stmt->bind_param("ssssi", $type, $description, $points_cles, $image_name, $id);
    } else {
        $stmt = $conn->prepare("UPDATE service SET type=?, description=?, points_cles=? WHERE ref_service=?");
        $stmt->bind_param("sssi", $type, $description, $points_cles, $id);
    }
    $stmt->execute();
    $stmt->close();
    header("Location: gestion_service.php?msg=updated");
    exit();
}

// --- ACTION : SUPPRIMER UN SERVICE ---
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM service WHERE ref_service = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: gestion_service.php?msg=deleted");
    exit();
}

// --- CHARGEMENT DES SERVICES ---
$sql = "SELECT * FROM service ORDER BY ref_service DESC";
$services = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SuperCAR | Gestion Services</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/material-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/ADMIN CSS/gestion_service.css">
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
            <a href="gestion_service.php" class="active"><i class="material-icons">build</i> Services</a>
            <a href="gestion_essais.php"><i class="material-icons">event</i> Essais</a>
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
            <h1 class="page-title">Configuration des services</h1>
            <button class="btn-add-service" type="button" data-bs-toggle="collapse" data-bs-target="#addServiceForm">
                <i class="material-icons">add</i> Nouveau service
            </button>
        </div>

        <?php if(isset($_GET['msg'])): ?>
        <div class="alert-success-custom">
            <i class="material-icons" style="font-size:18px;">check_circle</i>
            Opération réussie.
        </div>
        <?php endif; ?>

        <div class="collapse mb-4" id="addServiceForm">
            <div class="add-form-card">
                <div class="form-card-title"><i class="material-icons">add_circle</i> Nouveau service</div>
                <form action="gestion_service.php" method="POST" enctype="multipart/form-data">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Titre du service</label>
                            <input type="text" name="type" class="form-control" placeholder="ex: Peinture" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Points clés (virgule)</label>
                            <input type="text" name="points_cles" class="form-control" placeholder="ex: Qualité, Rapide">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Image</label>
                            <input type="file" name="image_service" class="form-control">
                        </div>
                    </div>
                    <div class="col-12 mt-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2" required></textarea>
                    </div>
                    <div class="col-12 mt-4">
                        <button type="submit" name="add_service" class="btn-save">
                            <i class="material-icons" style="font-size:15px;">add</i>
                            Créer le service
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <?php if($services && $services->num_rows > 0): ?>
        <?php while($s = $services->fetch_assoc()): ?>
        <div class="service-row">
            <button type="button" class="btn-delete-service" title="Supprimer" onclick="if(confirm('Supprimer ce service ?')) window.location.href='?delete=<?= $s['ref_service'] ?>'">
                <i class="material-icons">delete</i>
            </button>
            
            <form action="gestion_service.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="ref_service" value="<?= $s['ref_service'] ?>">
                <div class="row g-3 align-items-end">
                    <div class="col-auto">
                        <img src="../images/<?= htmlspecialchars($s['image_service']) ?>"
                             class="service-img"
                             onerror="this.src='../images/service-inspection.webp'">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Titre du service</label>
                        <input type="text" name="type" class="form-control" value="<?= htmlspecialchars($s['type']) ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Points clés</label>
                        <input type="text" name="points_cles" class="form-control" value="<?= htmlspecialchars($s['points_cles']) ?>" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Changer l'image</label>
                        <input type="file" name="image_service" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" name="update_service" class="btn-save w-100">
                            <i class="material-icons" style="font-size:15px;">save</i>
                            Modifier
                        </button>
                    </div>
                </div>
                <div class="row g-3 mt-1">
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2" required><?= htmlspecialchars($s['description']) ?></textarea>
                    </div>
                </div>
            </form>
        </div>
        <?php endwhile; ?>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>