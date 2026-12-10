<?php
require_once __DIR__ . '/../includes/session_config.php';
require_once '../connex.php';
require_once __DIR__ . '/../includes/image_helper.php';

// Vérifier si admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login_admin.php");
    exit();
}

// Ajoute le champ de carte sur les bases existantes, une seule fois.
$colonneCarte = $conn->query("SHOW COLUMNS FROM contact_page_contenu LIKE 'map_emplacement'");
if ($colonneCarte && $colonneCarte->num_rows === 0) {
    $conn->query("ALTER TABLE contact_page_contenu ADD COLUMN map_emplacement VARCHAR(255) NOT NULL DEFAULT 'Ebene Mauritius Tribeca Mall' AFTER footer_adresse");
}

// --- HELPERS UI ---
function formater_date_fr(?string $dt): string {
    if (!$dt) return '—';
    $ts = strtotime($dt);
    if ($ts === false) return '—';
    $mois = [1=>'janv.','févr.','mars','avr.','mai','juin','juil.','août','sept.','oct.','nov.','déc.'];
    $h = (int)date('H', $ts); $m = (int)date('i', $ts);
    return date('j', $ts) . ' ' . $mois[(int)date('n', $ts)] . ' ' . date('Y', $ts)
         . ' à ' . sprintf('%02d:%02d', $h, $m);
}
function formater_date_court(?string $dt): string {
    if (!$dt) return '—';
    $ts = strtotime($dt);
    return $ts === false ? '—' : date('d/m/Y', $ts);
}
function relancer(string $avec_params): void {
    header("Location: gestion_contacts.php" . $avec_params);
    exit();
}

// --- ACTION : SUPPRIMER UN MESSAGE ---
if (isset($_GET['delete'])) {
    $stmt = $conn->prepare("DELETE FROM contact WHERE id_contact = ?");
    $id = intval($_GET['delete']);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    relancer("?msg=deleted" . (isset($_GET['filtre']) ? "&filtre=" . urlencode($_GET['filtre']) : ""));
}

// --- MARQUAGE LU / NON LU (toggle) ---
if (isset($_GET['read'])) {
    $id_lu = intval($_GET['read']);
    $etat = (isset($_GET['etat']) && $_GET['etat'] === '0') ? 0 : 1;
    $stmt = $conn->prepare("UPDATE contact SET lu = ? WHERE id_contact = ?");
    $stmt->bind_param("ii", $etat, $id_lu);
    $stmt->execute();
    $stmt->close();
    $retour = isset($_GET['filtre']) ? "&filtre=" . urlencode($_GET['filtre']) : "";
    relancer("?msg=" . ($etat ? 'marque_lu' : 'marque_non_lu') . $retour . "#msg-" . $id_lu);
}

// --- FILTRE ---
$filtre = ($_GET['filtre'] ?? 'tous') === 'non-lus' ? 'non-lus' : 'tous';

