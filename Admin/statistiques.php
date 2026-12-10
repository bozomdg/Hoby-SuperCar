<?php
require_once __DIR__ . '/../includes/session_config.php';
require_once __DIR__ . '/../connex.php';

// Vérifier si l'utilisateur est connecté et est admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login_admin.php");
    exit();
}

// Nombre total d'essais demandés
$total_essais = (int) $conn->query("SELECT COUNT(*) AS total FROM demande_d_essai")->fetch_assoc()['total'];

//  Récupérer toutes les marques et leur nombre d'essais

$marques = [];
$sql = "SELECT v.marque, COUNT(d.ref_demande) AS total_essais
        FROM voitures v
        LEFT JOIN demande_d_essai d ON v.id_voiture = d.id_voiture
        GROUP BY v.marque
        ORDER BY total_essais DESC, v.marque ASC";

$resultat = $conn->query($sql);
if ($resultat) {
    while ($ligne = $resultat->fetch_assoc()) {
        $marques[] = [
            'marque'       => $ligne['marque'],
            'total_essais' => (int) $ligne['total_essais']
        ];
    }
}

//  Marques les plus essayées 
$marques_plus_essayees = array_slice($marques, 0, 3);
$marque_championne = !empty($marques) ? $marques[0] : null;

// Marques les moins essayées 
$marques_croissant = $marques;
usort($marques_croissant, function($a, $b) {
    return $a['total_essais'] <=> $b['total_essais'];
});
$marques_moins_essayees = array_slice($marques_croissant, 0, 3);
$marque_faible = !empty($marques_croissant) ? $marques_croissant[0] : null;

// Valeur maximale pour calculer les pourcentages 
$max_essais = !empty($marques) ? max(1, $marques[0]['total_essais']) : 1;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SuperCAR | Statistiques des Essais</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/material-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/ADMIN CSS/index_admin.css">
    <link rel="stylesheet" href="../assets/css/ADMIN CSS/admin-responsive.css">
