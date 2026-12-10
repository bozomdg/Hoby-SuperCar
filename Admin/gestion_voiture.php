<?php
require_once __DIR__ . '/../includes/session_config.php';
require_once '../connex.php';
require_once __DIR__ . '/../includes/image_helper.php';
// Vérifier si l'utilisateur est admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login_admin.php");
    exit();
}
// --- 1. LOGIQUE DE TRAITEMENT (Insertion et Modification)
if (isset($_POST['save_voiture'])) {
    $id = $_POST['id_voiture'];
    $marque = strtoupper($_POST['marque']);
    $modele = $_POST['modele'];
    $annee = intval($_POST['annee']);
    $km = intval($_POST['nbr_km']);
    $prix = floatval($_POST['prix']);
    $nb_place = intval($_POST['nb_place']);
    $status = $_POST['status'] ?? '';
    $transmission = $_POST['transmission'] ?? '';
    $motorisation = $_POST['motorisation'] ?? '';
    $climatisation = $_POST['climatisation'] ?? '';
    $securite = $_POST['securite'] ?? '';
    $image_name = $_POST['current_image'] ?? 'default-car.webp';
    $oldBaseNameForViews = pathinfo($image_name, PATHINFO_FILENAME);
    $oldBaseNameForViews = preg_replace('/(_profil|_derriere|_moteur|_interieur|_devant)$/', '', $oldBaseNameForViews);

    if (!empty($_FILES['image']['name'])) {
        $safeFileName = pathinfo(str_replace(' ', '_', $_FILES['image']['name']), PATHINFO_FILENAME);
        $image_name_base = time() . '_' . $safeFileName;
        $webp_name = uploadAndConvertToWebP($_FILES['image']['tmp_name'], "../images/" . $image_name_base);
        if ($webp_name) {
            $image_name = $webp_name;
        } else {
            $image_name = time() . '_' . str_replace(' ', '_', $_FILES['image']['name']);
            move_uploaded_file($_FILES['image']['tmp_name'], "../images/" . $image_name);
        }
    }

    // --- UPLOAD DES VUES SUPPLÉMENTAIRES ---
    $baseNameForViews = pathinfo($image_name, PATHINFO_FILENAME);
    $baseNameForViews = preg_replace('/(_profil|_derriere|_moteur|_interieur|_devant)$/', '', $baseNameForViews);

    // Si l'image principale a changé, on renomme les anciennes vues pour qu'elles ne soient pas perdues
    if ($oldBaseNameForViews !== $baseNameForViews && $oldBaseNameForViews !== 'default-car' && $oldBaseNameForViews !== '') {
        $vues_supp = ['derriere', 'moteur', 'interieur'];
        $exts = ['webp', 'WEBP', 'jpg', 'jpeg', 'png', 'JPG', 'JPEG', 'PNG'];
        foreach ($vues_supp as $v) {
            foreach ($exts as $e) {
                $old_f = "../images/" . $oldBaseNameForViews . '_' . $v . '.' . $e;
                $new_f = "../images/" . $baseNameForViews . '_' . $v . '.' . $e;
                if (file_exists($old_f)) {
                    rename($old_f, $new_f);
                }
            }
        }
    }
    $vues_supplementaires = ['derriere', 'moteur', 'interieur'];
    foreach ($vues_supplementaires as $vue) {
        $inputField = 'image_' . $vue;
        if (!empty($_FILES[$inputField]['name'])) {
            // Supprimer toutes les anciennes images pour cette vue (avec d'autres extensions potentiellement)
            $extensions_to_delete = ['webp', 'WEBP', 'jpg', 'jpeg', 'png', 'JPG', 'JPEG', 'PNG'];
            foreach ($extensions_to_delete as $ext_del) {
                $old_file = "../images/" . $baseNameForViews . '_' . $vue . '.' . $ext_del;
                if (file_exists($old_file)) {
                    unlink($old_file);
                }
            }

            $baseName = $baseNameForViews . '_' . $vue;
            $webp_name = uploadAndConvertToWebP($_FILES[$inputField]['tmp_name'], "../images/" . $baseName);
            if (!$webp_name) {
                $ext = pathinfo($_FILES[$inputField]['name'], PATHINFO_EXTENSION);
                $newFileName = $baseName . '.' . strtolower($ext);
                move_uploaded_file($_FILES[$inputField]['tmp_name'], "../images/" . $newFileName);
            }
        }
    }
    if (!empty($id)) {
        $id = intval($id);
        $stmt = $conn->prepare("UPDATE voitures SET marque=?, modele=?, annee=?, nbr_km=?, prix=?, nb_place=?, status=?, image=?, transmission=?, motorisation=?, climatisation=?, securite=? WHERE id_voiture=?");
        $stmt->bind_param("ss" . "ii" . "d" . "i" . "ssssss" . "i", $marque, $modele, $annee, $km, $prix, $nb_place, $status, $image_name, $transmission, $motorisation, $climatisation, $securite, $id);
    } else {
        $stmt = $conn->prepare("INSERT INTO voitures (marque, modele, annee, nbr_km, prix, nb_place, status, image, transmission, motorisation, climatisation, securite) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ss" . "ii" . "d" . "i" . "ssssss", $marque, $modele, $annee, $km, $prix, $nb_place, $status, $image_name, $transmission, $motorisation, $climatisation, $securite);
    }
    if($stmt->execute()) {
        header("Location: gestion_voiture.php?msg=success");
        exit();
    }
}
// --- 2. LOGIQUE DE SUPPRESSION ---
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM voitures WHERE id_voiture = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: gestion_voiture.php?msg=deleted");
    exit();
}
// --- 3. RÉCUPÉRATION POUR ÉDITION ---
$edit_mode = false;
$v = ['id_voiture' => '', 'marque' => '', 'modele' => '', 'annee' => '', 'nbr_km' => '', 'prix' => '', 'nb_place' => '5', 'status' => 'disponible', 'image' => '', 'transmission' => '', 'motorisation' => '', 'climatisation' => '', 'securite' => ''];
if (isset($_GET['edit'])) {
    $edit_mode = true;
    $id_edit = intval($_GET['edit']);
    $res_stmt = $conn->prepare("SELECT * FROM voitures WHERE id_voiture = ?");
    $res_stmt->bind_param("i", $id_edit);
    $res_stmt->execute();
    $res = $res_stmt->get_result();
    $res_stmt->close();
    if($res->num_rows > 0) $v = $res->fetch_assoc();
}
// --- 4. CONFIGURATION DE LA PAGINATION ---
$parPage = 5;
$page = max(1, intval($_GET['page'] ?? 1));
$offset = ($page - 1) * $parPage;
$total = $conn->query("SELECT COUNT(*) as total FROM voitures")->fetch_assoc()['total'];
$totalPages = ceil($total / $parPage);
$resultat_stmt = $conn->prepare("SELECT * FROM voitures ORDER BY id_voiture DESC LIMIT ?, ?");
$resultat_stmt->bind_param("ii", $offset, $parPage);
$resultat_stmt->execute();
$resultat = $resultat_stmt->get_result();
$resultat_stmt->close();

