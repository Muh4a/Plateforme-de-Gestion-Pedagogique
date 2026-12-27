<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../dao/AffectationDAO.php";
require_once __DIR__ . "/../../dao/UtilisateurDAO.php";
require_once __DIR__ . "/../../dao/GroupeDAO.php";
require_once __DIR__ . "/../../dao/ModuleDAO.php";
require_once __DIR__ . "/../../dao/SectionDAO.php";
exigerRole(Role::ADMINISTRATEUR);

$_SESSION["csrf"] ??= bin2hex(random_bytes(32));

$dao = new AffectationDAO($pdo);
$daoUtilisateur = new UtilisateurDAO($pdo);
$daoGroupe = new GroupeDAO($pdo);
$daoModule = new ModuleDAO($pdo);

$professeurs = $daoUtilisateur->listerParRole(Role::PROFESSEUR);
$groupes = $daoGroupe->listerTous();
$modules = $daoModule->listerTous();

$sectionNoms = [];
foreach ((new SectionDAO($pdo))->listerTous() as $s) {
    $sectionNoms[$s->getId()] = $s->getNom();
}

$nomProfesseur = [];
foreach ($professeurs as $p) {
    $nomProfesseur[$p->getId()] = $p->getIdentifiantConnexion() . " - " . $p->getPrenom() . " " . $p->getNom();
}
$nomGroupe = [];
foreach ($groupes as $g) {
    $nomGroupe[$g->getId()] = ($sectionNoms[$g->getSectionId()] ?? "?") . " / " . $g->getNom();
}
$nomModule = [];
foreach ($modules as $m) {
    $nomModule[$m->getId()] = $m->getNom();
}

$colonnes = [
    "id"         => ["ID", fn($a) => (string) $a->getId()],
    "professeur" => ["Professeur", fn($a) => $nomProfesseur[$a->getProfesseurId()] ?? ""],
    "groupe"     => ["Groupe", fn($a) => $nomGroupe[$a->getGroupeId()] ?? ""],
    "module"     => ["Module", fn($a) => $nomModule[$a->getModuleId()] ?? ""],
];

$q = is_string($_GET["q"] ?? null) ? trim($_GET["q"]) : "";
$tri = is_string($_GET["tri"] ?? null) && isset($colonnes[$_GET["tri"]]) ? $_GET["tri"] : "id";
$ordre = ($_GET["ordre"] ?? "") === "desc" ? "desc" : "asc";
$params = ["q" => $q, "tri" => $tri, "ordre" => $ordre];

$erreur = null;
$saisie = "";
$idEdition = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $jeton = $_POST["csrf"] ?? "";
    if (!is_string($jeton) || !hash_equals($_SESSION["csrf"], $jeton)) {
        http_response_code(403);
        exit("Requête invalide.");
    }
    $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
    $action = $_POST["action"] ?? "";
    if (!$id || !in_array($action, ["modifier", "supprimer"], true)) {
        http_response_code(400);
        exit("Requête invalide.");
    }

    $affectation = $dao->trouverParId($id);
    if ($affectation === null) {
        http_response_code(404);
        exit("Affectation introuvable.");
    }

    try {
        if ($action === "supprimer") {
            $dao->supprimer($id);
        } else {
            $saisie = $_POST["professeur_id"] ?? "";
            $saisie = is_string($saisie) ? trim($saisie) : "";
            if ($saisie === "" || mb_strlen($saisie) > 10) {
                throw new InvalidArgumentException("Identifiant professeur invalide.");
            }
            $affectation->setProfesseurId($saisie);
            $dao->modifier($affectation);
        }
        header("Location: index.php?" . http_build_query($params), true, 303);
        exit;
    } catch (InvalidArgumentException $e) {
        $erreur = $e->getMessage();
        $idEdition = $id;
    } catch (PDOException $e) {
        $code = $e->errorInfo[1] ?? null;
        if ($code === 1451) {
            $erreur = "Affectation utilisée ailleurs : suppression impossible.";
        } else {
            throw $e;
        }
    }
}

$affectations = $dao->listerTous();

if ($q !== "") {
    $affectations = array_filter($affectations, function ($a) use ($colonnes, $q) {
        foreach ($colonnes as [, $lire]) {
            if (mb_stripos($lire($a), $q) !== false) return true;
        }
        return false;
    });
}

$lireTri = $colonnes[$tri][1];
usort($affectations, fn($a, $b) =>
    strnatcasecmp($lireTri($a), $lireTri($b)) * ($ordre === "asc" ? 1 : -1));

$base = "../";
$actif = "affectations";
require __DIR__ . "/../../includes/header_admin.php";
?>
<link rel="stylesheet" href="../../assets/listes.css?v=<?= filemtime(__DIR__ . "/../../assets/listes.css") ?>">

