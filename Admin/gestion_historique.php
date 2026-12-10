<?php
require_once __DIR__ . '/../includes/session_config.php';
require_once '../connex.php'; 

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login_admin.php"); 
    exit();
}

$id_voiture = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Récupérer infos voiture pour l'affichage
$voiture_stmt = $conn->prepare("SELECT marque, modele FROM voitures WHERE id_voiture = ?");
$voiture_stmt->bind_param("i", $id_voiture);
$voiture_stmt->execute();
$voiture = $voiture_stmt->get_result()->fetch_assoc();
$voiture_stmt->close();
if (!$voiture) { 
    header("Location: gestion_voiture.php"); 
    exit(); 
}

// Ajout d'un service
if (isset($_POST['add_service'])) {
    $date = $_POST['date_service'] ?? '';
    $titre = $_POST['titre'] ?? '';
    $details = $_POST['details'] ?? '';
    $stmt = $conn->prepare("INSERT INTO historique_maintenance (id_voiture, date_service, titre, details) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $id_voiture, $date, $titre, $details);
    $stmt->execute();
    $stmt->close();
    header("Location: gestion_historique.php?id=$id_voiture");
    exit();
}

// Suppression
if (isset($_GET['delete_h'])) {
    $hid = intval($_GET['delete_h']);
    $stmt = $conn->prepare("DELETE FROM historique_maintenance WHERE id_historique = ?");
    $stmt->bind_param("i", $hid);
    $stmt->execute();
    $stmt->close();
    header("Location: gestion_historique.php?id=$id_voiture");
    exit();
}

$historique_stmt = $conn->prepare("SELECT * FROM historique_maintenance WHERE id_voiture = ? ORDER BY date_service DESC");
$historique_stmt->bind_param("i", $id_voiture);
$historique_stmt->execute();
$historique = $historique_stmt->get_result();
$historique_stmt->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
<title>Historique - <?= htmlspecialchars($voiture['marque']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/material-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/ADMIN CSS/gestion_historique.css">
    <link rel="stylesheet" href="../assets/css/ADMIN CSS/admin-responsive.css">
</head>
<body>

<!-- SIDEBAR -->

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
        <a href="gestion_voiture.php" class="active"><i class="material-icons">inventory</i> Véhicules</a>
        <a href="gestion_contacts.php"><i class="material-icons">message</i> Contacts</a>
        <a href="gestion_service.php"><i class="material-icons">build</i> Services</a>
        <a href="gestion_essais.php"><i class="material-icons">event</i> Essais</a>
        <a href="journal.php"><i class="material-icons">history</i> Journal</a>
        <div class="nav-section-label">Site</div>
        <a href="../index.php" target="_blank"><i class="material-icons">open_in_new</i> Voir le site</a>
    </nav>
    <div class="sidebar-footer">
        <a href="logout.php"><i class="material-icons">logout</i> Déconnexion</a>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="main-content">
    <div class="page-header">
        <h1 class="page-title"> Historique : <?= htmlspecialchars($voiture['marque'] . ' ' . $voiture['modele']) ?></h1>
        <a href="gestion_voiture.php" class="btn-back"><i class="material-icons">arrow_back</i> Retour</a>
    </div>

    <!-- Formulaire d'ajout -->
    <div class="card-custom">
        <form method="POST" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Date</label>
                <input type="date" name="date_service" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Type d'intervention</label>
                <input type="text" name="titre" class="form-control" placeholder="ex: Vidange, Pneus, Freinage" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Détails</label>
                <input type="text" name="details" class="form-control" placeholder="ex: Huile 5W30 + filtre, 4 pneus Michelin">
            </div>
            <div class="col-md-2">
                <button type="submit" name="add_service" class="btn-save w-100">Ajouter</button>
            </div>
        </form>
    </div>

    <!-- Liste Historique -->
    <div class="card-custom" style="padding: 20px;">
        <?php if($historique->num_rows > 0): ?>
            <?php while($h = $historique->fetch_assoc()): ?>
            <div class="history-item">
                <div class="history-info">
                    <div class="history-icon"><i class="material-icons">build</i></div>
                    <div class="history-details">
                        <h4><?= htmlspecialchars($h['titre']) ?></h4>
                        <p><?= htmlspecialchars($h['details'] ?: 'Aucun détail renseigné') ?></p>
                    </div>
                </div>
                <div class="history-meta">
                    <div class="history-date"><i class="material-icons">event</i> <?= date('d/m/Y', strtotime($h['date_service'])) ?></div>
                    <a href="?delete_h=<?= $h['id_historique'] ?>&id=<?= $id_voiture ?>" class="btn-delete-h" onclick="return confirm('Supprimer cette entrée ?')"><i class="material-icons" style="font-size:18px;">delete</i></a>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="material-icons">history</i>
                <p>Aucun entretien enregistré pour ce véhicule.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>