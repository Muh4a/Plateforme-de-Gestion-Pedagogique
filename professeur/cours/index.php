<?php
require_once __DIR__ . "/../../includes/auth.php";
foreach (["Section", "Groupe", "Module", "Cours", "SupportPedagogique"] as $nom) {
    require_once __DIR__ . "/../../dao/{$nom}DAO.php";
}
require_once __DIR__ . "/../../includes/affectation_professeur.php";
require_once __DIR__ . "/../../includes/upload_support.php";
$user = exigerRole(Role::PROFESSEUR);
$affectation = exigerAffectationDuProfesseur($user);

$_SESSION["csrf"] ??= bin2hex(random_bytes(32));
$dao = new CoursDAO($pdo);
$supportDAO = new SupportPedagogiqueDAO($pdo);

$groupe = (new GroupeDAO($pdo))->trouverParId($affectation->getGroupeId());
$section = $groupe ? (new SectionDAO($pdo))->trouverParId($groupe->getSectionId()) : null;
$module = (new ModuleDAO($pdo))->trouverParId($affectation->getModuleId());
$intitule = ($module?->getNom() ?? "—") . " · Groupe " . ($groupe?->getNom() ?? "—")
          . " · Section " . ($section?->getNom() ?? "—");

$colonnes = [
    "titre"       => ["Titre", fn($c) => $c->getTitre()],
    "description" => ["Description", fn($c) => (string) $c->getDescription()],
    "date"        => ["Publié le", fn($c) => $c->getDatePublication()->format("d/m/Y H:i")],
];

$q = is_string($_GET["q"] ?? null) ? trim($_GET["q"]) : "";
$tri = is_string($_GET["tri"] ?? null) && isset($colonnes[$_GET["tri"]]) ? $_GET["tri"] : "date";
$ordre = ($_GET["ordre"] ?? "") === "asc" ? "asc" : "desc";
$params = ["affectation" => $affectation->getId(), "q" => $q, "tri" => $tri, "ordre" => $ordre];

// Supports d'un cours, au format utilisé par le JavaScript de la modale
$supportsPourJs = fn(int $coursId) => array_map(
    fn($s) => ["id" => $s->getId(), "nom" => $s->getNomFichier()],
    $supportDAO->listerParCours($coursId)
);

$erreur = null;
$saisie = ["titre" => "", "description" => ""];
$idEdition = null;

if ($_SERVER["REQUEST_METHOD"] === "POST" && !$_POST && !$_FILES && (int) ($_SERVER["CONTENT_LENGTH"] ?? 0) > 0) {
    // Envoi plus gros que post_max_size : PHP vide $_POST et $_FILES
    $erreur = "L'envoi dépasse la taille maximale acceptée par le serveur.";
} elseif ($_SERVER["REQUEST_METHOD"] === "POST") {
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

    $cours = $dao->trouverParId($id);
    if ($cours === null || $cours->getAffectationId() !== $affectation->getId()) {
        http_response_code(404);
        exit("Cours introuvable.");
    }

    try {
        if ($action === "supprimer") {
            $supports = $supportDAO->listerParCours($id);
            $dao->supprimer($id);
            supprimerFichiersSupports($supports);
        } else {
            $lire = fn($cle) => is_string($_POST[$cle] ?? null) ? trim($_POST[$cle]) : "";
            $saisie = ["titre" => $lire("titre"), "description" => $lire("description")];
            if ($saisie["titre"] === "" || mb_strlen($saisie["titre"]) > 200) {
                throw new InvalidArgumentException("Le titre doit contenir entre 1 et 200 caractères.");
            }
            if (mb_strlen($saisie["description"]) > 5000) {
                throw new InvalidArgumentException("La description est trop longue (5000 caractères maximum).");
            }
            $nouveaux = validerSupports($_FILES["supports"] ?? []);

            $existants = [];
            foreach ($supportDAO->listerParCours($id) as $s) {
                $existants[$s->getId()] = $s;
            }
            $aRetirer = [];
            foreach ((array) ($_POST["retirer"] ?? []) as $sid) {
                $sid = filter_var($sid, FILTER_VALIDATE_INT);
                if ($sid && isset($existants[$sid])) {
                    $aRetirer[$sid] = $existants[$sid];
                }
            }
            if (count($existants) - count($aRetirer) + count($nouveaux) < 1) {
                throw new InvalidArgumentException("Un cours doit garder au moins un support : ajoutez un fichier avant de retirer le dernier.");
            }
            enregistrerSupports($pdo, $id, $nouveaux);
            $cours->modifierContenu($saisie["titre"], $saisie["description"]);
            $dao->modifier($cours);
            foreach ($aRetirer as $s) {
                $supportDAO->supprimer($s->getId());
            }
            supprimerFichiersSupports($aRetirer);
        }
        header("Location: index.php?" . http_build_query($params), true, 303);
        exit;
    } catch (InvalidArgumentException | RuntimeException $e) {
        $erreur = $e->getMessage();
        $idEdition = $id;
    }
}

