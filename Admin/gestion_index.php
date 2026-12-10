<?php
require_once __DIR__ . '/../includes/session_config.php';
require_once '../connex.php';
require_once __DIR__ . '/../includes/image_helper.php';

// Vérifier si admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login_admin.php");
    exit();
}

$msg = "";

// --- CONFIGURATION DU FOOTER GLOBAL ---
$conn->query("CREATE TABLE IF NOT EXISTS footer_global (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    adresse VARCHAR(255) NOT NULL,
    copyright VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->query("INSERT IGNORE INTO footer_global (id, adresse, copyright) VALUES (1, 'Adresse: Trianon, Mauritius, 72261', '© 2027 SuperCAR - Projet Educatif - Tous droits réservés.')");

if (isset($_POST['update_footer_global'])) {
    $adresseFooter = trim($_POST['footer_adresse'] ?? '');
    $copyrightFooter = trim($_POST['footer_copyright'] ?? '');
    if ($adresseFooter !== '' && $copyrightFooter !== '') {
        $stmt = $conn->prepare("UPDATE footer_global SET adresse = ?, copyright = ? WHERE id = 1");
        $stmt->bind_param("ss", $adresseFooter, $copyrightFooter);
        $stmt->execute();
        $stmt->close();
        $msg = "Footer mis à jour.";
    }
}

// --- ACTIONS SLIDES ---
if (isset($_POST['add_slide'])) {
    $titre = $_POST['titre'] ?? '';
    $sous_titre = $_POST['sous_titre'] ?? '';
    $btn_text = $_POST['btn_text'] ?? '';
    $btn_link = $_POST['btn_link'] ?? '';
    $image_name = "Mercedes-Benz-S-Class.webp";
    
    if (!empty($_FILES['image']['name'])) {
        $safeFileName = pathinfo(str_replace(' ', '_', $_FILES['image']['name']), PATHINFO_FILENAME);
        $image_name_base = time() . "_" . $safeFileName;
        $webp_name = uploadAndConvertToWebP($_FILES['image']['tmp_name'], "../images/" . $image_name_base);
        if ($webp_name) {
            $image_name = $webp_name;
        } else {
            $image_name = time() . "_" . $_FILES['image']['name'];
            move_uploaded_file($_FILES['image']['tmp_name'], "../images/" . $image_name);
        }
    }
    
    $stmt = $conn->prepare("INSERT INTO accueil_slides (image, titre, sous_titre, btn_text, btn_link) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $image_name, $titre, $sous_titre, $btn_text, $btn_link);
    $stmt->execute();
    $stmt->close();
    $msg = "Slide ajouté.";
}

if (isset($_POST['update_slide'])) {
    $id = intval($_POST['id_slide']);
    $titre = $_POST['titre'] ?? '';
    $sous_titre = $_POST['sous_titre'] ?? '';
    $btn_text = $_POST['btn_text'] ?? '';
    $btn_link = $_POST['btn_link'] ?? '';
    
    if (!empty($_FILES['image']['name'])) {
        $safeFileName = pathinfo(str_replace(' ', '_', $_FILES['image']['name']), PATHINFO_FILENAME);
        $image_name_base = time() . "_" . $safeFileName;
        $webp_name = uploadAndConvertToWebP($_FILES['image']['tmp_name'], "../images/" . $image_name_base);
        if ($webp_name) {
            $image_name = $webp_name;
        } else {
            $image_name = time() . "_" . $_FILES['image']['name'];
            move_uploaded_file($_FILES['image']['tmp_name'], "../images/" . $image_name);
        }
        $stmt = $conn->prepare("UPDATE accueil_slides SET image=?, titre=?, sous_titre=?, btn_text=?, btn_link=? WHERE id_slide=?");
        $stmt->bind_param("sssssi", $image_name, $titre, $sous_titre, $btn_text, $btn_link, $id);
        $stmt->execute();
        $stmt->close();
    } else {
        $stmt = $conn->prepare("UPDATE accueil_slides SET titre=?, sous_titre=?, btn_text=?, btn_link=? WHERE id_slide=?");
        $stmt->bind_param("ssssi", $titre, $sous_titre, $btn_text, $btn_link, $id);
        $stmt->execute();
        $stmt->close();
    }
    $msg = "Slide mis à jour.";
}

if (isset($_GET['delete_slide'])) {
    $sid = intval($_GET['delete_slide']);
    $stmt = $conn->prepare("DELETE FROM accueil_slides WHERE id_slide = ?");
    $stmt->bind_param("i", $sid);
    $stmt->execute();
    $stmt->close();
    header("Location: gestion_index.php?msg=deleted"); exit;
}

// --- ACTIONS MARQUES ---
if (isset($_POST['add_brand'])) {
    $nom = $_POST['nom'] ?? '';
    $stmt = $conn->prepare("INSERT INTO accueil_brands (nom) VALUES (?)");
    $stmt->bind_param("s", $nom);
    $stmt->execute();
    $stmt->close();
    $msg = "Marque ajoutée.";
}

if (isset($_POST['update_brand'])) {
    $id = intval($_POST['id_brand']);
    $nom = $_POST['nom'] ?? '';
    $stmt = $conn->prepare("UPDATE accueil_brands SET nom=? WHERE id_brand=?");
    $stmt->bind_param("si", $nom, $id);
    $stmt->execute();
    $stmt->close();
    $msg = "Marque mise à jour.";
}

if (isset($_GET['delete_brand'])) {
    $bid = intval($_GET['delete_brand']);
    $stmt = $conn->prepare("DELETE FROM accueil_brands WHERE id_brand = ?");
    $stmt->bind_param("i", $bid);
    $stmt->execute();
    $stmt->close();
    header("Location: gestion_index.php?msg=deleted"); exit;
}

// --- ACTIONS FEATURES ---
if (isset($_POST['update_feature'])) {
    $id = intval($_POST['id_feature']);
    $icon = $_POST['icon'] ?? '';
    $titre = $_POST['titre'] ?? '';
    $desc = $_POST['description'] ?? '';
    $stmt = $conn->prepare("UPDATE accueil_features SET icon=?, titre=?, description=? WHERE id_feature=?");
    $stmt->bind_param("sssi", $icon, $titre, $desc, $id);
    $stmt->execute();
    $stmt->close();
    $msg = "Caractéristique mise à jour.";
}

if (isset($_GET['msg']) && $_GET['msg'] === 'deleted') $msg = "Élément supprimé.";

// --- DONNÉES ---
$slides = $conn->query("SELECT * FROM accueil_slides");
$brands = $conn->query("SELECT * FROM accueil_brands");
$features = $conn->query("SELECT * FROM accueil_features");
$footerGlobal = $conn->query("SELECT adresse, copyright FROM footer_global WHERE id = 1")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SuperCAR | Gestion Accueil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/material-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/ADMIN CSS/gestion_accueil.css">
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
            <a href="gestion_index.php" class="active"><i class="material-icons">home</i> Accueil</a>
            <a href="gestion_voiture.php"><i class="material-icons">inventory</i> Véhicules</a>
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
        <div class="page-header">
            <h1 class="page-title">Gestion de l'Accueil</h1>
        </div>

        <?php if($msg): ?>
            <div class="alert-success-custom"><i class="material-icons">check_circle</i> <?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <div class="section-card">
            <h3 class="section-title"><i class="material-icons">format_align_center</i> Footer des pages publiques</h3>
            <p class="text-muted mb-3">Ces informations s'affichent sur toutes les pages publiques, sauf la page Contact qui se règle dans « Contacts ».</p>
            <form method="POST" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label">Adresse</label>
                    <input type="text" name="footer_adresse" class="form-control" value="<?= htmlspecialchars($footerGlobal['adresse'] ?? '') ?>" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label">Copyright</label>
                    <input type="text" name="footer_copyright" class="form-control" value="<?= htmlspecialchars($footerGlobal['copyright'] ?? '') ?>" required>
                </div>
                <div class="col-md-2">
                    <button type="submit" name="update_footer_global" class="btn-save w-100">Enregistrer</button>
                </div>
            </form>
        </div>

        <!-- SLIDES -->
        <div class="section-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="section-title mb-0"><i class="material-icons">view_carousel</i> Carrousel Principal</h3>
                <button class="btn-add" type="button" data-bs-toggle="collapse" data-bs-target="#addSlide"><i class="material-icons">add</i> Ajouter Slide</button>
            </div>

            <div class="collapse mb-4" id="addSlide">
                <div class="item-row" style="background:#fff; border-color:var(--accent);">
                    <form method="POST" enctype="multipart/form-data" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Titre</label>
                            <input type="text" name="titre" class="form-control" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Sous-titre</label>
                            <input type="text" name="sous_titre" class="form-control" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Texte Bouton</label>
                            <input type="text" name="btn_text" class="form-control" value="Voir la collection">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Lien Bouton</label>
                            <input type="text" name="btn_link" class="form-control" placeholder="Voitures.php?...">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Image</label>
                            <input type="file" name="image" class="form-control" required>
                        </div>
                        <div class="col-12 mt-3">
                            <button type="submit" name="add_slide" class="btn-save">Enregistrer</button>
                        </div>
                    </form>
                </div>
            </div>

            <?php while($s = $slides->fetch_assoc()): ?>
            <div class="item-row">
                <a href="?delete_slide=<?= $s['id_slide'] ?>" class="btn-delete-item" onclick="return confirm('Supprimer ce slide ?')"><i class="material-icons">delete</i></a>
                <form method="POST" enctype="multipart/form-data" class="row g-3 align-items-center">
                    <input type="hidden" name="id_slide" value="<?= $s['id_slide'] ?>">
                    <div class="col-auto">
                        <img src="../images/<?= htmlspecialchars($s['image']) ?>" class="item-img" alt="Slide">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Titre</label>
                        <input type="text" name="titre" class="form-control" value="<?= htmlspecialchars($s['titre']) ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Sous-titre</label>
                        <textarea name="sous_titre" class="form-control" rows="2" required><?= htmlspecialchars($s['sous_titre']) ?></textarea>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Bouton (Texte)</label>
                        <input type="text" name="btn_text" class="form-control" value="<?= htmlspecialchars($s['btn_text']) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Bouton (Lien)</label>
                        <input type="text" name="btn_link" class="form-control" value="<?= htmlspecialchars($s['btn_link']) ?>">
                    </div>
                    <div class="col-md-3 mt-3">
                        <label class="form-label">Changer image</label>
                        <input type="file" name="image" class="form-control">
                    </div>
                    <div class="col-12 text-end">
                        <button type="submit" name="update_slide" class="btn-save"><i class="material-icons">save</i> Modifier</button>
                    </div>
                </form>
            </div>
            <?php endwhile; ?>
        </div>

        <!-- MARQUES -->
        <div class="section-card">
            <h3 class="section-title"><i class="material-icons">stars</i> Liste des Marques</h3>
            <div class="row g-3">
                <?php while($b = $brands->fetch_assoc()): ?>
                <div class="col-md-4">
                    <div class="item-row mb-0">
                        <a href="?delete_brand=<?= $b['id_brand'] ?>" class="btn-delete-item" onclick="return confirm('Supprimer ?')"><i class="material-icons">close</i></a>
                        <form method="POST">
                            <input type="hidden" name="id_brand" value="<?= $b['id_brand'] ?>">
                            <label class="form-label">Nom</label>
                            <input type="text" name="nom" class="form-control mb-2" value="<?= htmlspecialchars($b['nom']) ?>" required>
                            <button type="submit" name="update_brand" class="btn-save w-100">Modifier</button>
                        </form>
                    </div>
                </div>
                <?php endwhile; ?>
                
                <div class="col-md-4">
                    <div class="item-row mb-0" style="border: 2px dashed var(--border); background: transparent;">
                        <form method="POST">
                            <label class="form-label">Nouvelle marque</label>
                            <input type="text" name="nom" class="form-control mb-2" placeholder="Nom..." required>
                            <button type="submit" name="add_brand" class="btn-add w-100 justify-content-center"><i class="material-icons">add</i> Ajouter</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

       <!-- CARACTERISTIQUES -->
        <div class="section-card">
            <h3 class="section-title"><i class="material-icons">featured_play_list</i> Caractéristiques (3 blocs max recommandé)</h3>
            <div class="row g-3">
                <?php
                $icones_dispo = [
                    'directions_car'  => 'Voiture',
                    'verified'        => 'Garantie / Vérifié',
                    'local_offer'     => 'Offre / Prix',
                    'support_agent'   => 'Service client',
                    'build'           => 'Entretien / Réparation',
                    'security'        => 'Sécurité',
                    'speed'           => 'Performance',
                    'star'            => 'Qualité / Avis',
                    'schedule'        => 'Rapidité / Horaires',
                    'thumb_up'        => 'Satisfaction',
                    'payments'        => 'Financement',
                    'local_shipping'  => 'Livraison',
                ];
                while($f = $features->fetch_assoc()):
                ?>
                <div class="col-md-4">
                    <div class="item-row mb-0">
                        <form method="POST">
                            <input type="hidden" name="id_feature" value="<?= $f['id_feature'] ?>">

                            <label class="form-label">Icône (Material Design)</label>
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <i class="material-icons" style="font-size: 32px; color: var(--accent, #ff6600);" id="preview-<?= $f['id_feature'] ?>">
                                    <?= htmlspecialchars($f['icon']) ?>
                                </i>
                                <select name="icon" class="form-control icon-select" data-preview="preview-<?= $f['id_feature'] ?>" required>
                                    <?php foreach ($icones_dispo as $valeur => $label): ?>
                                        <option value="<?= $valeur ?>" <?= $f['icon'] === $valeur ? 'selected' : '' ?>>
                                            <?= $label ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <?php if (!array_key_exists($f['icon'], $icones_dispo)): ?>
                                        <option value="<?= htmlspecialchars($f['icon']) ?>" selected>
                                            Autre (<?= htmlspecialchars($f['icon']) ?>)
                                        </option>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <label class="form-label">Titre</label>
                            <input type="text" name="titre" class="form-control mb-2" value="<?= htmlspecialchars($f['titre']) ?>" required>

                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control mb-2" rows="2" required><?= htmlspecialchars($f['description']) ?></textarea>

                            <button type="submit" name="update_feature" class="btn-save w-100">Modifier</button>
                        </form>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js">
        document.querySelectorAll('.icon-select').forEach(select => {
            select.addEventListener('change', function() {
                const preview = document.getElementById(this.dataset.preview);
                if (preview) preview.textContent = this.value;
            });
        });
    </script>
</body>
</html>
