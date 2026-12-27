<?php
require_once __DIR__ . "/../dao/SupportPedagogiqueDAO.php";

const DOSSIER_SUPPORTS = __DIR__ . "/../storage/supports";
const TAILLE_MAX_SUPPORT = 10 * 1024 * 1024; // 10 Mo
const MAX_FICHIERS_SUPPORTS = 10;
const EXTENSIONS_SUPPORTS = ["pdf", "doc", "docx", "ppt", "pptx", "xls", "xlsx", "txt", "zip", "png", "jpg", "jpeg"];

// Vérifie les fichiers envoyés ($_FILES["supports"]) sans rien écrire sur le disque.
function validerSupports(array $champ): array {
    $noms = $champ["name"] ?? [];
    if (!is_array($noms)) {
        return [];
    }
    $fichiers = [];
    foreach ($noms as $i => $nomOriginal) {
        $codeErreur = $champ["error"][$i] ?? UPLOAD_ERR_NO_FILE;
        if ($codeErreur === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $nom = basename(str_replace("\\", "/", (string) $nomOriginal));
        $nom = preg_replace('/[\x00-\x1F\x7F]/', "", $nom);

        if ($codeErreur === UPLOAD_ERR_INI_SIZE || $codeErreur === UPLOAD_ERR_FORM_SIZE) {
            throw new InvalidArgumentException("« $nom » dépasse la taille maximale acceptée par le serveur.");
        }
        if ($codeErreur !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException("L'envoi de « $nom » a échoué.");
        }
        $tmp = $champ["tmp_name"][$i] ?? "";
        if (!is_uploaded_file($tmp)) {
            throw new InvalidArgumentException("Fichier invalide.");
        }
        $taille = filesize($tmp);
        if ($taille === false || $taille <= 0) {
            throw new InvalidArgumentException("« $nom » est vide.");
        }
        if ($taille > TAILLE_MAX_SUPPORT) {
            throw new InvalidArgumentException("« $nom » dépasse 10 Mo.");
        }
        if ($nom === "" || mb_strlen($nom) > 255) {
            throw new InvalidArgumentException("Le nom d'un fichier est invalide ou trop long.");
        }
        $extension = strtolower(pathinfo($nom, PATHINFO_EXTENSION));
        if (!in_array($extension, EXTENSIONS_SUPPORTS, true)) {
            throw new InvalidArgumentException("Type de fichier non autorisé : « $nom ».");
        }
        $fichiers[] = ["tmp" => $tmp, "nom" => $nom, "extension" => $extension, "taille" => $taille];
    }
    if (count($fichiers) > MAX_FICHIERS_SUPPORTS) {
        throw new InvalidArgumentException("Maximum " . MAX_FICHIERS_SUPPORTS . " fichiers à la fois.");
    }
    return $fichiers;
}

// Déplace les fichiers validés et crée les lignes en base.
// En cas d'échec, supprime les fichiers déjà déplacés puis relance l'exception.
function enregistrerSupports(PDO $pdo, int $coursId, array $fichiers): void {
    if (!is_dir(DOSSIER_SUPPORTS) && !mkdir(DOSSIER_SUPPORTS, 0755, true)) {
        throw new RuntimeException("Impossible de créer le dossier des supports.");
    }
    $dao = new SupportPedagogiqueDAO($pdo);
    $deplaces = [];
    try {
        foreach ($fichiers as $f) {
            $nomStocke = bin2hex(random_bytes(16)) . "." . $f["extension"];
            $destination = DOSSIER_SUPPORTS . "/" . $nomStocke;
            if (!move_uploaded_file($f["tmp"], $destination)) {
                throw new RuntimeException("Impossible d'enregistrer « " . $f["nom"] . " ».");
            }
            $deplaces[] = $destination;
            $dao->creer($f["nom"], "storage/supports/" . $nomStocke, $f["extension"], (float) $f["taille"], $coursId);
        }
    } catch (Throwable $e) {
        foreach ($deplaces as $chemin) {
            @unlink($chemin);
        }
        throw $e;
    }
}

function supprimerFichiersSupports(array $supports): void {
    foreach ($supports as $support) {
        $chemin = DOSSIER_SUPPORTS . "/" . basename($support->getCheminFichier());
        if (is_file($chemin)) {
            @unlink($chemin);
        }
    }
}
function formaterTaille(float $octets): string {
    if ($octets >= 1048576) {
        return number_format($octets / 1048576, 1, ",", " ") . " Mo";
    }
    if ($octets >= 1024) {
        return number_format($octets / 1024, 0, ",", " ") . " Ko";
    }
    return (int) $octets . " o";
}