$liste = $dao->listerParAffectation($affectation->getId());

if ($q !== "") {
    $liste = array_filter($liste, function ($c) use ($colonnes, $q) {
        foreach ($colonnes as [, $lire]) {
            if (mb_stripos($lire($c), $q) !== false) return true;
        }
        return false;
    });
}

$valeurTri = fn($c) => $tri === "date"
    ? (string) $c->getDatePublication()->getTimestamp()
    : $colonnes[$tri][1]($c);
usort($liste, fn($a, $b) =>
    strnatcasecmp($valeurTri($a), $valeurTri($b)) * ($ordre === "asc" ? 1 : -1));

$accept = implode(",", array_map(fn($e) => "." . $e, EXTENSIONS_SUPPORTS));

$base = "../";
$actif = "accueil";
require __DIR__ . "/../../includes/header_professeur.php";
?>
<link rel="stylesheet" href="../../assets/listes.css?v=<?= filemtime(__DIR__ . "/../../assets/listes.css") ?>">
<link rel="stylesheet" href="../../assets/professeur_accueil.css?v=<?= filemtime(__DIR__ . "/../../assets/professeur_accueil.css") ?>">

<div class="page">
    <div class="titre">
        <div>
            <h1>Cours</h1>
            <p class="intitule"><?= htmlspecialchars($intitule) ?></p>
        </div>
        <a class="bouton" href="ajouter.php?affectation=<?= $affectation->getId() ?>">+ Ajouter un cours</a>
    </div>

    <p><a href="../index.php">← Mes affectations</a></p>

    <?php if ($erreur && !$idEdition): ?>
        <p role="alert"><?= htmlspecialchars($erreur) ?></p>
    <?php endif; ?>

    <form class="recherche" method="get">
        <input type="hidden" name="affectation" value="<?= $affectation->getId() ?>">
        <input type="search" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Rechercher…">
        <input type="hidden" name="tri" value="<?= $tri ?>">
        <input type="hidden" name="ordre" value="<?= $ordre ?>">
        <button>Rechercher</button>
        <?php if ($q !== ""): ?><a href="?affectation=<?= $affectation->getId() ?>">Effacer</a><?php endif; ?>
    </form>

    <div class="tableau">
        <table>
            <tr>
                <?php foreach ($colonnes as $cle => [$titre]): ?>
                    <?php $sens = ($tri === $cle && $ordre === "asc") ? "desc" : "asc"; ?>
                    <th>
                        <a href="?<?= htmlspecialchars(http_build_query(["affectation" => $affectation->getId(), "q" => $q, "tri" => $cle, "ordre" => $sens])) ?>">
                            <?= $titre ?>
                            <?= $tri === $cle ? ($ordre === "asc" ? "▲" : "▼") : "" ?>
                        </a>
                    </th>
                <?php endforeach; ?>
                <th>Supports</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($liste as $c): ?>
                <?php $supportsCours = $supportDAO->listerParCours($c->getId()); ?>
                <tr>
                    <td><?= htmlspecialchars($c->getTitre()) ?></td>
                    <td><?= htmlspecialchars(mb_strimwidth((string) $c->getDescription(), 0, 80, "…")) ?></td>
                    <td><?= $c->getDatePublication()->format("d/m/Y H:i") ?></td>
                    <td>
                        <?php if ($supportsCours): ?>
                            <ul class="liste-supports">
                                <?php foreach ($supportsCours as $s): ?>
                                    <li>
                                        <a href="telecharger.php?affectation=<?= $affectation->getId() ?>&amp;support=<?= (int) $s->getId() ?>"><?= htmlspecialchars($s->getNomFichier()) ?></a>
                                        <small>(<?= formaterTaille($s->getTailleFichier()) ?>)</small>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <button type="button" class="modifier" data-id="<?= (int) $c->getId() ?>"
                                data-titre="<?= htmlspecialchars($c->getTitre()) ?>"
                                data-description="<?= htmlspecialchars((string) $c->getDescription()) ?>"
                                data-supports="<?= htmlspecialchars(json_encode($supportsPourJs($c->getId()))) ?>">Modifier</button>
                        <button type="button" class="danger" data-id="<?= (int) $c->getId() ?>"
                                data-titre="<?= htmlspecialchars($c->getTitre()) ?>">Supprimer</button>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$liste): ?>
                <tr><td colspan="5">Aucun cours trouvé.</td></tr>
            <?php endif; ?>
        </table>
    </div>

    <dialog class="modal" id="modal-modifier">
        <form method="post" enctype="multipart/form-data">
            <h2>Modifier le cours</h2>
            <?php if ($erreur && $idEdition): ?>
                <p role="alert"><?= htmlspecialchars($erreur) ?></p>
            <?php endif; ?>
            <input type="hidden" name="csrf" value="<?= $_SESSION["csrf"] ?>">
            <input type="hidden" name="id">
            <label>Titre <input class="champ" type="text" name="titre" maxlength="200" required></label>
            <label>Description <textarea name="description" rows="4" maxlength="5000"></textarea></label>

            <p class="titre-supports" hidden>Supports actuels (cocher pour retirer)</p>
            <div class="supports-existants"></div>

            <label>Ajouter des supports
                <input type="file" name="supports[]" multiple accept="<?= $accept ?>">
                <small>10 Mo maximum par fichier.</small>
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
            <p>Supprimer le cours « <strong></strong> » et tous ses supports ? Cette action est irréversible.</p>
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

