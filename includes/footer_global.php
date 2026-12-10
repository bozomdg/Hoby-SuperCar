<?php

/** Affiche le footer commun des pages publiques, hors page Contact. */
function afficher_footer_global(string $classeSupplementaire = ''): void
{
    static $contenu = null;

    if ($contenu === null) {
        $contenu = [
            'adresse' => 'Adresse: Trianon, Mauritius, 72261',
            'copyright' => '© 2027 SuperCAR - Projet Educatif - Tous droits réservés.',
        ];

        try {
            global $pdo;
            if (!$pdo) {
                require_once __DIR__ . '/../connex.php';
            }
            if ($pdo) {
                $configuration = $pdo->query('SELECT adresse, copyright FROM footer_global WHERE id = 1')->fetch(PDO::FETCH_ASSOC);
                if ($configuration) {
                    $contenu = $configuration;
                }
            }
        } catch (Throwable $e) {
            // Valeurs par défaut tant que la configuration n'est pas initialisée.
        }
    }

    $classes = trim('footer ' . $classeSupplementaire);
    ?>
    <div class="<?= htmlspecialchars($classes, ENT_QUOTES, 'UTF-8') ?>">
        <span class="footer-address"><?= htmlspecialchars($contenu['adresse'], ENT_QUOTES, 'UTF-8') ?></span> |
        <span class="footer-copy"><?= htmlspecialchars($contenu['copyright'], ENT_QUOTES, 'UTF-8') ?></span> |
        <a href="Mlegales.php">Mentions Légales</a> |
        <a href="Confidentialite.php">Politique de Confidentialité</a>
    </div>
    <link rel="stylesheet" href="assets/css/UI_CSS/anime-navbar.css">
    <script src="assets/js/anime-navbar.js" defer></script>
    <?php
}
