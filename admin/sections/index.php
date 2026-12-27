<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../dao/SectionDAO.php";
exigerRole(Role::ADMINISTRATEUR);

$_SESSION["csrf"] ??= bin2hex(random_bytes(32));
$dao = new SectionDAO($pdo);

$colonnes = [
    "id"  => ["ID", fn($s) => (string) $s->getId()],
    "nom" => ["Nom", fn($s) => $s->getNom()],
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

    try {
        if ($action === "supprimer") {
            $dao->supprimer($id);
        } else {
            $saisie = is_string($_POST["nom"] ?? null) ? trim($_POST["nom"]) : "";
            if ($saisie === "" || mb_strlen($saisie) > 100) {
                throw new InvalidArgumentException("Le nom doit contenir entre 1 et 100 caractères.");
            }
            $dao->modifier(new Section($id, $saisie));
        }
        header("Location: index.php?" . http_build_query($params), true, 303);
        exit;
    } catch (InvalidArgumentException $e) {
        $erreur = $e->getMessage();
        $idEdition = $id;
    } catch (PDOException $e) {
        $code = $e->errorInfo[1] ?? null;
        if ($code === 1062) {
            $erreur = "Une section portant ce nom existe déjà.";
            $idEdition = $id;
        } elseif ($code === 1451) {
            $erreur = "Section utilisée ailleurs : suppression impossible.";
        } else {
            throw $e;
        }
    }
}

$sections = $dao->listerTous();

if ($q !== "") {
    $sections = array_filter($sections, function ($s) use ($colonnes, $q) {
        foreach ($colonnes as [, $lire]) {
            if (mb_stripos($lire($s), $q) !== false) return true;
        }
        return false;
    });
}

$lireTri = $colonnes[$tri][1];
usort($sections, fn($a, $b) =>
    strnatcasecmp($lireTri($a), $lireTri($b)) * ($ordre === "asc" ? 1 : -1));

$base = "../";
$actif = "sections";
require __DIR__ . "/../../includes/header_admin.php";
?>
<link rel="stylesheet" href="../../assets/listes.css?v=<?= filemtime(__DIR__ . "/../../assets/listes.css") ?>">

<div class="page">
    <div class="titre">
        <h1>Sections</h1>
        <a class="bouton" href="ajouter.php">+ Ajouter une section</a>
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
            <?php foreach ($sections as $s): ?>
                <tr>
                    <td><?= (int) $s->getId() ?></td>
                    <td><?= htmlspecialchars($s->getNom()) ?></td>
                    <td class="actions">
                        <button type="button" class="modifier" data-id="<?= (int) $s->getId() ?>"
                                data-nom="<?= htmlspecialchars($s->getNom()) ?>">Modifier</button>
                        <button type="button" class="danger" data-id="<?= (int) $s->getId() ?>"
                                data-nom="<?= htmlspecialchars($s->getNom()) ?>">Supprimer</button>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$sections): ?>
                <tr><td colspan="3">Aucune section trouvée.</td></tr>
            <?php endif; ?>
        </table>
    </div>

    <dialog class="modal" id="modal-modifier">
        <form method="post">
            <h2>Modifier la section</h2>
            <?php if ($erreur && $idEdition): ?>
                <p role="alert"><?= htmlspecialchars($erreur) ?></p>
            <?php endif; ?>
            <input type="hidden" name="csrf" value="<?= $_SESSION["csrf"] ?>">
            <input type="hidden" name="id">
            <input class="champ" type="text" name="nom" maxlength="100" required>
            <div class="modal-boutons">
                <button type="button" class="annuler">Annuler</button>
                <button class="bouton" name="action" value="modifier">Enregistrer</button>
            </div>
        </form>
    </dialog>

    <dialog class="modal" id="modal-supprimer">
        <form method="post">
            <h2>Attention</h2>
            <p>Supprimer la section « <strong></strong> » ? Cette action est irréversible.</p>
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

function ouvrirModification(id, nom) {
    modalModifier.querySelector('[name="id"]').value = id;
    modalModifier.querySelector('[name="nom"]').value = nom;
    modalModifier.showModal();
}

document.querySelectorAll(".actions .modifier").forEach(b =>
    b.addEventListener("click", () => ouvrirModification(b.dataset.id, b.dataset.nom)));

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