function ouvrirModification(id, titre, description, supports) {
    modalModifier.querySelector('[name="id"]').value = id;
    modalModifier.querySelector('[name="titre"]').value = titre;
    modalModifier.querySelector('[name="description"]').value = description;
    modalModifier.querySelector('[name="supports[]"]').value = "";

    const liste = modalModifier.querySelector(".supports-existants");
    liste.replaceChildren();
    for (const s of supports) {
        const label = document.createElement("label");
        label.className = "retirer";
        const case_ = document.createElement("input");
        case_.type = "checkbox";
        case_.name = "retirer[]";
        case_.value = s.id;
        label.append(case_, " Retirer : " + s.nom);
        liste.append(label);
    }
    modalModifier.querySelector(".titre-supports").hidden = supports.length === 0;
    modalModifier.showModal();
}

document.querySelectorAll(".actions .modifier").forEach(b =>
    b.addEventListener("click", () => ouvrirModification(
        b.dataset.id, b.dataset.titre, b.dataset.description, JSON.parse(b.dataset.supports))));

document.querySelectorAll(".actions .danger").forEach(b =>
    b.addEventListener("click", () => {
        modalSupprimer.querySelector('[name="id"]').value = b.dataset.id;
        modalSupprimer.querySelector("strong").textContent = b.dataset.titre;
        modalSupprimer.showModal();
    }));

document.querySelectorAll(".modal .annuler").forEach(b =>
    b.addEventListener("click", () => b.closest("dialog").close()));

<?php if ($idEdition): ?>
ouvrirModification(<?= $idEdition ?>, <?= json_encode($saisie["titre"], JSON_HEX_TAG) ?>, <?= json_encode($saisie["description"], JSON_HEX_TAG) ?>, <?= json_encode($supportsPourJs($idEdition), JSON_HEX_TAG) ?>);
<?php endif; ?>
</script>
</body>
</html>