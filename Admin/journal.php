<?php
require_once __DIR__ . '/../includes/session_config.php';
require_once 'connex.php';

// Vérifier si admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login_admin.php");
    exit();
}

// --- HELPERS ---------------------------------------------------------
function journal_date_fr(?string $dt): string {
    if (!$dt) return '—';
    $ts = strtotime($dt);
    if ($ts === false) return '—';
    return date('d/m/Y', $ts) . ' à ' . date('H:i:s', $ts);
}

// Version compacte (sans secondes) pour le tableau
function journal_date_courte(?string $dt): string {
    if (!$dt) return '—';
    $ts = strtotime($dt);
    if ($ts === false) return '—';
    return date('d/m/Y', $ts) . ' à ' . date('H:i', $ts);
}

// Construit un lien vers la page en conservant les filtres courants
function journal_url(array $modifs): string {
    $params = $_GET;
    foreach ($modifs as $cle => $valeur) {
        if ($valeur === null || $valeur === '') {
            unset($params[$cle]);
        } else {
            $params[$cle] = $valeur;
        }
    }
    unset($params['clear'], $params['msg']);
    return 'journal.php' . ($params ? '?' . http_build_query($params) : '');
}

// --- ACTION : VIDER LE JOURNAL --------------------------------------
if (isset($_GET['clear'])) {
    $conn->query("DELETE FROM logs_audit");
    header("Location: journal.php?msg=cleared");
    exit();
}

// --- TABLE DISPONIBLE ? (migration non exécutée ?) -------------------
$journal_dispo = false;
$chk = $conn->query("SHOW TABLES LIKE 'logs_audit'");
if ($chk && $chk->num_rows > 0) {
    $journal_dispo = true;
}

// --- FILTRES ---------------------------------------------------------
$actions_valides = ['ajout', 'modification', 'suppression'];
$action = (isset($_GET['action']) && in_array($_GET['action'], $actions_valides, true)) ? $_GET['action'] : '';
$table  = isset($_GET['table']) ? trim($_GET['table']) : '';
$acteur = isset($_GET['acteur']) ? trim($_GET['acteur']) : '';
$q      = isset($_GET['q']) ? trim($_GET['q']) : '';

$du = isset($_GET['du']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['du']) ? $_GET['du'] : '';
$au = isset($_GET['au']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['au']) ? $_GET['au'] : '';

// --- CONSTRUCTION DE LA REQUÊTE (préparée) ---------------------------
$conditions = [];
$types = '';
$params = [];

if ($action !== '') { $conditions[] = "action = ?";       $types .= 's'; $params[] = $action; }
if ($table !== '')  { $conditions[] = "table_cible = ?";  $types .= 's'; $params[] = $table; }
if ($acteur !== '') { $conditions[] = "acteur = ?";       $types .= 's'; $params[] = $acteur; }
if ($du !== '')     { $conditions[] = "date_action >= ?"; $types .= 's'; $params[] = $du . ' 00:00:00'; }
if ($au !== '')     { $conditions[] = "date_action <= ?"; $types .= 's'; $params[] = $au . ' 23:59:59'; }
if ($q !== '') {
    $conditions[] = "(libelle LIKE ? OR acteur LIKE ? OR id_enregistrement LIKE ?)";
    $types .= 'sss';
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

$par_page = 50;
$total_filtre = 0;
$logs = [];
$tables_connues = [];
$acteurs_connus = [];
$comptes = ['ajout' => 0, 'modification' => 0, 'suppression' => 0];
$total_general = 0;

if ($journal_dispo) {
    // Total (avec filtres) + pagination
    $stmt = $conn->prepare("SELECT COUNT(*) t FROM logs_audit$where");
    if ($stmt) {
        if ($types !== '') $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $total_filtre = (int) $stmt->get_result()->fetch_assoc()['t'];
        $stmt->close();
    }

    $nb_pages = max(1, (int) ceil($total_filtre / $par_page));
    $page = isset($_GET['p']) ? max(1, intval($_GET['p'])) : 1;
    if ($page > $nb_pages) $page = $nb_pages;
    $offset = ($page - 1) * $par_page;

    $stmt = $conn->prepare("SELECT * FROM logs_audit$where ORDER BY id_log DESC LIMIT ? OFFSET ?");
    if ($stmt) {
        $types_page = $types . 'ii';
        $params_page = array_merge($params, [$par_page, $offset]);
        $stmt->bind_param($types_page, ...$params_page);
        $stmt->execute();
        $logs = $stmt->get_result();
        $stmt->close();
    }

    // Comptes par action (non filtrés) pour les puces
    $res = $conn->query("SELECT action, COUNT(*) t FROM logs_audit GROUP BY action");
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $comptes[$r['action']] = (int) $r['t'];
            $total_general += (int) $r['t'];
        }
    }

    // Listes déroulantes
    $res = $conn->query("SELECT DISTINCT table_cible FROM logs_audit ORDER BY table_cible");
    if ($res) while ($r = $res->fetch_assoc()) $tables_connues[] = $r['table_cible'];
    $res = $conn->query("SELECT DISTINCT acteur FROM logs_audit ORDER BY acteur LIMIT 300");
    if ($res) while ($r = $res->fetch_assoc()) $acteurs_connus[] = $r['acteur'];
} else {
    $nb_pages = 1;
    $page = 1;
}

