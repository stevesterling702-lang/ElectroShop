<?php
/**
 * includes/upload_helpers.php
 * Gère l'upload d'images de produits
 */

function handle_local_product_image_upload(array $file, string $scriptName = ''): array
{
    $result = ['path' => null, 'absolute_path' => null, 'error' => null];

    // Pas de fichier envoyé
    if (!isset($file['tmp_name']) || empty($file['name']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return $result;
    }

    // Erreur upload PHP
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE   => "Fichier trop volumineux (limite serveur).",
            UPLOAD_ERR_FORM_SIZE  => "Fichier trop volumineux (limite formulaire).",
            UPLOAD_ERR_PARTIAL    => "Upload incomplet, réessayez.",
            UPLOAD_ERR_NO_TMP_DIR => "Dossier temporaire manquant sur le serveur.",
            UPLOAD_ERR_CANT_WRITE => "Impossible d'écrire sur le disque.",
            UPLOAD_ERR_EXTENSION  => "Upload bloqué par une extension PHP.",
        ];
        $result['error'] = $messages[$file['error']] ?? "Erreur d'upload inconnue (code {$file['error']}).";
        return $result;
    }

    // Vérification taille max 4 Mo
    $maxSize = 4 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        $result['error'] = "Image trop lourde. Maximum autorisé : 4 Mo.";
        return $result;
    }

    // Vérification extension
    $allowedExts  = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $mime = mime_content_type($file['tmp_name']);

    if (!in_array($ext, $allowedExts, true)) {
        $result['error'] = "Extension non autorisée. Utilisez JPG, PNG, WEBP ou GIF.";
        return $result;
    }

    if (!in_array($mime, $allowedMimes, true)) {
        $result['error'] = "Type de fichier non autorisé. Le contenu ne correspond pas à une image valide.";
        return $result;
    }

    // Dossier de destination
    $uploadDir = dirname(__DIR__) . '/assets/pictures/produits/';
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            $result['error'] = "Impossible de créer le dossier d'upload.";
            return $result;
        }
    }

    // Vérifier que le dossier est accessible en écriture
    if (!is_writable($uploadDir)) {
        $result['error'] = "Le dossier d'upload n'est pas accessible en écriture.";
        return $result;
    }

    // Nom de fichier unique
    $filename = uniqid('prod_', true) . '.' . $ext;
    $destPath = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        $result['error'] = "Impossible de déplacer le fichier uploadé vers le serveur.";
        return $result;
    }

    $result['path']          = 'assets/pictures/produits/' . $filename;
    $result['absolute_path'] = $destPath;
    return $result;
}