</head>
<body>

    <!-- Burger mobile -->
    <input type="checkbox" id="nav-toggle" class="nav-toggle-checkbox" hidden>
    <label for="nav-toggle" class="nav-toggle-btn" aria-label="Ouvrir le menu de navigation"><i class="material-icons">menu</i></label>

    <!-- Menu latéral (Sidebar) -->
    <div class="sidebar">
        <div class="sidebar-header">
            <img src="../images/logo.webp" alt="Logo">
            <div class="brand">Super<span>Car</span></div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section-label">Menu</div>
            <a href="index_admin.php"><i class="material-icons">dashboard</i> Pannel admin</a>
            <a href="statistiques.php" class="active"><i class="material-icons">analytics</i> Statistiques</a>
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

    <!-- Contenu principal -->
    <div class="main-content">
        <div class="page-header">
            <div>
                <h1 class="page-title">Statistiques des Essais</h1>
                <p class="page-subtitle">Marques les plus essayées et les moins essayées</p>
            </div>
            <div class="date-pill"><?= date('d/m/Y') ?></div>
        </div>

        <!-- ═══ CARTES CHIFFRES CLÉS ═══ -->
        <div class="row g-3">
            <!-- Marque la plus essayée -->
            <div class="col-12 col-md-4">
                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon-wrap" style="background: rgba(34, 197, 94, 0.1); color: #16a34a;">
                            <i class="material-icons">trending_up</i>
                        </div>
                    </div>
                    <div class="stat-number" style="font-size: 1.5rem;">
                        <?= $marque_championne ? htmlspecialchars($marque_championne['marque']) : '---' ?>
                    </div>
                    <div class="stat-label">Marque la plus essayée</div>
                    <div class="kpi-sub">
                        <span class="kpi-sub-text">
                            <strong><?= $marque_championne ? $marque_championne['total_essais'] : 0 ?></strong> essai(s) au total
                        </span>
                    </div>
                </div>
            </div>

            <!-- Marque la moins essayée -->
            <div class="col-12 col-md-4">
                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon-wrap" style="background: rgba(220, 38, 38, 0.1); color: #dc2626;">
                            <i class="material-icons">trending_down</i>
                        </div>
                    </div>
                    <div class="stat-number" style="font-size: 1.5rem;">
                        <?= $marque_faible ? htmlspecialchars($marque_faible['marque']) : '---' ?>
                    </div>
                    <div class="stat-label">Marque la moins essayée</div>
                    <div class="kpi-sub">
                        <span class="kpi-sub-text">
                            <strong><?= $marque_faible ? $marque_faible['total_essais'] : 0 ?></strong> essai(s) au total
                        </span>
                    </div>
                </div>
            </div>

            <!-- Total général des essais -->
            <div class="col-12 col-md-4">
                <div class="stat-card">
                    <div class="stat-top">
                        <div class="stat-icon-wrap">
                            <i class="material-icons">speed</i>
                        </div>
                    </div>
                    <div class="stat-number"><?= $total_essais ?></div>
                    <div class="stat-label">Total des demandes d'essai</div>
                    <div class="kpi-sub">
                        <span class="kpi-sub-text">Sur <?= count($marques) ?> marques différentes</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══ COMPARATIF : PLUS ESSAYÉES VS MOINS ESSAYÉES ═══ -->
        <div class="row g-3 mt-1">
            <!-- Bloc des marques les plus essayées -->
            <div class="col-12 col-lg-6">
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h3 class="dash-card-title">
                            <i class="material-icons" style="color: #16a34a;">trending_up</i> Marques les plus essayées
                        </h3>
                    </div>

                    <?php if (empty($marques_plus_essayees)): ?>
                        <div class="empty-mini">
                            <p>Aucun essai trouvé.</p>
                        </div>
                    <?php else: ?>
                        <div class="marques-list">
                            <?php foreach ($marques_plus_essayees as $index => $m): 
                                $pourcentage = round(($m['total_essais'] / $max_essais) * 100);
                            ?>
                                <div class="marque-row">
                                    <span class="marque-nom">#<?= $index + 1 ?> <?= htmlspecialchars($m['marque']) ?></span>
                                    <div class="marque-bar">
                                        <div style="width: <?= $pourcentage ?>%; background: #16a34a;"></div>
                                    </div>
                                    <span class="marque-count">
                                        <strong><?= $m['total_essais'] ?></strong> essai<?= $m['total_essais'] > 1 ? 's' : '' ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Bloc des marques les moins essayées -->
            <div class="col-12 col-lg-6">
                <div class="dash-card">
                    <div class="dash-card-header">
                        <h3 class="dash-card-title">
                            <i class="material-icons" style="color: #dc2626;">trending_down</i> Marques les moins essayées
                        </h3>
                    </div>

                    <?php if (empty($marques_moins_essayees)): ?>
                        <div class="empty-mini">
                            <p>Aucune marque trouvée.</p>
                        </div>
                    <?php else: ?>
                        <div class="marques-list">
                            <?php foreach ($marques_moins_essayees as $m): 
                                $pourcentage = max(8, round(($m['total_essais'] / $max_essais) * 100));
                            ?>
                                <div class="marque-row">
                                    <span class="marque-nom"><?= htmlspecialchars($m['marque']) ?></span>
                                    <div class="marque-bar">
                                        <div style="width: <?= $pourcentage ?>%; background: #dc2626;"></div>
                                    </div>
                                    <span class="marque-count">
                                        <strong><?= $m['total_essais'] ?></strong> essai<?= $m['total_essais'] > 1 ? 's' : '' ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ═══ TABLEAU RÉCAPITULATIF DE TOUTES LES MARQUES ═══ -->
        <div class="dash-card mt-3">
            <div class="dash-card-header">
                <h3 class="dash-card-title">
                    <i class="material-icons">list</i> Tableau récapitulatif par marque
                </h3>
            </div>

            <div class="table-responsive">
                <table class="table user-table">
                    <thead>
                        <tr style="font-size: 0.75rem; color: #6c757d; text-transform: uppercase;">
                            <th>Rang</th>
                            <th>Marque</th>
                            <th>Nombre d'essais</th>
                            <th class="text-end">Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($marques)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-3 text-muted">Aucune marque trouvée.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($marques as $index => $m): 
                                $rang = $index + 1;
                                $is_top   = ($m['total_essais'] === $max_essais && $m['total_essais'] > 0);
                                $is_faible = ($m['total_essais'] === $marque_faible['total_essais']);
                            ?>
                                <tr>
                                    <td><span class="id-badge">#<?= $rang ?></span></td>
                                    <td style="font-weight: 600;"><?= htmlspecialchars($m['marque']) ?></td>
                                    <td>
                                        <strong><?= $m['total_essais'] ?></strong> essai<?= $m['total_essais'] > 1 ? 's' : '' ?>
                                    </td>
                                    <td class="text-end">
                                        <?php if ($is_top): ?>
                                            <span class="badge bg-success">Plus essayée</span>
                                        <?php elseif ($is_faible): ?>
                                            <span class="badge bg-danger">Moins essayée</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Moyenne</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</body>
</html>
