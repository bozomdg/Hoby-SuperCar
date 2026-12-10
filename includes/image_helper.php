<?php
/**
 * Convertit une image uploadée en format WebP et la sauvegarde.
 *
 * @param string $source_file Le chemin temporaire du fichier uploadé (ex: $_FILES['image']['tmp_name'])
 * @param string $destination_path Le chemin de destination complet avec le nom du fichier SANS extension (ex: '../images/mon_image')
 * @param int $quality La qualité de compression WebP (de 0 à 100, par défaut 80)
 * @return string|false Retourne le nom du fichier WebP généré, ou false en cas d'erreur
 */
function uploadAndConvertToWebP($source_file, $destination_path, $quality = 80) {
    if (!file_exists($source_file)) {
        return false;
    }

    $image_info = getimagesize($source_file);
    if (!$image_info) {
        return false;
    }

    $mime_type = $image_info['mime'];
    $image = null;

    // Créer une ressource image selon le type original
    switch ($mime_type) {
        case 'image/jpeg':
            $image = imagecreatefromjpeg($source_file);
            break;
        case 'image/png':
            $image = imagecreatefrompng($source_file);
            // Préserver la transparence
            imagepalettetotruecolor($image);
            imagealphablending($image, true);
            imagesavealpha($image, true);
            break;
        case 'image/gif':
            $image = imagecreatefromgif($source_file);
            break;
        case 'image/webp':
            // Déjà en WebP, on peut juste le copier ou le recompresser
            $image = imagecreatefromwebp($source_file);
            break;
        default:
            return false; // Type non supporté
    }

    if (!$image) {
        return false;
    }

    // Sauvegarder en WebP
    $destination_file = $destination_path . '.webp';
    $result = imagewebp($image, $destination_file, $quality);
    imagedestroy($image);

    if ($result) {
        return basename($destination_file);
    }
    
    return false;
}
?>
