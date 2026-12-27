<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../dao/ModuleDAO.php";
require_once __DIR__ . "/../../dao/SectionDAO.php";
$user = exigerRole(Role::ADMINISTRATEUR);

$_SESSION["csrf"] ??= bin2hex(random_bytes(32));
$erreur = null;

$nom = $_POST["nom"] ?? "";
$nom = is_string($nom) ? trim($nom) : "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $jeton = $_POST["csrf"] ?? "";
    if (!is_string($jeton) || !hash_equals($_SESSION["csrf"], $jeton)) {
        http_response_code(403);
        exit("Requête invalide.");
    }
    try {
        if ($nom === "") {
            throw new InvalidArgumentException("Le nom est obligatoire.");
        }
        if (mb_strlen($nom) > 100) {
            throw new InvalidArgumentException("Le nom est trop long.");
        }
        (new ModuleDAO($pdo))->creer($nom);
        header("Location: index.php", true, 303);
        exit;
    } catch (InvalidArgumentException $e) {
        $erreur = $e->getMessage();
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? null) !== 1062) throw $e;
        $erreur = "Un module portant ce nom existe déjà.";
    }
}

$base = "../";
$actif = "modules";
require __DIR__ . "/../../includes/header_admin.php";
?>
<link rel="stylesheet" href="../../assets/listes.css?v=<?= filemtime(__DIR__ . "/../../assets/listes.css") ?>">
<link rel="stylesheet" href="../../assets/ajouter.css?v=<?= filemtime(__DIR__ . "/../../assets/ajouter.css") ?>">

<div class="page-form">
    <div class="titre">
        <h1>Ajouter un module</h1>
    </div>

    <?php if ($erreur): ?>
        <p role="alert"><?= htmlspecialchars($erreur) ?></p>
    <?php endif; ?>

    <form class="formulaire" method="post">
        <input type="hidden" name="csrf" value="<?= $_SESSION["csrf"] ?>">

        <label>
            Nom du module
            <input type="text" name="nom" maxlength="100" required autofocus value="<?= htmlspecialchars($nom) ?>">
        </label>

        <div class="boutons">
            <a href="index.php">Annuler</a>
            <button type="submit">Ajouter</button>
        </div>
    </form>
</div>
</main>
</body>
</html>