// --- FONCTION POUR TROUVER L'IMAGE D'UNE VOITURE ---

function getAdminImagePath($voiture) {
    // 1. Si la BDD a un nom d'image valide, on l'utilise
    if (!empty($voiture['image'])) {
        $chemin = '../images/' . $voiture['image'];
        if (file_exists($chemin)) {
            return $chemin;
        }
    }

    // 2. On construit des noms possibles
    $marque = strtolower(str_replace([' ', '-'], '_', $voiture['marque']));
    $modele = strtolower(str_replace([' ', '-'], '_', $voiture['modele']));
    $premier_mot = explode('_', $modele)[0];

    $noms = [];
    $noms[] = $marque . '_' . $modele;
    $noms[] = $marque . '_' . $premier_mot;

    // Ajouter le nom brut de l'image BDD 
    if (!empty($voiture['image'])) {
        $noms[] = pathinfo($voiture['image'], PATHINFO_FILENAME);
    }

    // Ajouter "MARQUE MODELE" tel quel
    $noms[] = $voiture['marque'] . ' ' . $voiture['modele'];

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

    return '../images/default-car.webp';
}

function getAdminViewImage($baseName, $vue) {
    if (empty($baseName)) return false;
    $extensions = ['webp', 'WEBP', 'jpg', 'jpeg', 'png', 'JPG', 'JPEG', 'PNG'];
    foreach ($extensions as $ext) {
        $chemin = '../images/' . $baseName . '_' . $vue . '.' . $ext;
        if (file_exists($chemin)) {
            return $chemin;
        }
    }
    return false;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
<title>SuperCAR | Gestion Stock</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/material-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/ADMIN CSS/gestion_voiture.css">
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

<div class="main-content">
    <h1 class="page-title">Gestion du Stock</h1>
    <?php if(isset($_GET['msg'])): ?>
    <div class="alert-success-custom">
        <i class="material-icons" style="font-size:18px;">check_circle</i>
        Action effectuée avec succès.
    </div>
    <?php endif; ?>

    <div class="form-card">
        <div class="form-card-title">
            <i class="material-icons"><?= $edit_mode ? 'edit' : 'add_circle' ?></i>
            <?= $edit_mode ? "Modifier le véhicule" : "Ajouter un véhicule" ?>
        </div>
        <form action="gestion_voiture.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id_voiture" value="<?= $v['id_voiture'] ?>">
            <input type="hidden" name="current_image" value="<?= $v['image'] ?>">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Marque</label>
                    <input type="text" name="marque" class="form-control" value="<?= $v['marque'] ?>" placeholder="ex: TOYOTA" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Modèle</label>
                    <input type="text" name="modele" class="form-control" value="<?= $v['modele'] ?>" placeholder="ex: Corolla" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Année</label>
                    <input type="number" name="annee" class="form-control" value="<?= $v['annee'] ?>" placeholder="2022" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Kilométrage</label>
                    <input type="number" name="nbr_km" class="form-control" value="<?= $v['nbr_km'] ?>" placeholder="0" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Prix (MUR)</label>
                    <input type="number" name="prix" class="form-control" value="<?= $v['prix'] ?>" placeholder="0" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Places</label>
                    <input type="number" name="nb_place" class="form-control" value="<?= $v['nb_place'] ?>" placeholder="5" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Disponibilité</label>
                    <select name="status" class="form-select">
                        <option value="disponible" <?= $v['status'] == 'disponible' ? 'selected' : '' ?>>Disponible</option>
                        <option value="indisponible" <?= $v['status'] == 'indisponible' ? 'selected' : '' ?>>Indisponible</option>
                    </select>
                </div>

                <!-- Caractéristiques techniques -->
                <div class="col-md-3">
                    <label class="form-label">Transmission</label>
                    <input type="text" name="transmission" class="form-control" value="<?= $v['transmission'] ?>" placeholder="ex: Automatique 9 vitesses">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Motorisation</label>
                    <input type="text" name="motorisation" class="form-control" value="<?= $v['motorisation'] ?>" placeholder="ex: 2.0L Turbo">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Climatisation</label>
                    <input type="text" name="climatisation" class="form-control" value="<?= $v['climatisation'] ?>" placeholder="ex: Automatique Bi-zone">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Sécurité</label>
                    <input type="text" name="securite" class="form-control" value="<?= $v['securite'] ?>" placeholder="ex: ABS, ESP, Airbags">
                </div>

                <!-- Images du véhicule -->
                <?php
                $baseNameForViews = '';
                if ($edit_mode && !empty($v['image'])) {
                    $baseNameForViews = pathinfo($v['image'], PATHINFO_FILENAME);
                    $baseNameForViews = preg_replace('/(_profil|_derriere|_moteur|_interieur|_devant)$/', '', $baseNameForViews);
                }
                ?>
                <div class="col-md-12">
                    <label class="form-label fw-bold">Images du véhicule</label>
                    <div class="row g-2">
                        <div class="col-md-3">
                            <label class="form-label" style="font-size: 0.9em; color: #555;">Photo principale (Profil)</label>
                            <?php if($edit_mode && !empty($v['image']) && file_exists('../images/' . $v['image'])): ?>
                                <div class="mb-2">
                                    <img src="../images/<?= $v['image'] ?>?v=<?= time() ?>" alt="Profil" style="width: 100%; height: 100px; object-fit: cover; border-radius: 4px;">
                                </div>
                            <?php endif; ?>
                            <input type="file" name="image" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" style="font-size: 0.9em; color: #555;">Vue de Derrière</label>
                            <?php if($edit_mode): $img = getAdminViewImage($baseNameForViews, 'derriere'); if($img): ?>
                                <div class="mb-2">
                                    <img src="<?= $img ?>?v=<?= time() ?>" alt="Derrière" style="width: 100%; height: 100px; object-fit: cover; border-radius: 4px;">
                                </div>
                            <?php endif; endif; ?>
                            <input type="file" name="image_derriere" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" style="font-size: 0.9em; color: #555;">Moteur</label>
                            <?php if($edit_mode): $img = getAdminViewImage($baseNameForViews, 'moteur'); if($img): ?>
                                <div class="mb-2">
                                    <img src="<?= $img ?>?v=<?= time() ?>" alt="Moteur" style="width: 100%; height: 100px; object-fit: cover; border-radius: 4px;">
                                </div>
                            <?php endif; endif; ?>
                            <input type="file" name="image_moteur" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" style="font-size: 0.9em; color: #555;">Intérieur</label>
                            <?php if($edit_mode): $img = getAdminViewImage($baseNameForViews, 'interieur'); if($img): ?>
                                <div class="mb-2">
                                    <img src="<?= $img ?>?v=<?= time() ?>" alt="Intérieur" style="width: 100%; height: 100px; object-fit: cover; border-radius: 4px;">
                                </div>
                            <?php endif; endif; ?>
                            <input type="file" name="image_interieur" class="form-control form-control-sm">
                        </div>
                    </div>
                </div>
                <div class="col-md-6 d-flex align-items-end gap-2">
                    <button type="submit" name="save_voiture" class="btn-save">
                        <i class="material-icons" style="font-size:16px;vertical-align:middle;margin-right:4px;"><?= $edit_mode ? 'save' : 'add' ?></i>
                        <?= $edit_mode ? "Mettre à jour" : "Enregistrer" ?>
                    </button>
                    <?php if($edit_mode): ?>
                    <a href="gestion_voiture.php" class="btn-cancel-link">
                        <i class="material-icons" style="font-size:16px;">close</i> Annuler
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <div class="table-card">
        <table class="table">
            <thead>
                <tr>
                    <th>Véhicule</th>
                    <th>Détails</th>
                    <th>Prix</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while($car = $resultat->fetch_assoc()): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <img src="<?= getAdminImagePath($car) ?>" class="car-thumb" onerror="this.onerror=null; this.src='../images/default-car.webp'">
                            <div>
                                <div class="car-name"><?= $car['marque'] ?></div>
                                <div class="car-model"><?= $car['modele'] ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="detail-badge"><?= $car['annee'] ?> &nbsp;·&nbsp; <?= number_format($car['nbr_km'], 0, '.', ' ') ?> km</span>
                    </td>
                    <td>
                        <span class="price-badge"><?= number_format($car['prix'], 0, '.', ' ') ?> MUR</span>
                    </td>
                    <td class="text-center">
                        <div class="d-flex justify-content-center gap-2">
                            <a href="?edit=<?= $car['id_voiture'] ?>&page=<?= $page ?>" class="btn-action" title="Modifier">
                                <i class="material-icons">edit</i>
                            </a>
                            <a href="?delete=<?= $car['id_voiture'] ?>" class="btn-action danger" title="Supprimer" onclick="return confirm('Supprimer ce véhicule ?')">
                                <i class="material-icons">delete</i>
                            </a>
                            <!-- CORRECTION : Utiliser $car au lieu de $v -->
                            <a href="gestion_historique.php?id=<?= $car['id_voiture'] ?>" class="btn btn-sm btn-info" style="color:white;">
                                <i class="material-icons" style="font-size:16px;">history</i> Historique
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <nav>
        <ul class="pagination justify-content-center">
            <?php for($i=1; $i<=$totalPages; $i++): ?>
            <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
            </li>
            <?php endfor; ?>
        </ul>
    </nav>
</div>
</body>
</html>