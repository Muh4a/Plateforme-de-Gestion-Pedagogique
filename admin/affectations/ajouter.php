<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../dao/AffectationDAO.php";
require_once __DIR__ . "/../../dao/UtilisateurDAO.php";
require_once __DIR__ . "/../../dao/GroupeDAO.php";
require_once __DIR__ . "/../../dao/ModuleDAO.php";
require_once __DIR__ . "/../../dao/SectionDAO.php";
$user = exigerRole(Role::ADMINISTRATEUR);

$_SESSION["csrf"] ??= bin2hex(random_bytes(32));
$erreur = null;

$professeurId = $_POST["professeur_id"] ?? "";
$professeurId = is_string($professeurId) ? trim($professeurId) : "";
$groupeId = filter_input(INPUT_POST, "groupe_id", FILTER_VALIDATE_INT) ?: 0;
$moduleId = filter_input(INPUT_POST, "module_id", FILTER_VALIDATE_INT) ?: 0;
$nomsSections = [];
foreach ((new SectionDAO($pdo))->listerTous() as $s) {
    $nomsSections[$s->getId()] = $s->getNom();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $jeton = $_POST["csrf"] ?? "";
    if (!is_string($jeton) || !hash_equals($_SESSION["csrf"], $jeton)) {
        http_response_code(403);
        exit("Requête invalide.");
    }
    try {
        if ($professeurId === "" || $groupeId <= 0 || $moduleId <= 0) {
            throw new InvalidArgumentException("Tous les champs sont obligatoires.");
        }
        (new AffectationDAO($pdo))->creer($professeurId, $groupeId, $moduleId);
        header("Location: index.php", true, 303);
        exit;
    } catch (InvalidArgumentException $e) {
        $erreur = $e->getMessage();
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? null) !== 1062) throw $e;
        $erreur = "Ce groupe est déjà affecté à un professeur pour ce module.";
    }
}

$professeurs = (new UtilisateurDAO($pdo))->listerParRole(Role::PROFESSEUR);
$groupes = (new GroupeDAO($pdo))->listerTous();
$modules = (new ModuleDAO($pdo))->listerTous();

$base = "../";
$actif = "affectations";
require __DIR__ . "/../../includes/header_admin.php";
?>
<link rel="stylesheet" href="../../assets/listes.css?v=<?= filemtime(__DIR__ . "/../../assets/listes.css") ?>">
<link rel="stylesheet" href="../../assets/ajouter.css?v=<?= filemtime(__DIR__ . "/../../assets/ajouter.css") ?>">

<div class="page-form">
    <div class="titre">
        <h1>Créer une affectation</h1>
    </div>

    <?php if ($erreur): ?>
        <p role="alert"><?= htmlspecialchars($erreur) ?></p>
    <?php endif; ?>

    <form class="formulaire" method="post">
        <input type="hidden" name="csrf" value="<?= $_SESSION["csrf"] ?>">

        <label>
            Professeur
            <select name="professeur_id" required>
                <option value="">— Sélectionner un professeur —</option>
                <?php foreach ($professeurs as $p): ?>
                    <option value="<?= htmlspecialchars($p->getId()) ?>" <?= $p->getId() === $professeurId ? "selected" : "" ?>>
                        <?= htmlspecialchars($p->getIdentifiantConnexion() . " - " . $p->getPrenom() . " " . $p->getNom()) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Groupe
            <select name="groupe_id" required>
                <option value="">— Sélectionner un groupe —</option>
                <?php foreach ($groupes as $g): ?>
                    <option value="<?= (int) $g->getId() ?>" <?= (int) $g->getId() === $groupeId ? "selected" : "" ?>>
                        <?= htmlspecialchars($nomsSections[$g->getSectionId()] . " / " . $g->getNom()) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Module
            <select name="module_id" required>
                <option value="">— Sélectionner un module —</option>
                <?php foreach ($modules as $m): ?>
                    <option value="<?= (int) $m->getId() ?>" <?= (int) $m->getId() === $moduleId ? "selected" : "" ?>>
                        <?= htmlspecialchars($m->getNom()) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <div class="boutons">
            <a href="index.php">Annuler</a>
            <button type="submit">Affecter</button>
        </div>
    </form>
</div>
</main>
</body>
</html>
