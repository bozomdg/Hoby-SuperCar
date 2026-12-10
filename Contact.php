<?php
// 1. Démarrer la session et connexion BDD
require_once __DIR__ . '/includes/session_config.php';
require_once __DIR__ . '/connex.php';

// 2. Vérifier si l'utilisateur est connecté
$est_connecte = isset($_SESSION['connected']) && $_SESSION['connected'] === true;
// 3. Définir le prénom à afficher
$prenom_affiche = $est_connecte ? $_SESSION['prenom'] : "Visiteur";

// 5. Logique d'envoi du message 
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $prenom = htmlspecialchars($_POST['prenom'] ?? '');
        $nom = htmlspecialchars($_POST['nom'] ?? '');
        $email = htmlspecialchars($_POST['email'] ?? '');
        $sujet = htmlspecialchars($_POST['sujet'] ?? '');
        $demande_info = htmlspecialchars($_POST['bureau'] ?? '');
        $message_text = htmlspecialchars($_POST['message'] ?? '');

        if (empty($prenom) || empty($nom) || empty($email) || empty($message_text)) {
            $_SESSION['contact_error'] = "Veuillez remplir tous les champs obligatoires.";
            header("Location: Contact.php");
            exit();
        }

        $id_user = null;
        if ($est_connecte) {
            $id_user = $_SESSION['user_id'] ?? $_SESSION['id_user'] ?? null;
        }

        if (!$id_user) {
            $stmtCheck = $pdo->prepare("SELECT id_user FROM utilisateurs WHERE email = ?");
            $stmtCheck->execute([$email]);
            $user_found = $stmtCheck->fetch();

            if ($user_found) {
                $id_user = $user_found['id_user'];
            } else {
                $stmtInsert = $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email) VALUES (?, ?, ?)");
                $stmtInsert->execute([$nom, $prenom, $email]);
                $id_user = $pdo->lastInsertId();
            }
        }

        if ($id_user) {
            $sql = "INSERT INTO contact (message, sujet, demande_info, id_user, date_envoi, lu) VALUES (?, ?, ?, ?, NOW(), 0)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$message_text, $sujet, $demande_info, $id_user]);
            $id_contact = $pdo->lastInsertId();
            header("Location: contact_confirmation.php?id=" . $id_contact);
            exit();
        } else {
            $_SESSION['contact_error'] = "Erreur lors de l'envoi. Veuillez réessayer.";
            header("Location: Contact.php");
            exit();
        }
    } catch (Exception $e) {
        $_SESSION['contact_error'] = "Erreur technique: " . $e->getMessage();
        header("Location: Contact.php");
        exit();
    }
}

