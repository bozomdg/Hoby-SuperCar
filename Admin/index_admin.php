<?php
require_once __DIR__ . '/../includes/session_config.php';
require_once '../connex.php';

// Vérifier si admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login_admin.php");
    exit();
}

// --- CONFIGURATION PAGINATION ---
$limite = 5; 
$page = isset($_GET['p']) ? intval($_GET['p']) : 1;
if ($page <= 0) $page = 1;
$debut = ($page - 1) * $limite;

// --- LOGIQUE DE SUPPRESSION SÉCURISÉE ---
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Pour éviter l'erreur de "données liées", on supprime d'abord les dépendances
    $del1 = $conn->prepare("DELETE FROM contact WHERE id_user = ?");
    $del1->bind_param("i", $id);
    $del1->execute();
    $del1->close();

    $del2 = $conn->prepare("DELETE FROM demande_d_essai WHERE id_user = ?");
    $del2->bind_param("i", $id);
    $del2->execute();
    $del2->close();

    $del3 = $conn->prepare("DELETE FROM login WHERE id_user = ?");
    $del3->bind_param("i", $id);
    $del3->execute();
    $del3->close();
    
    // Enfin, on supprime l'utilisateur
    $del4 = $conn->prepare("DELETE FROM utilisateurs WHERE id_user = ?");
    $del4->bind_param("i", $id);
    $delete = $del4->execute();
    $del4->close();
    
    if ($delete) {
        header("Location: index_admin.php?show_users=1&p=$page");
        exit();
    } else {
        $error_msg = "Erreur lors de la suppression : " . $conn->error;
    }
}

// --- DÉTECTION DE LA MIGRATION ---
// Les colonnes `contact.lu` / `contact.date_envoi` / `demande_d_essai.date_demande`
// sont ajoutées par Admin/schema_migration_dashboard.sql. Si la migration n'a pas
// encore été exécutée, le dashboard continue de fonctionner sans ces indicateurs.
$tables_ok = true;
$check = $conn->query("SHOW COLUMNS FROM contact LIKE 'lu'");
if (!$check || $check->num_rows === 0) {
    $tables_ok = false;
}

// --- COMPTEURS DE BASE ---
$voitures_total    = (int) $conn->query("SELECT COUNT(*) t FROM voitures")->fetch_assoc()['t'];
$voitures_dispo    = (int) $conn->query("SELECT COUNT(*) t FROM voitures WHERE status = 'disponible'")->fetch_assoc()['t'];
$voitures_indispo  = $voitures_total - $voitures_dispo;

$utilisateurs_total = (int) $conn->query("SELECT COUNT(*) t FROM utilisateurs u INNER JOIN login l ON u.id_user = l.id_user WHERE l.role = 'client'")->fetch_assoc()['t'];

$contacts_total = (int) $conn->query("SELECT COUNT(*) t FROM contact")->fetch_assoc()['t'];

$essais_total      = (int) $conn->query("SELECT COUNT(*) t FROM demande_d_essai")->fetch_assoc()['t'];
$essais_attente    = (int) $conn->query("SELECT COUNT(*) t FROM demande_d_essai WHERE statut = 'En cours' OR statut = 'En attente' OR statut IS NULL OR statut = ''")->fetch_assoc()['t'];
$essais_confirmes  = (int) $conn->query("SELECT COUNT(*) t FROM demande_d_essai WHERE statut = 'Confirmé'")->fetch_assoc()['t'];

// Clients inscrits depuis le début de la semaine (lundi)
$clients_semaine = (int) $conn->query("SELECT COUNT(*) t FROM utilisateurs WHERE date_inscription >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)")->fetch_assoc()['t'];

// Valeur du parc disponible (MUR)
$valeur_parc = (float) $conn->query("SELECT COALESCE(SUM(prix),0) t FROM voitures WHERE status = 'disponible'")->fetch_assoc()['t'];

