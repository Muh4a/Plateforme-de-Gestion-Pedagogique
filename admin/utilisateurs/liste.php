<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../dao/UtilisateurDAO.php";
require_once __DIR__ . "/../../dao/GroupeDAO.php";
require_once __DIR__ . "/../../dao/SectionDAO.php";
$user = exigerRole(Role::ADMINISTRATEUR);
$_SESSION["csrf"] ??= bin2hex(random_bytes(32));
$dao = new UtilisateurDAO($pdo);
$daoSections = new SectionDAO($pdo);
$groupes = (new GroupeDAO($pdo))->listerTous();

$colonnes = [
    "id"          => ["ID", fn($u) => $u->getId()],
    "identifiant" => ["Identifiant connexion", fn($u) => $u->getIdentifiantConnexion()],
    "nom"         => ["Nom", fn($u) => $u->getNom()],
    "prenom"      => ["Prénom", fn($u) => $u->getPrenom()],
    "role"        => ["Rôle", fn($u) => $u->getRole()->name],
    "statut"      => ["Statut", fn($u) => $u->getStatut()->name],
];

$q = is_string($_GET["q"] ?? null) ? trim($_GET["q"]) : "";
$tri = is_string($_GET["tri"] ?? null) && isset($colonnes[$_GET["tri"]]) ? $_GET["tri"] : "id";
$ordre = ($_GET["ordre"] ?? "") === "desc" ? "desc" : "asc";
$params = ["q" => $q, "tri" => $tri, "ordre" => $ordre];

$erreur = null;
$saisie = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $jeton = $_POST["csrf"] ?? "";
    if (!is_string($jeton) || !hash_equals($_SESSION["csrf"], $jeton)) {
        http_response_code(403);
        exit("Requête invalide.");
    }
    $lirePost = fn($cle) => is_string($_POST[$cle] ?? null) ? trim($_POST[$cle]) : "";
    $saisie = [];
    foreach (["id", "nom", "prenom", "identifiant", "groupe"] as $cle) {
        $saisie[$cle] = $lirePost($cle);
    }

    $cible = $dao->trouverParId($saisie["id"]);
    if (!$cible) {
        http_response_code(404);
        exit("Utilisateur introuvable.");
    }
    $saisie["etudiant"] = $cible->getRole() === Role::ETUDIANT;

    try {
        foreach (["nom", "prenom", "identifiant"] as $cle) {
            if (mb_strlen($saisie[$cle]) > 100) {
                throw new InvalidArgumentException("Un champ est trop long.");
            }
        }
        $cible->setNom($saisie["nom"]);
        $cible->setPrenom($saisie["prenom"]);
        $cible->setIdentifiantConnexion($saisie["identifiant"]);
        if ($saisie["etudiant"]) {
            $cible->setGroupeId((int) $saisie["groupe"] ?: null);
        }
        $dao->modifier($cible);
        header("Location: ?" . http_build_query($params), true, 303);
        exit;
    } catch (InvalidArgumentException $e) {
        $erreur = $e->getMessage();
    } catch (PDOException $e) {
        $code = $e->errorInfo[1] ?? null;
        if ($code === 1062) {
            $erreur = "Cet identifiant de connexion existe déjà.";
        } elseif ($code === 1452) {
            $erreur = "Ce groupe n'existe pas.";
        } else {
            throw $e;
        }
    }
}

$utilisateurs = $dao->listerTous();

if ($q !== "") {
    $utilisateurs = array_filter($utilisateurs, function ($u) use ($colonnes, $q) {
        foreach ($colonnes as [, $valeur]) {
            if (mb_stripos($valeur($u), $q) !== false) return true;
        }
        return false;
    });
}

$valeur = $colonnes[$tri][1];
usort($utilisateurs, fn($a, $b) =>
    strnatcasecmp($valeur($a), $valeur($b)) * ($ordre === "asc" ? 1 : -1));

$base = "../";
$actif = "utilisateurs";
require __DIR__ . "/../../includes/header_admin.php";
?>
<link rel="stylesheet" href="../../assets/listes.css?v=<?= filemtime(__DIR__ . "/../../assets/listes.css") ?>">