<div class="page">
    <div class="titre">
        <h1>Affectations</h1>
        <a class="bouton" href="ajouter.php">+ Créer une affectation</a>
    </div>

    <?php if ($erreur && !$idEdition): ?>
        <p role="alert"><?= htmlspecialchars($erreur) ?></p>
    <?php endif; ?>

    <form class="recherche" method="get">
        <input type="search" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Rechercher…">
        <input type="hidden" name="tri" value="<?= $tri ?>">
        <input type="hidden" name="ordre" value="<?= $ordre ?>">
        <button>Rechercher</button>
        <?php if ($q !== ""): ?><a href="index.php">Effacer</a><?php endif; ?>
    </form>

    <div class="tableau">
        <table>
            <tr>
                <?php foreach ($colonnes as $cle => [$titre]): ?>
                    <?php $sens = ($tri === $cle && $ordre === "asc") ? "desc" : "asc"; ?>
                    <th>
                        <a href="?<?= htmlspecialchars(http_build_query(["q" => $q, "tri" => $cle, "ordre" => $sens])) ?>">
                            <?= $titre ?>
                            <?= $tri === $cle ? ($ordre === "asc" ? "▲" : "▼") : "" ?>
                        </a>
                    </th>
                <?php endforeach; ?>
                <th>Actions</th>
            </tr>
            <?php foreach ($affectations as $a): ?>
                <tr>
                    <td><?= (int) $a->getId() ?></td>
                    <td><?= htmlspecialchars($nomProfesseur[$a->getProfesseurId()] ?? "") ?></td>
                    <td><?= htmlspecialchars($nomGroupe[$a->getGroupeId()] ?? "") ?></td>
                    <td><?= htmlspecialchars($nomModule[$a->getModuleId()] ?? "") ?></td>
                    <td class="actions">
                        <button type="button" class="modifier" data-id="<?= (int) $a->getId() ?>"
                                data-professeur="<?= htmlspecialchars($a->getProfesseurId()) ?>">Modifier</button>
                        <button type="button" class="danger" data-id="<?= (int) $a->getId() ?>"
                                data-nom="<?= htmlspecialchars($nomModule[$a->getModuleId()] ?? "") ?>">Supprimer</button>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$affectations): ?>
                <tr><td colspan="5">Aucune affectation trouvée.</td></tr>
            <?php endif; ?>
        </table>
    </div>

    <dialog class="modal" id="modal-modifier">
        <form method="post">
            <h2>Modifier l'affectation</h2>
            <?php if ($erreur && $idEdition): ?>
                <p role="alert"><?= htmlspecialchars($erreur) ?></p>
            <?php endif; ?>
            <input type="hidden" name="csrf" value="<?= $_SESSION["csrf"] ?>">
            <input type="hidden" name="id">
            <label>Professeur
                <select name="professeur_id" required>
                    <option value="">— Sélectionner un professeur —</option>
                    <?php foreach ($professeurs as $p): ?>
                        <option value="<?= htmlspecialchars($p->getId()) ?>"><?= htmlspecialchars($p->getIdentifiantConnexion() . " - " . $p->getPrenom() . " " . $p->getNom()) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="modal-boutons">
                <button type="button" class="annuler">Annuler</button>
                <button class="bouton" name="action" value="modifier">Enregistrer</button>
            </div>
        </form>
    </dialog>

    <dialog class="modal" id="modal-supprimer">
        <form method="post">
            <h2>Attention</h2>
            <p>Supprimer l'affectation « <strong></strong> » ? Cette action est irréversible.</p>
            <input type="hidden" name="csrf" value="<?= $_SESSION["csrf"] ?>">
            <input type="hidden" name="id">
            <div class="modal-boutons">
                <button type="button" class="annuler">Annuler</button>
                <button class="bouton rouge" name="action" value="supprimer">Supprimer</button>
            </div>
        </form>
    </dialog>
</div>

<script>
const modalModifier = document.getElementById("modal-modifier");
const modalSupprimer = document.getElementById("modal-supprimer");

function ouvrirModification(id, professeurId) {
    modalModifier.querySelector('[name="id"]').value = id;
    modalModifier.querySelector('[name="professeur_id"]').value = professeurId;
    modalModifier.showModal();
}

document.querySelectorAll(".actions .modifier").forEach(b =>
    b.addEventListener("click", () => ouvrirModification(b.dataset.id, b.dataset.professeur)));

document.querySelectorAll(".actions .danger").forEach(b =>
    b.addEventListener("click", () => {
        modalSupprimer.querySelector('[name="id"]').value = b.dataset.id;
        modalSupprimer.querySelector("strong").textContent = b.dataset.nom;
        modalSupprimer.showModal();
    }));

document.querySelectorAll(".modal .annuler").forEach(b =>
    b.addEventListener("click", () => b.closest("dialog").close()));

<?php if ($idEdition): ?>
ouvrirModification(<?= $idEdition ?>, <?= json_encode($saisie, JSON_HEX_TAG) ?>);
<?php endif; ?>
</script>
</main>
</body>
</html>