// 6. Récupération de TOUT le contenu éditable de la page (textes / image / icônes)
$contenu = $pdo->query("SELECT * FROM contact_page_contenu WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
if (!$contenu) {
    // Valeurs de secours si la table n'a pas encore été initialisée
    $contenu = [
        'page_titre'       => 'CONTACTEZ-NOUS',
        'form_titre'       => 'NOUS CONTACTER',
        'showroom_image'   => 'https://sfile.chatglm.cn/images-ppt/d0b0737833b9.jpg',
        'showroom_titre'   => 'NOTRE SHOWROOM',
        'showroom_texte'   => 'Notre emplacement est stratégique pour vous servir',
        'alert_icone'      => 'info',
        'alert_label'      => 'Information:',
        'alert_texte'      => "Nos horaires d'été prolongés jusqu'à 18h du lundi au vendredi!",
        'telephone_icone'  => 'phone',
        'label_telephone'  => 'Téléphone',
        'telephone_texte'  => '+230 207 1234',
        'email_icone'      => 'email',
        'label_email'      => 'Email',
        'email_texte'      => 'contact@supercar.mu',
        'horaires_icone'   => 'schedule',
        'label_horaires'   => 'Horaires',
        'horaires_texte'   => 'Lun-Ven: 8h30-18h | Sam: 9h-17h',
        'benefits_icone'   => 'stars',
        'benefits_titre'   => 'POURQUOI NOUS CONTACTER?',
        'footer_adresse'   => 'Adresse: Trianon, Mauritius, 72261',
        'map_emplacement'  => 'Ebene Mauritius Tribeca Mall',
        'footer_copyright' => '© 2027 SuperCAR - Projet Educatif - Tous droits réservés.',
    ];
}

// 7. Récupération des "avantages" (POURQUOI NOUS CONTACTER)
$avantages = $pdo->query("SELECT * FROM contact_avantages ORDER BY ordre ASC")->fetchAll(PDO::FETCH_ASSOC);

// Petit raccourci pour ne jamais planter si un champ manque encore en base
$c = fn($cle, $defaut = '') => htmlspecialchars($contenu[$cle] ?? $defaut);

// La carte utilise l'emplacement modifiable depuis l'administration.
$emplacement_carte = trim((string) ($contenu['map_emplacement'] ?? 'Ebene Mauritius Tribeca Mall'));
$url_carte = 'https://www.google.com/maps?q=' . rawurlencode($emplacement_carte) . '&output=embed';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SuperCar - Contact</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/material-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/UI_CSS/Contact.css">
    <link rel="stylesheet" href="assets/css/UI_CSS/anime-navbar.css">
</head>
<body>
<!-- HEADER  -->
<div class="header" id="mainHeader">
    <a href="index.php" class="logo" style="text-decoration:none; color:inherit; cursor:pointer;">
        <img src="images/logo.webp" alt="Logo SuperCar" class="logo-image">
        <div class="logo-text">SUPERCAR</div>
    </a>
    <!-- Bouton Burger Mobile -->
    <button class="hamburger" id="hamburger-btn" aria-label="Menu Mobile">
        <span></span>
        <span></span>
        <span></span>
    </button>
    <div class="nav" id="main-nav">
        <div class="nav-item"><a href="index.php">Accueil</a></div>
        <div class="nav-item"><a href="Voitures.php">Voitures</a></div>
        <div class="nav-item"><a href="service.php">Services</a></div>
        <div class="nav-item"><a href="<?= $est_connecte ? 'reservation.php' : 'login.php?redirect=reservation.php' ?>">Demande d'essai</a></div>
        <div class="nav-item"><a href="Contact.php">Contact</a></div>
        <div class="nav-item user-info">
            <?php if ($est_connecte): ?>
            <a href="profile.php" style="display: flex; align-items: center; gap: 8px; color: white; text-decoration: none;">
                <i class="material-icons" style="font-size: 24px; color: white;">account_circle</i>
                <span class="welcome-text"><?= htmlspecialchars($prenom_affiche) ?></span>
            </a>
            <a href="logout.php" style="color: white; font-size: 12px; margin-left: 10px; text-decoration: none; background: #444; padding: 5px 10px; border-radius: 4px;">Déconnexion</a>
            <?php else: ?>
            <i class="material-icons" style="font-size: 24px; color: white;">account_circle</i>
            <span class="welcome-text"><?= htmlspecialchars($prenom_affiche) ?></span>
            <a href="login.php" style="color: white; font-size: 12px; text-decoration: none;">Connexion</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="slide">
    <h1 class="page-title"><?= $c('page_titre', 'CONTACTEZ-NOUS') ?></h1>

    <div class="content">
        <div class="left-column">
            <div class="showroom-card">
                <img src="<?= $c('showroom_image') ?>" alt="Showroom SuperCar" class="showroom-image"
                     onerror="this.src='https://sfile.chatglm.cn/images-ppt/d0b0737833b9.jpg';">
                <div class="showroom-overlay">
                    <div class="showroom-content">
                        <h2 class="showroom-title"><?= $c('showroom_titre') ?></h2>
                        <p class="showroom-address"><?= $c('showroom_texte') ?></p>
                    </div>
                </div>
            </div>

            <div class="alert-custom">
                <i class="material-icons alert-icon"><?= $c('alert_icone', 'info') ?></i>
                <div>
                    <strong><?= $c('alert_label', 'Information:') ?></strong> <?= $c('alert_texte') ?>
                </div>
            </div>

            <div class="info-card">
                <i class="material-icons info-icon"><?= $c('telephone_icone', 'phone') ?></i>
                <div class="info-content">
                    <h3><?= $c('label_telephone', 'Téléphone') ?></h3>
                    <p><?= $c('telephone_texte') ?></p>
                </div>
            </div>

            <div class="info-card">
                <i class="material-icons info-icon"><?= $c('email_icone', 'email') ?></i>
                <div class="info-content">
                    <h3><?= $c('label_email', 'Email') ?></h3>
                    <p><?= $c('email_texte') ?></p>
                </div>
            </div>

            <div class="info-card">
                <i class="material-icons info-icon"><?= $c('horaires_icone', 'schedule') ?></i>
                <div class="info-content">
                    <h3><?= $c('label_horaires', 'Horaires') ?></h3>
                    <p><?= $c('horaires_texte') ?></p>
                </div>
            </div>

            <div class="map-container">
                <iframe src="<?= htmlspecialchars($url_carte, ENT_QUOTES, 'UTF-8') ?>"
                        width="100%" height="100%" style="border:0; border-radius: 8px;">
                </iframe>
            </div>
        </div>

        <div class="right-column">
            <div class="contact-form">
                <h2 class="form-title"><?= $c('form_titre', 'NOUS CONTACTER') ?></h2>

                <?php if(isset($_SESSION['contact_error'])): ?>
                <div class="alert alert-danger">
                    <i class="material-icons">error</i> <?= htmlspecialchars($_SESSION['contact_error']) ?>
                </div>
                <?php unset($_SESSION['contact_error']); ?>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Prénom *</label>
                            <input type="text" class="form-control" name="prenom"
                                   value="<?= $est_connecte ? htmlspecialchars($_SESSION['prenom'] ?? '') : '' ?>"
                                   placeholder="Jean" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nom *</label>
                            <input type="text" class="form-control" name="nom"
                                   value="<?= $est_connecte ? htmlspecialchars($_SESSION['nom'] ?? '') : '' ?>"
                                   placeholder="Dupont" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email *</label>
                        <input type="email" class="form-control" name="email"
                               value="<?= $est_connecte ? htmlspecialchars($_SESSION['email'] ?? '') : '' ?>"
                               placeholder="jean.dupont@email.com" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Bureau de préférence</label>
                        <select class="form-select" name="bureau">
                            <option value="Tribeca Mall">Tribeca Mall</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Sujet *</label>
                        <input type="text" class="form-control" name="sujet"
                               placeholder="Ex: Devis, Disponibilité..." required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Message *</label>
                        <textarea class="form-control" name="message" rows="4" required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Envoyer</button>
                </form>

                <div class="benefits-card">
                    <h3 class="benefits-title">
                        <i class="material-icons benefits-icon"><?= $c('benefits_icone', 'stars') ?></i> <?= $c('benefits_titre', 'POURQUOI NOUS CONTACTER?') ?>
                    </h3>
                    <?php foreach ($avantages as $avantage): ?>
                    <div class="benefit-item">
                        <i class="material-icons benefit-check"><?= htmlspecialchars($avantage['icone']) ?></i>
                        <span><?= htmlspecialchars($avantage['texte']) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="footer">
    <span class="footer-address"><?= $c('footer_adresse', 'Adresse: Trianon, Mauritius, 72261') ?></span> | <span class="footer-copy"><?= $c('footer_copyright', '© 2027 SuperCAR - Tous droits réservés.') ?></span> |
    <a href="Mlegales.php">Mentions Légales</a> |
    <a href="Confidentialite.php">Politique de Confidentialité</a>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/anime-navbar.js" defer></script>
</body>
</html>