<div class="page">
    <div class="titre">
        <h1>Utilisateurs</h1>
        <a class="bouton" href="ajouter.php">+ Ajouter un utilisateur</a>
    </div>

    <form class="recherche" method="get">
        <input type="search" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Rechercher…">
        <input type="hidden" name="tri" value="<?= $tri ?>">
        <input type="hidden" name="ordre" value="<?= $ordre ?>">
        <button>Rechercher</button>
        <?php if ($q !== ""): ?><a href="?">Effacer</a><?php endif; ?>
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
            <?php foreach ($utilisateurs as $u): ?>
                <tr>
                    <?php foreach ($colonnes as $cle => [, $lire]): ?>
                        <td>
                            <?php if ($cle === "statut"): ?>
                                <span class="badge <?= strtolower($lire($u)) ?>"><?= $lire($u) ?></span>
                            <?php else: ?>
                                <?= htmlspecialchars($lire($u)) ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="actions">
                        <button type="button" class="modifier"
                                data-id="<?= htmlspecialchars($u->getId()) ?>"
                                data-nom="<?= htmlspecialchars($u->getNom()) ?>"
                                data-prenom="<?= htmlspecialchars($u->getPrenom()) ?>"
                                data-identifiant="<?= htmlspecialchars($u->getIdentifiantConnexion()) ?>"
                                data-groupe="<?= $u->getGroupeId() ?>"
                                data-etudiant="<?= $u->getRole() === Role::ETUDIANT ? "1" : "" ?>">Modifier</button>
                        <?php if ($u->getId() !== $user->getId()): ?>
                            <?php $actifCompte = $u->getStatut() === Statut::ACTIF; ?>
                            <button type="button" class="statut <?= $actifCompte ? "danger" : "" ?>"
                                    data-id="<?= htmlspecialchars($u->getId()) ?>"
                                    data-nom="<?= htmlspecialchars($u->getPrenom() . " " . $u->getNom()) ?>"
                                    data-action="<?= $actifCompte ? "desactiver" : "activer" ?>">
                                <?= $actifCompte ? "Désactiver" : "Activer" ?>
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$utilisateurs): ?>
                <tr><td colspan="7">Aucun utilisateur trouvé.</td></tr>
            <?php endif; ?>
        </table>
    </div>

    <dialog class="modal" id="modal-modifier">
        <form method="post">
            <h2>Modifier l'utilisateur</h2>
            <?php if ($erreur): ?>
                <p role="alert"><?= htmlspecialchars($erreur) ?></p>
            <?php endif; ?>
            <input type="hidden" name="csrf" value="<?= $_SESSION["csrf"] ?>">
            <input type="hidden" name="id">
            <label>Nom <input class="champ" name="nom" maxlength="100" required></label>
            <label>Prénom <input class="champ" name="prenom" maxlength="100" required></label>
            <label>Identifiant <input class="champ" name="identifiant" maxlength="100" required></label>
            <label class="groupe">Groupe
                <select class="champ" name="groupe" required>
                    <?php foreach ($groupes as $g): ?>
                        <option value="<?= (int) $g->getId() ?>">
                            <?= htmlspecialchars($daoSections->trouverParId($g->getSectionId())->getNom() . " / " . $g->getNom()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="modal-boutons">
                <button type="button" class="annuler">Annuler</button>
                <button class="bouton">Enregistrer</button>
            </div>
        </form>
    </dialog>

    <dialog class="modal" id="modal-statut">
        <form method="post" action="statut.php">
            <h2>Attention</h2>
            <p></p>
            <input type="hidden" name="csrf" value="<?= $_SESSION["csrf"] ?>">
            <input type="hidden" name="id">
            <div class="modal-boutons">
                <button type="button" class="annuler">Annuler</button>
                <button class="bouton" name="action">Confirmer</button>
            </div>
        </form>
    </dialog>
</div>

<script>
const modalModifier = document.getElementById("modal-modifier");
const modalStatut = document.getElementById("modal-statut");

function ouvrirModification(d) {
    for (const nom of ["id", "nom", "prenom", "identifiant", "groupe"]) {
        modalModifier.querySelector(`[name="${nom}"]`).value = d[nom] ?? "";
    }
    const etudiant = Boolean(d.etudiant);
    modalModifier.querySelector(".groupe").hidden = !etudiant;
    modalModifier.querySelector('[name="groupe"]').disabled = !etudiant;
    modalModifier.showModal();
}

document.querySelectorAll(".actions .modifier").forEach(b =>
    b.addEventListener("click", () => ouvrirModification(b.dataset)));

document.querySelectorAll(".actions .statut").forEach(b =>
    b.addEventListener("click", () => {
        const { id, nom, action } = b.dataset;
        modalStatut.querySelector('[name="id"]').value = id;
        modalStatut.querySelector("p").textContent =
            `Voulez-vous ${action === "activer" ? "activer" : "désactiver"} le compte de ${nom} ?`;
        const confirmer = modalStatut.querySelector('[name="action"]');
        confirmer.value = action;
        confirmer.classList.toggle("rouge", action === "desactiver");
        modalStatut.showModal();
    }));

document.querySelectorAll(".modal .annuler").forEach(b =>
    b.addEventListener("click", () => b.closest("dialog").close()));

<?php if ($erreur): ?>
ouvrirModification(<?= json_encode($saisie, JSON_HEX_TAG) ?>);
<?php endif; ?>
</script>
</main>
</body>
</html>