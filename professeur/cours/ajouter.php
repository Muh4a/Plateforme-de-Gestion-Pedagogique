<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../dao/CoursDAO.php";
require_once __DIR__ . "/../../includes/affectation_professeur.php";
require_once __DIR__ . "/../../includes/upload_support.php";
$user = exigerRole(Role::PROFESSEUR);
$affectation = exigerAffectationDuProfesseur($user);

$_SESSION["csrf"] ??= bin2hex(random_bytes(32));
$erreur = null;

$lire = fn($cle) => is_string($_POST[$cle] ?? null) ? trim($_POST[$cle]) : "";
$titre = $lire("titre");
$description = $lire("description");
$retour = "index.php?affectation=" . $affectation->getId();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!$_POST && !$_FILES && (int) ($_SERVER["CONTENT_LENGTH"] ?? 0) > 0) {
        $erreur = "L'envoi dépasse la taille maximale acceptée par le serveur.";
    } else {
        $jeton = $_POST["csrf"] ?? "";
        if (!is_string($jeton) || !hash_equals($_SESSION["csrf"], $jeton)) {
            http_response_code(403);
            exit("Requête invalide.");
        }
        try {
            if ($titre === "") {
                throw new InvalidArgumentException("Le titre est obligatoire.");
            }
            if (mb_strlen($titre) > 200) {
                throw new InvalidArgumentException("Le titre est trop long (200 caractères maximum).");
            }
            if (mb_strlen($description) > 5000) {
                throw new InvalidArgumentException("La description est trop longue (5000 caractères maximum).");
            }
            $fichiers = validerSupports($_FILES["supports"] ?? []);
            if (!$fichiers) {
                throw new InvalidArgumentException("Ajoutez au moins un support de cours.");
            }

            $coursDAO = new CoursDAO($pdo);
            $cours = $coursDAO->creer($titre, $description === "" ? null : $description, $affectation->getId());
            try {
                enregistrerSupports($pdo, $cours->getId(), $fichiers);
            } catch (Throwable $e) {
                $coursDAO->supprimer($cours->getId());
                throw $e;
            }
            header("Location: " . $retour, true, 303);
            exit;
        } catch (InvalidArgumentException | RuntimeException $e) {
            $erreur = $e->getMessage();
        }
    }
}

$base = "../";
$actif = "accueil";
require __DIR__ . "/../../includes/header_professeur.php";
?>
<link rel="stylesheet" href="../../assets/listes.css?v=<?= filemtime(__DIR__ . "/../../assets/listes.css") ?>">
<link rel="stylesheet" href="../../assets/ajouter.css?v=<?= filemtime(__DIR__ . "/../../assets/ajouter.css") ?>">
<link rel="stylesheet" href="../../assets/professeur_accueil.css?v=<?= filemtime(__DIR__ . "/../../assets/professeur_accueil.css") ?>">

<div class="page-form">
    <div class="titre">
        <h1>Ajouter un cours</h1>
    </div>

    <?php if ($erreur): ?>
        <p role="alert"><?= htmlspecialchars($erreur) ?></p>
    <?php endif; ?>

    <form class="formulaire" method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= $_SESSION["csrf"] ?>">

        <label>
            Titre du cours
            <input type="text" name="titre" maxlength="200" required autofocus value="<?= htmlspecialchars($titre) ?>">
        </label>

        <label>
            Description (facultative)
            <textarea name="description" rows="5" maxlength="5000"><?= htmlspecialchars($description) ?></textarea>
        </label>

        <label>
            Supports du cours
            <input type="file" name="supports[]" multiple required
                accept="<?= implode(",", array_map(fn($e) => " . " . $e, EXTENSIONS_SUPPORTS)) ?>">
            <small>Au moins un fichier. PDF, Word, PowerPoint, Excel, TXT, ZIP, images · 10 Mo maximum par fichier.</small>
        </label>

        <div class="boutons">
            <a href="<?= $retour ?>">Annuler</a>
            <button type="submit">Ajouter</button>
        </div>
    </form>
</div>
</body>
</html>