// --- ACTION : METTRE A JOUR LE CONTENU DE LA PAGE CONTACT ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_contenu'])) {
    $champs_texte = [
        'page_titre', 'form_titre',
        'showroom_titre', 'showroom_texte',
        'alert_icone', 'alert_label', 'alert_texte',
        'telephone_icone', 'label_telephone', 'telephone_texte',
        'email_icone', 'label_email', 'email_texte',
        'horaires_icone', 'label_horaires', 'horaires_texte',
        'benefits_icone', 'benefits_titre',
        'footer_adresse', 'map_emplacement', 'footer_copyright',
    ];
    $valeurs = [];
    foreach ($champs_texte as $champ) {
        if (isset($_POST[$champ])) {
            $valeurs[$champ] = $_POST[$champ];
        }
    }
    if (isset($_FILES['showroom_image']) && $_FILES['showroom_image']['error'] === UPLOAD_ERR_OK) {
        $extensions_autorisees = ['jpg', 'jpeg', 'png', 'webp'];
        $extension = strtolower(pathinfo($_FILES['showroom_image']['name'], PATHINFO_EXTENSION));
        if (in_array($extension, $extensions_autorisees)) {
            $dossier_images = __DIR__ . '/../images/';
            if (!is_dir($dossier_images) || !is_writable($dossier_images)) {
                $_SESSION['contenu_error'] = "Le dossier images n'est pas accessible en écriture par le serveur.";
            } else {
                $nom_fichier_base = 'showroom_' . time();
                $webp_name = uploadAndConvertToWebP($_FILES['showroom_image']['tmp_name'], $dossier_images . $nom_fichier_base);
                
                if ($webp_name) {
                    $valeurs['showroom_image'] = '../images/' . $webp_name;
                } else {
                    $nom_fichier = $nom_fichier_base . '.' . $extension;
                    if (move_uploaded_file($_FILES['showroom_image']['tmp_name'], $dossier_images . $nom_fichier)) {
                        $valeurs['showroom_image'] = '../images/' . $nom_fichier;
                    } else {
                        $_SESSION['contenu_error'] = "L'image n'a pas pu être téléversée.";
                    }
                }
            }
        } else {
            $_SESSION['contenu_error'] = "Format d'image non autorisé (jpg, jpeg, png, webp uniquement).";
        }
    }
    if (!empty($valeurs)) {
        $sets = []; $types = ''; $params = [];
        foreach ($valeurs as $colonne => $valeur) {
            $sets[] = "$colonne = ?";
            $types .= 's';
            $params[] = $valeur;
        }
        $sql = "UPDATE contact_page_contenu SET " . implode(', ', $sets) . " WHERE id = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: gestion_contacts.php?msg=contenu_maj&open=textes");
    exit();
}

// --- ACTION : AJOUTER UN AVANTAGE ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter_avantage'])) {
    $icone = $_POST['avantage_icone'] ?? 'check_circle';
    $texte = trim($_POST['avantage_texte'] ?? '');
    if ($texte !== '') {
        $ordreMax = $conn->query("SELECT COALESCE(MAX(ordre),0)+1 AS suivant FROM contact_avantages")->fetch_assoc()['suivant'];
        $stmt = $conn->prepare("INSERT INTO contact_avantages (icone, texte, ordre) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $icone, $texte, $ordreMax);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: gestion_contacts.php?msg=avantage_ajoute&open=avantages");
    exit();
}

// --- ACTION : MODIFIER UN AVANTAGE ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['modifier_avantage'])) {
    $id_avantage = intval($_POST['id_avantage']);
    $icone = $_POST['avantage_icone'] ?? 'check_circle';
    $texte = trim($_POST['avantage_texte'] ?? '');
    $stmt = $conn->prepare("UPDATE contact_avantages SET icone = ?, texte = ? WHERE id_avantage = ?");
    $stmt->bind_param("ssi", $icone, $texte, $id_avantage);
    $stmt->execute();
    $stmt->close();
    header("Location: gestion_contacts.php?msg=avantage_maj&open=avantages");
    exit();
}

// --- ACTION : SUPPRIMER UN AVANTAGE ---
if (isset($_GET['delete_avantage'])) {
    $id = intval($_GET['delete_avantage']);
    $stmt = $conn->prepare("DELETE FROM contact_avantages WHERE id_avantage = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: gestion_contacts.php?msg=avantage_supprime&open=avantages");
    exit();
}

// --- CHARGEMENT DES MESSAGES ---
$sql = "SELECT c.*, u.nom, u.prenom, u.email,
               (SELECT l.role FROM login l WHERE l.email = u.email LIMIT 1) AS role
        FROM contact c
        LEFT JOIN utilisateurs u ON c.id_user = u.id_user "
     . ($filtre === 'non-lus' ? "WHERE c.lu = 0 " : "")
     . "ORDER BY c.lu ASC, c.date_envoi DESC, c.id_contact DESC";

$messages = $conn->query($sql);
$nb_non_lus = (int)$conn->query("SELECT COUNT(*) AS n FROM contact WHERE lu = 0")->fetch_assoc()['n'];

// --- CHARGEMENT DU CONTENU EDITABLE ---
$contenu = $conn->query("SELECT * FROM contact_page_contenu WHERE id = 1")->fetch_assoc();
if (!$contenu) {
    $conn->query("INSERT INTO contact_page_contenu (id) VALUES (1)");
    $contenu = $conn->query("SELECT * FROM contact_page_contenu WHERE id = 1")->fetch_assoc();
}
$avantagesList = $conn->query("SELECT * FROM contact_avantages ORDER BY ordre ASC");