// --- BANDEAU « À TRAITER » ---
// Véhicules indisponibles sans aucun essai actif (En attente / Confirmé)
$bloquees = [];
$resB = $conn->query("SELECT v.id_voiture, v.marque, v.modele
                      FROM voitures v
                      WHERE v.status = 'indisponible'
                        AND NOT EXISTS (
                            SELECT 1 FROM demande_d_essai d
                            WHERE d.id_voiture = v.id_voiture
                              AND (d.statut = 'En cours' OR d.statut = 'En attente' OR d.statut = 'Confirmé' OR d.statut IS NULL OR d.statut = '')
                        )
                      ORDER BY v.id_voiture DESC
                      LIMIT 4");
if ($resB) {
    while ($r = $resB->fetch_assoc()) $bloquees[] = $r;
}
$nb_bloquees = count($bloquees);

$contacts_non_lus = 0;
$prochains_essais = [];
if ($tables_ok) {
    $contacts_non_lus = (int) $conn->query("SELECT COUNT(*) t FROM contact WHERE lu = 0")->fetch_assoc()['t'];
    
    // --- AGENDA : PROCHAINS ESSAIS ---
    $resE = $conn->query("SELECT d.ref_demande, d.date_souhaite, d.heure, d.modele_souhaite, d.statut,
                                 CONCAT(u.prenom, ' ', u.nom) AS client, v.marque
                          FROM demande_d_essai d
                          LEFT JOIN utilisateurs u ON d.id_user = u.id_user
                          LEFT JOIN voitures v ON d.id_voiture = v.id_voiture
                          WHERE d.statut IN ('En cours', 'En attente', 'Confirmé')
                            AND d.date_souhaite >= CURDATE()
                          ORDER BY d.date_souhaite ASC, d.heure ASC
                          LIMIT 6");
    if ($resE) {
        while ($r = $resE->fetch_assoc()) $prochains_essais[] = $r;
    }
}

// --- RÉPARTITION PAR MARQUE ---
$marques = [];
$resM = $conn->query("SELECT marque, COUNT(*) total, SUM(status = 'disponible') dispo
                      FROM voitures
                      GROUP BY marque
                      ORDER BY total DESC
                      LIMIT 6");
if ($resM) {
    while ($r = $resM->fetch_assoc()) $marques[] = $r;
}
$marque_max = 1;
foreach ($marques as $m) $marque_max = max($marque_max, (int) $m['total']);

// --- STATISTIQUES ESSAIS PAR MARQUE (PLUS & MOINS ESSAYÉES) ---
// 1. Marques les plus essayées (top 3)
$marques_plus_essayees = [];
$resPlus = $conn->query("SELECT v.marque, COUNT(d.ref_demande) AS total_essais
                         FROM voitures v
                         INNER JOIN demande_d_essai d ON v.id_voiture = d.id_voiture
                         GROUP BY v.marque
                         ORDER BY total_essais DESC
                         LIMIT 3");
if ($resPlus) {
    while ($row = $resPlus->fetch_assoc()) {
        $marques_plus_essayees[] = $row;
    }
}

// 2. Marques les moins essayées (top 3 des plus faibles)
$marques_moins_essayees = [];
$resMoins = $conn->query("SELECT v.marque, COUNT(d.ref_demande) AS total_essais
                          FROM voitures v
                          LEFT JOIN demande_d_essai d ON v.id_voiture = d.id_voiture
                          GROUP BY v.marque
                          ORDER BY total_essais ASC, v.marque ASC
                          LIMIT 3");
if ($resMoins) {
    while ($row = $resMoins->fetch_assoc()) {
        $marques_moins_essayees[] = $row;
    }
}

// --- ACTIVITÉ 14 DERNIERS JOURS (essais + messages) ---
$act_essais = [];
$act_messages = [];
if ($tables_ok) {
    $resA = $conn->query("SELECT DATE(date_demande) d, COUNT(*) n
                          FROM demande_d_essai
                          WHERE date_demande IS NOT NULL AND date_demande >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
                          GROUP BY DATE(date_demande)");
    if ($resA) while ($r = $resA->fetch_assoc()) $act_essais[$r['d']] = (int) $r['n'];
    
    $resC = $conn->query("SELECT DATE(date_envoi) d, COUNT(*) n
                          FROM contact
                          WHERE date_envoi IS NOT NULL AND date_envoi >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
                          GROUP BY DATE(date_envoi)");
    if ($resC) while ($r = $resC->fetch_assoc()) $act_messages[$r['d']] = (int) $r['n'];
}
$activite = [];
$activite_max = 1;
for ($i = 13; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $e = $act_essais[$d] ?? 0;
    $m = $act_messages[$d] ?? 0;
    $activite_max = max($activite_max, $e, $m);
    $activite[] = ['date' => $d, 'jour' => date('d', strtotime($d)), 'essais' => $e, 'messages' => $m];
}

// --- DERNIERS CLIENTS INSCRITS ---
$derniers_clients = [];
$resU = $conn->query("SELECT u.id_user, u.nom, u.prenom, u.email, u.date_inscription
                      FROM utilisateurs u
                      INNER JOIN login l ON u.id_user = l.id_user
                      WHERE l.role = 'client'
                      ORDER BY u.id_user DESC
                      LIMIT 5");
if ($resU) {
    while ($r = $resU->fetch_assoc()) $derniers_clients[] = $r;
}

// --- DERNIÈRES ACTIONS (JOURNAL D'AUDIT) ---
// Nécessite Admin/schema_migration_audit.sql (table `logs_audit`).
$journal_ok = false;
$derniers_logs = [];
$verificationTableLogs = $conn->query("SHOW TABLES LIKE 'logs_audit'");
if ($verificationTableLogs && $verificationTableLogs->num_rows > 0) {
    $journal_ok = true;
    $resultatLogs = $conn->query("SELECT action, table_cible, libelle, acteur, date_action
                          FROM logs_audit
                          ORDER BY id_log DESC
                          LIMIT 5");
    if ($resultatLogs) {
        while ($r = $resultatLogs->fetch_assoc()) $derniers_logs[] = $r;
    }
}

// --- HELPERS D'AFFICHAGE ---
$jours_fr = [1 => 'Lun', 2 => 'Mar', 3 => 'Mer', 4 => 'Jeu', 5 => 'Ven', 6 => 'Sam', 7 => 'Dim'];
$mois_fr  = [1 => 'jan', 2 => 'fév', 3 => 'mar', 4 => 'avr', 5 => 'mai', 6 => 'juin', 7 => 'juil', 8 => 'août', 9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'déc'];

function statut_classe($statut) {
    switch ($statut) {
        case 'Confirmé':  return ['b-confirme', 'event_available'];
        case 'Terminé':   return ['b-termine', 'check_circle'];
        case 'Refusé':    return ['b-annule', 'cancel'];
        default:          return ['b-attente', 'schedule']; 
    }
}

function date_fr_court($date_sql) {
    global $jours_fr, $mois_fr;
    $ts = strtotime($date_sql);
    return $jours_fr[(int) date('N', $ts)] . ' ' . date('j', $ts) . ' ' . $mois_fr[(int) date('n', $ts)];
}

$afficher_clients = isset($_GET['show_users']) && $_GET['show_users'] == '1';
$nombre_pages = ceil($utilisateurs_total / $limite);

// Part du parc disponible pour le donut
$pct_dispo = $voitures_total > 0 ? round($voitures_dispo / $voitures_total * 100) : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SuperCAR | Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/material-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/ADMIN CSS/index_admin.css">
    <link rel="stylesheet" href="../assets/css/ADMIN CSS/admin-responsive.css">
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
            <a href="index_admin.php" class="<?= !$afficher_clients ? 'active' : '' ?>"><i class="material-icons">dashboard</i> Pannel admin</a>
            <a href="statistiques.php"><i class="material-icons">analytics</i> Statistiques</a>
            <a href="gestion_index.php"><i class="material-icons">home</i> Accueil</a>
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
            <div>
                <h1 class="page-title">Tableau de bord</h1>
                <p class="page-subtitle">Vue d'ensemble de votre activité</p>
            </div>
            <div class="date-pill"><?= date('d/m/Y') ?></div>
        </div>

        <?php if (!$tables_ok): ?>
            <div class="migration-note">
                <i class="material-icons">info</i>
                <div>
                    <strong>Migration manquante :</strong> exécutez <code>Admin/schema_migration_dashboard.sql</code> sur la base
                    pour activer les messages non lus et le graphique d'activité.
                </div>
            </div>
        <?php endif; ?>

        <!-- ═══ BANDEAU « À TRAITER » ═══ -->
        <?php $nb_alertes = $essais_attente + $contacts_non_lus + $nb_bloquees; ?>
        <?php if ($nb_alertes > 0): ?>
            <div class="alerte-bandeau">
                <div class="alerte-titre">
                    <i class="material-icons">notification_important</i> À traiter
                    <span class="alerte-count"><?= $nb_alertes ?></span>
                </div>
                <div class="alerte-items">
                    <?php if ($essais_attente > 0): ?>
                        <a href="gestion_essais.php?filter_statut=En cours" class="alerte-item">
                            <i class="material-icons">pending_actions</i>
                            <span class="alerte-texte"><strong><?= $essais_attente ?></strong> essai<?= $essais_attente > 1 ? 's' : '' ?> en cours de traitement</span>
                            <i class="material-icons alerte-chevron">chevron_right</i>
                        </a>
                    <?php endif; ?>
                    <?php if ($contacts_non_lus > 0): ?>
                        <a href="gestion_contacts.php" class="alerte-item">
                            <i class="material-icons">mark_email_unread</i>
                            <span class="alerte-texte"><strong><?= $contacts_non_lus ?></strong> message<?= $contacts_non_lus > 1 ? 's' : '' ?> non lu<?= $contacts_non_lus > 1 ? 's' : '' ?></span>
                            <i class="material-icons alerte-chevron">chevron_right</i>
                        </a>
                    <?php endif; ?>
                    <?php if ($nb_bloquees > 0): ?>
                        <a href="gestion_voiture.php" class="alerte-item">
                            <i class="material-icons">report_problem</i>
                            <span class="alerte-texte"><strong><?= $nb_bloquees ?></strong> véhicule<?= $nb_bloquees > 1 ? 's' : '' ?> indisponible<?= $nb_bloquees > 1 ? 's' : '' ?> sans essai actif</span>
                            <i class="material-icons alerte-chevron">chevron_right</i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="alerte-bandeau alerte-ok">
                <div class="alerte-titre">
                    <i class="material-icons">task_alt</i> Tout est à jour
                </div>
                <div class="alerte-items">
                    <span class="alerte-texte">Aucune demande à traiter, aucun message non lu, flotte cohérente.</span>
                </div>
            </div>
        <?php endif; ?>

        <!-- ═══ CARTES KPI ═══ -->
        <div class="row g-3 mt-1">
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="gestion_voiture.php" class="stat-card">
                    <div class="stat-top"><div class="stat-icon-wrap"><i class="material-icons">directions_car</i></div></div>
                    <div class="stat-number"><?= $voitures_total ?></div>
                    <div class="stat-label">Véhicules</div>
                    <div class="kpi-sub">
                        <div class="mini-bar">
                            <div class="mini-bar-dispo" style="width: <?= $pct_dispo ?>%;"></div>
                        </div>
                        <span class="kpi-sub-text"><span class="dot dot-green"></span><?= $voitures_dispo ?> dispo · <?= $voitures_indispo ?> indispo</span>
                    </div>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="index_admin.php?show_users=1" class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon-wrap"><i class="material-icons">people</i></div>
                        <?php if ($clients_semaine > 0): ?><span class="kpi-pill kpi-pill-green">+<?= $clients_semaine ?> cette semaine</span><?php endif; ?>
                    </div>
                    <div class="stat-number"><?= $utilisateurs_total ?></div>
                    <div class="stat-label">Clients</div>
                    <div class="kpi-sub">
                        <span class="kpi-sub-text"><span class="dot dot-orange"></span><?= $essais_total ?> essais demandés au total</span>
                    </div>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="gestion_contacts.php" class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon-wrap"><i class="material-icons">chat_bubble</i></div>
                        <?php if ($contacts_non_lus > 0): ?><span class="kpi-pill kpi-pill-orange"><?= $contacts_non_lus ?> non lu<?= $contacts_non_lus > 1 ? 's' : '' ?></span><?php endif; ?>
                    </div>
                    <div class="stat-number"><?= $contacts_total ?></div>
                    <div class="stat-label">Messages</div>
                    <div class="kpi-sub">
                        <span class="kpi-sub-text"><span class="dot <?= $contacts_non_lus > 0 ? 'dot-orange' : 'dot-green' ?>"></span><?= $contacts_non_lus > 0 ? 'Des messages attendent une réponse' : 'Tous les messages sont traités' ?></span>
                    </div>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="gestion_essais.php" class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon-wrap"><i class="material-icons">speed</i></div>
                        <?php if ($essais_attente > 0): ?><span class="kpi-pill kpi-pill-orange"><?= $essais_attente ?> en cours</span><?php endif; ?>
                    </div>
                    <div class="stat-number"><?= $essais_total ?></div>
                    <div class="stat-label">Essais</div>
                    <div class="kpi-sub">
                        <span class="kpi-sub-text"><span class="dot dot-blue"></span><?= $essais_confirmes ?> confirmé<?= $essais_confirmes > 1 ? 's' : '' ?> · <?= $essais_attente ?> en cours</span>
                    </div>
                </a>
            </div>
        </div>

        <!-- ═══ AGENDA + FLOTTE ═══ -->
        <div class="row g-3 mt-1">
            <div class="col-12 col-lg-8">
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h3 class="dash-card-title"><i class="material-icons">event</i> Prochains essais</h3>
                        <a href="gestion_essais.php" class="dash-card-link">Tout voir <i class="material-icons">arrow_forward</i></a>
                    </div>
                    <?php if (empty($prochains_essais)): ?>
                        <div class="empty-mini">
                            <i class="material-icons">event_busy</i>
                            <p>Aucun essai à venir pour le moment.</p>
                            <span>Les nouvelles demandes d'essai apparaîtront ici.</span>
                        </div>
                    <?php else: ?>
                        <div class="agenda-list">
                            <?php foreach ($prochains_essais as $e):
                                list($badge_classe, $badge_icon) = statut_classe($e['statut']); ?>
                                <a href="gestion_essais.php" class="agenda-row">
                                    <div class="agenda-date">
                                        <span class="agenda-day"><?= date('d', strtotime($e['date_souhaite'])) ?></span>
                                        <span class="agenda-month"><?= $mois_fr[(int) date('n', strtotime($e['date_souhaite']))] ?></span>
                                    </div>
                                    <div class="agenda-info">
                                        <div class="agenda-modele"><?= htmlspecialchars($e['modele_souhaite'] ?: ($e['marque'] ?: 'Véhicule')) ?></div>
                                        <div class="agenda-client">
                                            <i class="material-icons">person</i> <?= htmlspecialchars($e['client'] ?: 'Client') ?>
                                            · <i class="material-icons">schedule</i> <?= $e['heure'] ? date('H:i', strtotime($e['heure'])) : '--:--' ?>
                                        </div>
                                    </div>
                                    <span class="badge-statut <?= $badge_classe ?>"><i class="material-icons"><?= $badge_icon ?></i> <?= htmlspecialchars($e['statut'] ?: 'En cours') ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h3 class="dash-card-title"><i class="material-icons">directions_car</i> État de la flotte</h3>
                    </div>
                    <div class="flotte-flex">
                        <div class="donut" style="--pct: <?= $pct_dispo ?>;" role="img" aria-label="Flotte : <?= $pct_dispo ?>% de véhicules disponibles">
                            <div class="donut-center">
                                <span class="donut-pct"><?= $pct_dispo ?>%</span>
                                <span class="donut-label">disponibles</span>
                            </div>
                        </div>
                        <div class="flotte-legend">
                            <div class="legend-item"><span class="dot dot-orange"></span> Disponibles <strong><?= $voitures_dispo ?></strong></div>
                            <div class="legend-item"><span class="dot dot-gray"></span> Indisponibles <strong><?= $voitures_indispo ?></strong></div>
                            <div class="valeur-parc">
                                <i class="material-icons">payments</i>
                                <div>
                                    <span class="valeur-label">Valeur du parc dispo</span>
                                    <span class="valeur-montant"><?= number_format($valeur_parc, 0, ',', ' ') ?> MUR</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="marques-list">
                        <?php foreach ($marques as $m): ?>
                            <div class="marque-row">
                                <span class="marque-nom"><?= htmlspecialchars($m['marque'] ?: 'Autre') ?></span>
                                <div class="marque-bar"><div style="width: <?= round($m['total'] / $marque_max * 100) ?>%;"></div></div>
                                <span class="marque-count"><?= (int) $m['total'] ?> <small>(<?= (int) $m['dispo'] ?> dispo)</small></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══ MARQUES LES PLUS ET LES MOINS ESSAYÉES ═══ -->
        <div class="row g-3 mt-1">
            <!-- Marques les plus essayées -->
            <div class="col-12 col-lg-6">
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h3 class="dash-card-title">
                            <i class="material-icons" style="color: #16a34a;">trending_up</i> Marques les plus essayées
                        </h3>
                        <a href="statistiques.php" class="dash-card-link">Voir les stats <i class="material-icons">arrow_forward</i></a>
                    </div>
                    <?php if (empty($marques_plus_essayees)): ?>
                        <div class="empty-mini">
                            <p>Aucun essai enregistré pour le moment.</p>
                        </div>
                    <?php else: ?>
                        <div class="marques-list">
                            <?php foreach ($marques_plus_essayees as $index => $m): ?>
                                <div class="marque-row">
                                    <span class="marque-nom">#<?= $index + 1 ?> <?= htmlspecialchars($m['marque']) ?></span>
                                    <div class="marque-bar">
                                        <div style="width: <?= round(($m['total_essais'] / max(1, $marques_plus_essayees[0]['total_essais'])) * 100) ?>%; background: #16a34a;"></div>
                                    </div>
                                    <span class="marque-count"><strong><?= $m['total_essais'] ?></strong> essai<?= $m['total_essais'] > 1 ? 's' : '' ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Marques les moins essayées -->
            <div class="col-12 col-lg-6">
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h3 class="dash-card-title">
                            <i class="material-icons" style="color: #dc2626;">trending_down</i> Marques les moins essayées
                        </h3>
                        <a href="statistiques.php" class="dash-card-link">Voir les stats <i class="material-icons">arrow_forward</i></a>
                    </div>
                    <?php if (empty($marques_moins_essayees)): ?>
                        <div class="empty-mini">
                            <p>Aucune marque trouvée.</p>
                        </div>
                    <?php else: ?>
                        <div class="marques-list">
                            <?php foreach ($marques_moins_essayees as $m): ?>
                                <div class="marque-row">
                                    <span class="marque-nom"><?= htmlspecialchars($m['marque']) ?></span>
                                    <div class="marque-bar">
                                        <div style="width: <?= max(10, round(($m['total_essais'] / max(1, $marques_plus_essayees[0]['total_essais'] ?? 1)) * 100)) ?>%; background: #dc2626;"></div>
                                    </div>
                                    <span class="marque-count"><strong><?= $m['total_essais'] ?></strong> essai<?= $m['total_essais'] > 1 ? 's' : '' ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ═══ ACTIVITÉ RÉCENTE + DERNIERS CLIENTS ═══ -->
        <div class="row g-3 mt-1">
            <div class="col-12 col-lg-8">
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h3 class="dash-card-title"><i class="material-icons">insights</i> Activité des 14 derniers jours</h3>
                        <div class="chart-legend">
                            <span><span class="dot dot-orange"></span> Essais</span>
                            <span><span class="dot dot-dark"></span> Messages</span>
                        </div>
                    </div>
                    <?php if (!$tables_ok): ?>
                        <div class="empty-mini">
                            <i class="material-icons">info</i>
                            <p>Graphique indisponible.</p>
                            <span>Exécutez la migration SQL pour activer l'activité par date.</span>
                        </div>
                    <?php else: ?>
                        <div class="activity-chart" role="img" aria-label="Activité des 14 derniers jours : essais et messages reçus par jour">
                            <?php foreach ($activite as $a): ?>
                                <div class="bar-col" title="<?= date_fr_court($a['date']) ?> : <?= $a['essais'] ?> essai(s), <?= $a['messages'] ?> message(s)">
                                    <div class="bar-pair">
                                        <div class="bar bar-essais" style="height: <?= round($a['essais'] / $activite_max * 100) ?>%;"></div>
                                        <div class="bar bar-messages" style="height: <?= round($a['messages'] / $activite_max * 100) ?>%;"></div>
                                    </div>
                                    <span class="bar-day"><?= $a['jour'] ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h3 class="dash-card-title"><i class="material-icons">person_add</i> Derniers clients</h3>
                        <a href="index_admin.php?show_users=1" class="dash-card-link">Tout voir <i class="material-icons">arrow_forward</i></a>
                    </div>
                    <?php if (empty($derniers_clients)): ?>
                        <div class="empty-mini">
                            <i class="material-icons">person_off</i>
                            <p>Aucun client inscrit.</p>
                        </div>
                    <?php else: ?>
                        <div class="clients-mini-list">
                            <?php foreach ($derniers_clients as $c): ?>
                                <div class="client-mini">
                                    <div class="client-avatar"><?= strtoupper(substr($c['prenom'] ?? 'U', 0, 1) . substr($c['nom'] ?? 'U', 0, 1)) ?></div>
                                    <div class="client-info">
                                        <span class="client-nom"><?= htmlspecialchars($c['prenom'] . ' ' . $c['nom']) ?></span>
                                        <span class="client-email"><?= htmlspecialchars($c['email']) ?></span>
                                    </div>
                                    <span class="client-date">
                                        <?= !empty($c['date_inscription']) ? date('d/m/y', strtotime($c['date_inscription'])) : '---' ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ═══ DERNIÈRES ACTIONS (JOURNAL D'AUDIT) ═══ -->
        <?php if ($journal_ok): ?>
        <div class="row g-3 mt-1">
            <div class="col-12">
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h3 class="dash-card-title"><i class="material-icons">history</i> Dernières actions</h3>
                        <a href="journal.php" class="dash-card-link">Tout voir <i class="material-icons">arrow_forward</i></a>
                    </div>
                    <?php if (empty($derniers_logs)): ?>
                        <div class="empty-mini">
                            <i class="material-icons">history</i>
                            <p>Aucune action enregistrée pour le moment.</p>
                            <span>Chaque ajout, modification ou suppression apparaîtra ici.</span>
                        </div>
                    <?php else: ?>
                        <div class="audit-mini-list">
                            <?php foreach ($derniers_logs as $l):
                                $cls_audit = 'audit-' . $l['action'];
                                $ic_audit = $l['action'] === 'ajout' ? 'add_circle' : ($l['action'] === 'modification' ? 'edit' : 'delete_forever');
                            ?>
                                <a href="journal.php" class="audit-row">
                                    <span class="audit-badge <?= $cls_audit ?>"><i class="material-icons"><?= $ic_audit ?></i><?= ucfirst($l['action']) ?></span>
                                    <span class="audit-info">
                                        <span class="audit-libelle"><?= htmlspecialchars($l['libelle']) ?></span>
                                        <span class="audit-meta"><code><?= htmlspecialchars($l['table_cible']) ?></code> · <?= htmlspecialchars($l['acteur']) ?></span>
                                    </span>
                                    <span class="audit-temps"><?= date_fr_court($l['date_action']) ?> · <?= date('H:i', strtotime($l['date_action'])) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ═══ ACTIONS RAPIDES ═══ -->
        <div class="welcome-banner">
            <div class="welcome-text">
                <h4>Actions rapides</h4>
                <p>Gérez votre flotte, vos clients et vos interactions depuis ce tableau de bord.</p>
            </div>
            <div class="welcome-links">
                <a href="gestion_voiture.php" class="primary"><i class="material-icons">add</i> Ajouter un véhicule</a>
                <a href="gestion_essais.php?filter_statut=En cours" class="secondary"><i class="material-icons">pending_actions</i> Traiter les essais</a>
                <a href="gestion_contacts.php" class="secondary"><i class="material-icons">mail</i> Voir les messages</a>
            </div>
        </div>

        <?php if ($afficher_clients): ?>
            <div class="custom-table-card mt-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 style="font-weight: 700; margin: 0;">Gestion des Clients</h5>
                    <a href="index_admin.php" class="btn btn-sm btn-light">Fermer</a>
                </div>
                
                <?php if(isset($error_msg)): ?>
                    <div class="alert alert-danger mb-3"><?= $error_msg ?></div>
                <?php endif; ?>

                <div class="table-responsive">
                    <table class="table user-table">
                        <thead>
                            <tr style="font-size: 0.75rem; color: #6c757d; text-transform: uppercase;">
                                <th>ID</th>
                                <th>Nom Complet</th>
                                <th>Email</th>
                                <th>Inscrit le</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $res = $conn->query("SELECT u.* FROM utilisateurs u 
                                               INNER JOIN login l ON u.id_user = l.id_user 
                                               WHERE l.role = 'client' 
                                               ORDER BY u.id_user DESC 
                                               LIMIT $limite OFFSET $debut");
                            while($u = $res->fetch_assoc()): ?>
                            <tr>
                                <td><span class="id-badge">#<?= $u['id_user'] ?></span></td>
                                <td style="font-weight: 500;"><?= strtoupper($u['nom']) ?> <?= htmlspecialchars($u['prenom']) ?></td>
                                <td style="color: #6c757d;"><?= htmlspecialchars($u['email']) ?></td>
                                <td style="font-size: 0.9rem; color: #6c757d;">
                                    <?= !empty($u['date_inscription']) ? date('d/m/Y', strtotime($u['date_inscription'])) : '---' ?>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-2">
                                        <a href="index_admin.php?id=<?= $u['id_user'] ?>&action=delete&show_users=1&p=<?= $page ?>" 
                                           onclick="return confirm('Confirmer la suppression définitive ?')" 
                                           class="action-btn btn-del" title="Supprimer">
                                            <i class="material-icons" style="font-size: 18px;">delete_outline</i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <div class="pagination-container">
                    <?php for($i = 1; $i <= $nombre_pages; $i++): ?>
                        <a href="index_admin.php?show_users=1&p=<?= $i ?>" class="page-link-custom <?= ($i == $page) ? 'active' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>

</body>
</html>