$libelles_msg = [
    'cleared' => 'Journal d\'audit vidé.',
];
$msg_cle = $_GET['msg'] ?? null;

$libelles_action = [
    'ajout'        => ['Ajout', 'badge-ajout', 'add_circle'],
    'modification' => ['Modification', 'badge-modif', 'edit'],
    'suppression'  => ['Suppression', 'badge-supp', 'delete'],
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SuperCAR | Journal d'audit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/material-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/ADMIN CSS/journal.css">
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
            <a href="gestion_essais.php"><i class="material-icons">event</i> Essais</a>
            <a href="journal.php" class="active"><i class="material-icons">history</i> Journal</a>
            <div class="nav-section-label">Site</div>
            <a href="../index.php" target="_blank"><i class="material-icons">open_in_new</i> Voir le site</a>
        </nav>
        <div class="sidebar-footer">
            <a href="logout.php"><i class="material-icons">logout</i> Déconnexion</a>
        </div>
    </div>

    <div class="main-content">
        <div class="page-header">
            <div>
                <h1 class="page-title">Journal d'audit</h1>
                <p class="page-subtitle">Logs de : tous les ajouts, modifications et suppressions du site</p>
            </div>
            <?php if ($journal_dispo): ?>
                <span class="count-pill"><?= $total_general ?> entrée(s)</span>
            <?php endif; ?>
        </div>

        <?php if ($msg_cle && isset($libelles_msg[$msg_cle])): ?>
            <div class="alert-success-custom" role="status">
                <i class="material-icons" aria-hidden="true">check_circle</i>
                <?= htmlspecialchars($libelles_msg[$msg_cle]) ?>
                <button type="button" class="alert-close" aria-label="Fermer la notification" onclick="this.parentElement.remove()">&times;</button>
            </div>
        <?php endif; ?>

        <?php if (!$journal_dispo): ?>

            <div class="table-card">
                <div class="empty-state">
                    <i class="material-icons">construction</i>
                    <p>La table du journal d'audit n'existe pas encore.</p>
                    <span class="empty-hint">Exécutez <code>Admin/schema_migration_audit.sql</code> sur la base <code>supercar</code> pour l'activer.</span>
                </div>
            </div>

        <?php else: ?>

            <!-- PUCES D'ACTION (filtres) -->
            <div class="filter-bar">
                <a href="<?= htmlspecialchars(journal_url(['action' => null, 'p' => null])) ?>" class="filter-btn <?= $action === '' ? 'active' : '' ?>">
                    Tout <span class="chip-count"><?= $total_general ?></span>
                </a>
                <a href="<?= htmlspecialchars(journal_url(['action' => 'ajout', 'p' => null])) ?>" class="filter-btn <?= $action === 'ajout' ? 'active' : '' ?>">
                    <i class="material-icons">add_circle</i> Ajouts <span class="chip-count"><?= $comptes['ajout'] ?></span>
                </a>
                <a href="<?= htmlspecialchars(journal_url(['action' => 'modification', 'p' => null])) ?>" class="filter-btn <?= $action === 'modification' ? 'active' : '' ?>">
                    <i class="material-icons">edit</i> Modifications <span class="chip-count"><?= $comptes['modification'] ?></span>
                </a>
                <a href="<?= htmlspecialchars(journal_url(['action' => 'suppression', 'p' => null])) ?>" class="filter-btn <?= $action === 'suppression' ? 'active' : '' ?>">
                    <i class="material-icons">delete</i> Suppressions <span class="chip-count"><?= $comptes['suppression'] ?></span>
                </a>
            </div>

            <!-- FILTRES AVANCÉS -->
            <form method="GET" action="journal.php" class="filters-form">
                <div class="ff-field ff-search">
                    <label for="f-q">Rechercher</label>
                    <div class="ff-input-wrap">
                        <input type="text" id="f-q" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Véhicule, message, acteur, n° d'id…">
                    </div>
                </div>
                <div class="ff-field">
                    <label for="f-table">Table</label>
                    <select id="f-table" name="table">
                        <option value="">Toutes</option>
                        <?php foreach ($tables_connues as $t): ?>
                            <option value="<?= htmlspecialchars($t) ?>" <?= $table === $t ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="ff-field">
                    <label for="f-acteur">Acteur</label>
                    <select id="f-acteur" name="acteur">
                        <option value="">Tous</option>
                        <?php foreach ($acteurs_connus as $a): ?>
                            <option value="<?= htmlspecialchars($a) ?>" <?= $acteur === $a ? 'selected' : '' ?>><?= htmlspecialchars($a) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="ff-field">
                    <label for="f-du">Du</label>
                    <input type="date" id="f-du" name="du" value="<?= htmlspecialchars($du) ?>">
                </div>
                <div class="ff-field">
                    <label for="f-au">Au</label>
                    <input type="date" id="f-au" name="au" value="<?= htmlspecialchars($au) ?>">
                </div>
                <?php if ($action !== ''): ?>
                    <input type="hidden" name="action" value="<?= htmlspecialchars($action) ?>">
                <?php endif; ?>
                <div class="ff-actions">
                    <button type="submit" class="btn-apply"><i class="material-icons">filter_list</i> Appliquer</button>
                    <a href="journal.php" class="btn-reset"><i class="material-icons">restart_alt</i> Réinitialiser</a>
                </div>
            </form>

            <!-- BARRE D'ACTIONS -->
            <div class="journal-toolbar">
                <span class="toolbar-info">
                    <i class="material-icons">fact_check</i>
                    <?= $total_filtre ?> entrée(s) correspondante(s)
                    <?php if ($total_filtre !== $total_general): ?>
                        <span class="toolbar-total">sur <?= $total_general ?> au total</span>
                    <?php endif; ?>
                </span>
                <?php if ($total_general > 0): ?>
                    <a href="?clear=1" class="btn-clear" onclick="return confirm('Vider définitivement tout le journal d\'audit ? Cette action est irréversible.');">
                        <i class="material-icons">delete_sweep</i> Vider le journal
                    </a>
                <?php endif; ?>
            </div>

            <!-- TABLEAU -->
            <div class="table-card">
                <?php if ($logs && $logs->num_rows > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date / Heure</th>
                                <th>Acteur</th>
                                <th>Action</th>
                                <th>Table</th>
                                <th>Enregistrement</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($log = $logs->fetch_assoc()):
                                [$lbl_action, $cls_action, $ic_action] = $libelles_action[$log['action']] ?? ['?', 'badge-neutre', 'help_outline'];
                            ?>
                                <tr>
                                    <td class="cell-date">
                                        <span class="date-long"><?= journal_date_courte($log['date_action']) ?></span>
                                    </td>
                                    <td>
                                        <div class="acteur-cell">
                                            <i class="material-icons" aria-hidden="true"><?= $log['acteur'] === 'Système' ? 'smart_toy' : 'person' ?></i>
                                            <span class="acteur-nom"><?= htmlspecialchars($log['acteur']) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge-action <?= $cls_action ?>">
                                            <i class="material-icons"><?= $ic_action ?></i><?= $lbl_action ?>
                                        </span>
                                    </td>
                                    <td><span class="table-tag"><?= htmlspecialchars($log['table_cible']) ?></span></td>
                                    <td>
                                        <div class="log-libelle"><?= htmlspecialchars($log['libelle']) ?></div>
                                        <div class="log-id">#<?= htmlspecialchars($log['id_enregistrement']) ?> · log #<?= (int) $log['id_log'] ?></div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>

                    <?php if ($nb_pages > 1): ?>
                        <div class="pagination-bar">
                            <?php if ($page > 1): ?>
                                <a href="<?= htmlspecialchars(journal_url(['p' => $page - 1 > 1 ? $page - 1 : null])) ?>" class="page-link-custom">
                                    <i class="material-icons">chevron_left</i> Précédent
                                </a>
                            <?php endif; ?>
                            <span class="page-info">Page <?= $page ?> sur <?= $nb_pages ?></span>
                            <?php if ($page < $nb_pages): ?>
                                <a href="<?= htmlspecialchars(journal_url(['p' => $page + 1])) ?>" class="page-link-custom">
                                    Suivant <i class="material-icons">chevron_right</i>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                <?php else: ?>
                    <div class="empty-state">
                        <i class="material-icons">search_off</i>
                        <p>Aucune entrée<?= ($action || $table || $acteur || $du || $au || $q) ? ' pour ces filtres' : ' pour le moment' ?>.</p>
                        <?php if ($action || $table || $acteur || $du || $au || $q): ?>
                            <a href="journal.php" class="btn-reset"><i class="material-icons">restart_alt</i> Réinitialiser les filtres</a>
                        <?php else: ?>
                            <span class="empty-hint">Chaque ajout, modification ou suppression sur le site apparaîtra ici automatiquement.</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-dismiss des notifications (4 s)
        var okAlert = document.querySelector('.alert-success-custom');
        if (okAlert) setTimeout(function () { okAlert.remove(); }, 4000);
    </script>

</body>
</html>