$g = function ($cle, $defaut = '') use ($contenu) {
    return htmlspecialchars($contenu[$cle] ?? $defaut);
};

$ouvrir_modal = $_GET['open'] ?? null;

$icones_suggestions = [
    'phone', 'email', 'schedule', 'info', 'warning', 'star', 'check_circle',
    'build', 'directions_car', 'local_offer', 'security', 'verified',
    'thumb_up', 'handshake', 'place', 'support_agent', 'local_shipping',
    'attach_money', 'event', 'stars'
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SuperCAR | Gestion Messages</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/material-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/ADMIN CSS/gestion_contacts.css">
    <link rel="stylesheet" href="../assets/css/ADMIN CSS/admin-responsive.css">
    <style>
        .top-actions .btn { display: flex; align-items: center; gap: 6px; }

        /* ── Rangées d'avantages ── */
        .avantage-row {
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--surface, #fff);
            border: 1px solid var(--border, #e8eaed);
            border-radius: 10px;
            padding: 10px 12px;
            margin-bottom: 8px;
            transition: border-color .15s, box-shadow .15s;
        }
        .avantage-row:hover {
            border-color: rgba(255,102,0,.35);
            box-shadow: 0 2px 10px rgba(0,0,0,.06);
        }

        /* Pastille icône à gauche */
        .av-icon-preview {
            width: 36px; height: 36px;
            border-radius: 8px;
            background: var(--accent-light, rgba(255,102,0,.08));
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
            transition: background .15s;
        }
        .av-icon-preview .material-icons { color: var(--accent, #ff6600); font-size: 20px; }

        /* Formulaire intérieur */
        .av-form { display: flex; align-items: center; gap: 8px; flex: 1; min-width: 0; }
        .av-field-icon  { width: 120px; flex-shrink: 0; }
        .av-field-texte { flex: 1; min-width: 0; }

        /* Supprimer la bulle JS dans les rangées (l'icône gauche suffit) */
        .avantage-row .icon-preview { display: none !important; }

        /* Bouton Enregistrer — couleur thème orange */
        .av-btn-save {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 5px 11px;
            border: 1.5px solid var(--accent, #ff6600);
            border-radius: 8px;
            background: transparent;
            color: var(--accent, #ff6600);
            font-size: .8rem; font-weight: 600;
            white-space: nowrap; flex-shrink: 0;
            cursor: pointer; transition: all .15s;
        }
        .av-btn-save .material-icons { font-size: 15px; }
        .av-btn-save:hover { background: var(--accent, #ff6600); color: #fff; }

        /* Bouton Supprimer — icône discrète */
        .av-btn-delete {
            width: 34px; height: 34px;
            border-radius: 8px;
            border: 1px solid var(--border, #e8eaed);
            background: transparent;
            display: inline-flex; align-items: center; justify-content: center;
            color: var(--text-muted, #8a8f9c);
            text-decoration: none; flex-shrink: 0;
            transition: all .15s;
        }
        .av-btn-delete .material-icons { font-size: 17px; }
        .av-btn-delete:hover {
            border-color: #ef4444; color: #ef4444;
            background: rgba(239,68,68,.07);
        }

        /* ── Section ajout d'avantage ── */
        .avantage-add-section {
            background: #fff;
            border: 1.5px dashed var(--border, #e8eaed);
            border-radius: 12px;
            padding: 20px;
            margin-top: 4px;
        }
        .avantage-add-section h6 {
            margin: 0 0 14px;
            font-weight: 700;
            font-size: .85rem;
            color: var(--dark, #111318);
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .avantage-add-section h6::before {
            content: '';
            display: inline-block;
            width: 3px;
            height: 14px;
            background: var(--accent, #ff6600);
            border-radius: 2px;
        }

        /* ── Message d'erreur inline ── */
        .field-error {
            font-size: .76rem;
            font-weight: 500;
            color: #dc2626;
            margin-top: 5px;
            min-height: 18px;
            display: flex;
            align-items: center;
            gap: 3px;
            line-height: 1.3;
        }
        .form-control.is-invalid-custom {
            border-color: #dc2626 !important;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, .12) !important;
        }

        .modal-body h6 { margin-top: 4px; margin-bottom: 12px; font-weight: 600; }
    </style>
</head>
<body>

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
            <a href="gestion_contacts.php" class="active"><i class="material-icons">message</i> Contacts</a>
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

        <datalist id="liste-icones">
            <?php foreach ($icones_suggestions as $ic): ?>
                <option value="<?= htmlspecialchars($ic) ?>">
            <?php endforeach; ?>
        </datalist>

        <div class="page-header">
            <div>
                <h1 class="page-title">Gestion Contact</h1>
                <p class="page-subtitle">Messages des clients et contenu de la page « Contactez-nous »</p>
            </div>
            <?php if($messages): ?>
                <span class="count-pill"><?= $messages->num_rows ?> message(s)</span>
            <?php endif; ?>
        </div>

        <div class="top-actions d-flex flex-wrap gap-3 mb-4">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTextes">
                <i class="material-icons">edit</i> Modifier Page contact
            </button>
            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalAvantages">
                <i class="material-icons">playlist_add</i> Modifier/Ajouter Avantages
            </button>
        </div>

        <?php
        $libelles_msg = [
            'deleted'          => 'Message supprimé.',
            'marque_lu'        => 'Message marqué comme lu.',
            'marque_non_lu'    => 'Message marqué comme non lu.',
            'contenu_maj'      => 'Contenu de la page Contact mis à jour.',
            'avantage_ajoute'  => 'Avantage ajouté.',
            'avantage_maj'     => 'Avantage mis à jour.',
            'avantage_supprime'=> 'Avantage supprimé.',
        ];
        $msg_cle = $_GET['msg'] ?? null;
        if ($msg_cle && isset($libelles_msg[$msg_cle])): ?>
            <div class="alert-success-custom" role="status">
                <i class="material-icons" aria-hidden="true">check_circle</i>
                <?= htmlspecialchars($libelles_msg[$msg_cle]) ?>
                <button type="button" class="alert-close" aria-label="Fermer la notification" onclick="this.parentElement.remove()">&times;</button>
            </div>
        <?php endif; ?>

        <div class="filter-bar d-flex flex-wrap align-items-center gap-2 mb-3">
            <a href="?filtre=tous" class="filter-chip <?= $filtre === 'tous' ? 'active' : '' ?>">
                <i class="material-icons" aria-hidden="true">inbox</i> Tous
            </a>
            <a href="?filtre=non-lus" class="filter-chip <?= $filtre === 'non-lus' ? 'active' : '' ?>">
                <i class="material-icons" aria-hidden="true">mark_email_unread</i> Non lus
                <?php if ($nb_non_lus > 0): ?><span class="chip-badge"><?= $nb_non_lus ?></span><?php endif; ?>
            </a>
        </div>

        <div class="table-card">
            <?php if($messages && $messages->num_rows > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Expéditeur</th>
                            <th>Sujet & Message</th>
                            <th>Bureau</th>
                            <th>Reçu le</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($msg = $messages->fetch_assoc()):
                            $initials = strtoupper(substr($msg['prenom'] ?? 'U', 0, 1) . substr($msg['nom'] ?? 'U', 0, 1));
                        ?>
                        <tr id="msg-<?= $msg['id_contact'] ?>" class="<?= empty($msg['lu']) ? 'row-non-lu' : '' ?>">
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="sender-avatar" aria-hidden="true"><?= $initials ?></div>
                                    <div>
                                        <div class="sender-name">
                                            <?= htmlspecialchars(trim(($msg['prenom'] ?? '') . ' ' . ($msg['nom'] ?? '')) ?: 'Visiteur') ?>
                                            <?php if(!empty($msg['role'])): ?>
                                                <span class="badge bg-primary ms-1"><?= strtoupper($msg['role']) ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary ms-1">INVITÉ</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="sender-email"><?= htmlspecialchars($msg['email'] ?? '') ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="subject-text"><?= htmlspecialchars($msg['sujet'] ?? '') ?></div>
                                <div class="message-preview"><?= htmlspecialchars($msg['message'] ?? '') ?></div>
                            </td>
                            <td>
                                <span class="tag-badge"><?= htmlspecialchars($msg['demande_info'] ?: 'Général') ?></span>
                            </td>
                            <td class="cell-date">
                                <span class="date-long"><?= formater_date_fr($msg['date_envoi'] ?? null) ?></span>
                                <span class="date-courte"><?= formater_date_court($msg['date_envoi'] ?? null) ?></span>
                            </td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-2">
                                    <?php if(empty($msg['lu'])): ?>
                                        <a href="?read=<?= $msg['id_contact'] ?>&etat=1<?= $filtre === 'non-lus' ? '&filtre=non-lus' : '' ?>" class="btn-action unread" title="Marquer comme lu" aria-label="Marquer ce message comme lu">
                                            <i class="material-icons">mark_email_unread</i>
                                        </a>
                                    <?php else: ?>
                                        <a href="?read=<?= $msg['id_contact'] ?>&etat=0" class="btn-action" title="Marquer comme non lu" aria-label="Marquer ce message comme non lu">
                                            <i class="material-icons">done_all</i>
                                        </a>
                                    <?php endif; ?>
                                    <a href="mailto:<?= htmlspecialchars($msg['email'] ?? '') ?>?subject=<?= rawurlencode('Réponse SuperCAR : ' . ($msg['sujet'] ?? '')) ?>" class="btn-action reply" title="Répondre" aria-label="Répondre à ce message par email">
                                        <i class="material-icons">reply</i>
                                    </a>
                                    <a href="?delete=<?= $msg['id_contact'] ?>" class="btn-action danger" title="Supprimer" aria-label="Supprimer ce message" onclick="return confirm('Supprimer définitivement ce message ?');">
                                        <i class="material-icons">delete</i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="material-icons"><?= $filtre === 'non-lus' ? 'mark_email_read' : 'mail_outline' ?></i>
                    <?php if ($filtre === 'non-lus'): ?>
                        <p>Aucun message non lu — tout est traité.</p>
                        <a href="?filtre=tous" class="btn btn-outline-primary btn-sm">Voir tous les messages</a>
                    <?php else: ?>
                        <p>Aucun message pour le moment.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- ── MODAL : Modifier textes ── -->
        <div class="modal fade" id="modalTextes" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Modifier le contenu de la page Contact</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="accordion" id="accordionTextes">

                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collEntete">En-tête</button>
                                </h2>
                                <div id="collEntete" class="accordion-collapse collapse" data-bs-parent="#accordionTextes">
                                    <div class="accordion-body">
                                        <form method="POST" action="gestion_contacts.php">
                                            <input type="hidden" name="update_contenu" value="1">
                                            <div class="mb-3">
                                                <label class="form-label">Titre de la page</label>
                                                <input type="text" class="form-control" name="page_titre" value="<?= $g('page_titre', 'CONTACTEZ-NOUS') ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Titre du formulaire</label>
                                                <input type="text" class="form-control" name="form_titre" value="<?= $g('form_titre', 'NOUS CONTACTER') ?>">
                                            </div>
                                            <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collShowroom">Showroom</button>
                                </h2>
                                <div id="collShowroom" class="accordion-collapse collapse" data-bs-parent="#accordionTextes">
                                    <div class="accordion-body">
                                        <img src="<?= $g('showroom_image') ?>" alt="Showroom actuel"
                                             style="max-width: 200px; border-radius: 8px; margin-bottom: 10px; display:block;"
                                             onerror="this.src='https://sfile.chatglm.cn/images-ppt/d0b0737833b9.jpg';">
                                        <form method="POST" action="gestion_contacts.php" enctype="multipart/form-data">
                                            <input type="hidden" name="update_contenu" value="1">
                                            <div class="mb-3">
                                                <label class="form-label">Titre affiché</label>
                                                <input type="text" class="form-control" name="showroom_titre" value="<?= $g('showroom_titre') ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Texte / accroche</label>
                                                <input type="text" class="form-control" name="showroom_texte" value="<?= $g('showroom_texte') ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Nouvelle image (optionnel)</label>
                                                <input type="file" class="form-control" name="showroom_image" accept=".jpg,.jpeg,.png,.webp">
                                            </div>
                                            <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collAlerte">Bandeau d'information</button>
                                </h2>
                                <div id="collAlerte" class="accordion-collapse collapse" data-bs-parent="#accordionTextes">
                                    <div class="accordion-body">
                                        <form method="POST" action="gestion_contacts.php">
                                            <input type="hidden" name="update_contenu" value="1">
                                            <div class="row mb-3">
                                                <div class="col-4">
                                                    <label class="form-label">Icône</label>
                                                    <input type="text" class="form-control" name="alert_icone" list="liste-icones" value="<?= $g('alert_icone', 'info') ?>">
                                                </div>
                                                <div class="col-8">
                                                    <label class="form-label">Label (gras)</label>
                                                    <input type="text" class="form-control" name="alert_label" value="<?= $g('alert_label', 'Information:') ?>">
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Texte</label>
                                                <input type="text" class="form-control" name="alert_texte" value="<?= $g('alert_texte') ?>">
                                            </div>
                                            <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collCoord">Coordonnées</button>
                                </h2>
                                <div id="collCoord" class="accordion-collapse collapse" data-bs-parent="#accordionTextes">
                                    <div class="accordion-body">
                                        <form method="POST" action="gestion_contacts.php">
                                            <input type="hidden" name="update_contenu" value="1">
                                            <h6>Téléphone</h6>
                                            <div class="row mb-3">
                                                <div class="col-3">
                                                    <label class="form-label">Icône</label>
                                                    <input type="text" class="form-control" name="telephone_icone" list="liste-icones" value="<?= $g('telephone_icone', 'phone') ?>">
                                                </div>
                                                <div class="col-4">
                                                    <label class="form-label">Libellé</label>
                                                    <input type="text" class="form-control" name="label_telephone" value="<?= $g('label_telephone', 'Téléphone') ?>">
                                                </div>
                                                <div class="col-5">
                                                    <label class="form-label">Numéro</label>
                                                    <input type="text" class="form-control" name="telephone_texte" value="<?= $g('telephone_texte') ?>">
                                                </div>
                                            </div>
                                            <h6>Email</h6>
                                            <div class="row mb-3">
                                                <div class="col-3">
                                                    <label class="form-label">Icône</label>
                                                    <input type="text" class="form-control" name="email_icone" list="liste-icones" value="<?= $g('email_icone', 'email') ?>">
                                                </div>
                                                <div class="col-4">
                                                    <label class="form-label">Libellé</label>
                                                    <input type="text" class="form-control" name="label_email" value="<?= $g('label_email', 'Email') ?>">
                                                </div>
                                                <div class="col-5">
                                                    <label class="form-label">Adresse</label>
                                                    <input type="text" class="form-control" name="email_texte" value="<?= $g('email_texte') ?>">
                                                </div>
                                            </div>
                                            <h6>Horaires</h6>
                                            <div class="row mb-3">
                                                <div class="col-3">
                                                    <label class="form-label">Icône</label>
                                                    <input type="text" class="form-control" name="horaires_icone" list="liste-icones" value="<?= $g('horaires_icone', 'schedule') ?>">
                                                </div>
                                                <div class="col-4">
                                                    <label class="form-label">Libellé</label>
                                                    <input type="text" class="form-control" name="label_horaires" value="<?= $g('label_horaires', 'Horaires') ?>">
                                                </div>
                                                <div class="col-5">
                                                    <label class="form-label">Horaires</label>
                                                    <input type="text" class="form-control" name="horaires_texte" value="<?= $g('horaires_texte') ?>">
                                                </div>
                                            </div>
                                            <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collAvTitre">Titre du bloc avantages</button>
                                </h2>
                                <div id="collAvTitre" class="accordion-collapse collapse" data-bs-parent="#accordionTextes">
                                    <div class="accordion-body">
                                        <form method="POST" action="gestion_contacts.php">
                                            <input type="hidden" name="update_contenu" value="1">
                                            <div class="row mb-3">
                                                <div class="col-3">
                                                    <label class="form-label">Icône</label>
                                                    <input type="text" class="form-control" name="benefits_icone" list="liste-icones" value="<?= $g('benefits_icone', 'stars') ?>">
                                                </div>
                                                <div class="col-9">
                                                    <label class="form-label">Titre</label>
                                                    <input type="text" class="form-control" name="benefits_titre" value="<?= $g('benefits_titre', 'POURQUOI NOUS CONTACTER?') ?>">
                                                </div>
                                            </div>
                                            <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collFooter">Pied de page</button>
                                </h2>
                                <div id="collFooter" class="accordion-collapse collapse" data-bs-parent="#accordionTextes">
                                    <div class="accordion-body">
                                        <form method="POST" action="gestion_contacts.php">
                                            <input type="hidden" name="update_contenu" value="1">
                                            <div class="mb-3">
                                                <label class="form-label">Adresse</label>
                                                <input type="text" class="form-control" name="footer_adresse" value="<?= $g('footer_adresse') ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Texte de copyright</label>
                                                <input type="text" class="form-control" name="footer_copyright" value="<?= $g('footer_copyright') ?>">
                                            </div>
                                            <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collCarte">Carte Google Maps</button>
                                </h2>
                                <div id="collCarte" class="accordion-collapse collapse" data-bs-parent="#accordionTextes">
                                    <div class="accordion-body">
                                        <form method="POST" action="gestion_contacts.php">
                                            <input type="hidden" name="update_contenu" value="1">
                                            <div class="mb-3">
                                                <label class="form-label">Emplacement de la carte</label>
                                                <input type="text" class="form-control" name="map_emplacement" value="<?= $g('map_emplacement', 'Ebene Mauritius Tribeca Mall') ?>" placeholder="Ex. : Trianon, Mauritius">
                                                <div class="form-text">Saisissez une adresse ou le nom d'un lieu reconnaissable par Google Maps.</div>
                                            </div>
                                            <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── MODAL : Avantages ── -->
        <div class="modal fade" id="modalAvantages" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Bloc "Pourquoi nous contacter ?"</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <?php if ($avantagesList && $avantagesList->num_rows > 0): ?>
                            <?php while ($av = $avantagesList->fetch_assoc()): $id_av = (int)$av['id_avantage']; ?>
                            <div class="avantage-row">
                                <!-- Pastille icône live (mise à jour par JS via data-preview-target) -->
                                <span class="av-icon-preview" id="av-icon-<?= $id_av ?>">
                                    <i class="material-icons"><?= htmlspecialchars($av['icone']) ?></i>
                                </span>
                                <form method="POST" action="gestion_contacts.php" class="av-form">
                                    <input type="hidden" name="modifier_avantage" value="1">
                                    <input type="hidden" name="id_avantage" value="<?= $id_av ?>">
                                    <div class="av-field-icon">
                                        <input type="text" class="form-control form-control-sm" name="avantage_icone"
                                               list="liste-icones" value="<?= htmlspecialchars($av['icone']) ?>"
                                               data-preview-target="av-icon-<?= $id_av ?>">
                                    </div>
                                    <div class="av-field-texte">
                                        <input type="text" class="form-control form-control-sm" name="avantage_texte"
                                               value="<?= htmlspecialchars($av['texte']) ?>">
                                    </div>
                                    <button type="submit" class="av-btn-save">
                                        <i class="material-icons">save</i> Enregistrer
                                    </button>
                                </form>
                                <a href="?delete_avantage=<?= $id_av ?>"
                                   class="av-btn-delete"
                                   title="Supprimer cet avantage"
                                   onclick="return confirm('Supprimer cet avantage ?')">
                                    <i class="material-icons">delete</i>
                                </a>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="material-icons">stars</i>
                                <p>Aucun avantage pour le moment.</p>
                            </div>
                        <?php endif; ?>

                        <hr class="my-4">

                        <!-- ── Formulaire d'ajout — validation custom (novalidate) ── -->
                        <div class="avantage-add-section">
                            <h6>Ajouter un avantage</h6>
                            <form method="POST" action="gestion_contacts.php"
                                  id="formAjouterAvantage" novalidate
                                  class="row g-3 align-items-end">
                                <input type="hidden" name="ajouter_avantage" value="1">

                                <div class="col-4">
                                    <label class="form-label" for="av_icone_new">Icône</label>
                                    <input type="text" class="form-control" id="av_icone_new"
                                           name="avantage_icone" list="liste-icones"
                                           placeholder="check_circle" value="check_circle">
                                </div>

                                <div class="col-6">
                                    <label class="form-label" for="av_texte_new">Texte de l'avantage</label>
                                    <input type="text" class="form-control" id="av_texte_new"
                                           name="avantage_texte"
                                           placeholder="Ex : Livraison offerte"
                                           autocomplete="off"
                                           aria-describedby="av_texte_error">
                                    <div class="field-error" id="av_texte_error"
                                         role="alert" aria-live="polite"></div>
                                </div>

                                <div class="col-2 d-flex align-items-end">
                                    <button type="submit" class="btn btn-success w-100">Ajouter</button>
                                </div>
                            </form>
                        </div>

                    </div>
                </div>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // « Lire la suite / Réduire »
        document.querySelectorAll('.message-preview').forEach(function (p) {
            if (p.scrollWidth <= p.clientWidth + 1) return;
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn-read-more';
            btn.setAttribute('aria-expanded', 'false');
            btn.textContent = 'Lire la suite';
            btn.addEventListener('click', function () {
                var ouvert = p.classList.toggle('expanded');
                btn.textContent = ouvert ? 'Réduire' : 'Lire la suite';
                btn.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
            });
            p.after(btn);
        });

        // Aperçu live des icônes Material
        document.querySelectorAll('input[list="liste-icones"]').forEach(function (inp) {
            var targetId = inp.getAttribute('data-preview-target');
            if (targetId) {
                // Avantage-row : mise à jour de la pastille gauche
                inp.addEventListener('input', function () {
                    var pill = document.getElementById(targetId);
                    if (pill) {
                        var ic = pill.querySelector('.material-icons');
                        if (ic) ic.textContent = this.value.trim() || 'help_outline';
                    }
                });
                return; // pas de bulle inline pour ces champs
            }
            // Autres champs (formulaires accordéon) : icône inline
            var prev = document.createElement('i');
            prev.className = 'material-icons icon-preview';
            prev.setAttribute('aria-hidden', 'true');
            prev.textContent = inp.value.trim() || 'help_outline';
            inp.after(prev);
            inp.addEventListener('input', function () { prev.textContent = inp.value.trim() || 'help_outline'; });
        });

        // Auto-dismiss des notifications (4 s)
        var ok = document.querySelector('.alert-success-custom');
        if (ok) setTimeout(function () { ok.remove(); }, 4000);

        /* ── Validation custom : formulaire d'ajout d'avantage ──────────────
           Remplace la bulle native du navigateur par un message inline
           stylisé dans le système de design SuperCAR.
        ─────────────────────────────────────────────────────────────────── */
        (function () {
            var form = document.getElementById('formAjouterAvantage');
            if (!form) return;

            var inp = document.getElementById('av_texte_new');
            var err = document.getElementById('av_texte_error');

            function showErr(msg) {
                inp.classList.add('is-invalid-custom');
                err.innerHTML =
                    '<i class="material-icons" style="font-size:14px;vertical-align:-2px;flex-shrink:0">error_outline</i>'
                    + msg;
                inp.setAttribute('aria-invalid', 'true');
                inp.focus();
            }

            function clearErr() {
                inp.classList.remove('is-invalid-custom');
                err.textContent = '';
                inp.removeAttribute('aria-invalid');
            }

            form.addEventListener('submit', function (e) {
                clearErr();
                if (!inp.value.trim()) {
                    e.preventDefault();
                    showErr('Le texte de l\'avantage est obligatoire.');
                }
            });

            inp.addEventListener('input', function () {
                if (this.value.trim()) clearErr();
            });
        })();
    </script>
    <?php if ($ouvrir_modal): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var map = { textes: 'modalTextes', avantages: 'modalAvantages' };
            var id = map[<?= json_encode($ouvrir_modal) ?>];
            if (id) {
                var el = document.getElementById(id);
                if (el) new bootstrap.Modal(el).show();
            }
        });
    </script>
    <?php endif; ?>

</body>
</html>
