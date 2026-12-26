<?php
require_once __DIR__ . "/../../includes/auth.php";
$user = exigerRole(Role::ADMINISTRATEUR);
$_SESSION["csrf"] ??= bin2hex(random_bytes(32));

$utilisateurs = (new UtilisateurDAO($pdo))->listerTous();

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

// Recherche dans toutes les colonnes
if ($q !== "") {
    $utilisateurs = array_filter($utilisateurs, function ($u) use ($colonnes, $q) {
        foreach ($colonnes as [, $valeur]) {
            if (mb_stripos($valeur($u), $q) !== false) return true;
        }
        return false;
    });
}

// Tri
$valeur = $colonnes[$tri][1];
usort($utilisateurs, fn($a, $b) =>
    strnatcasecmp($valeur($a), $valeur($b)) * ($ordre === "asc" ? 1 : -1));

$base = "../";
$actif = "utilisateurs";
require __DIR__ . "/../../includes/header_admin.php";
?>
<link rel="stylesheet" href="../../assets/utilisateurs.css">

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
        <?php if ($q !== ""): ?><a href="liste.php">Effacer</a><?php endif; ?>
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
                        <a href="#">Modifier</a>
                        <?php if ($u->getId() !== $user->getId()): ?>
                            <?php $actifCompte = $u->getStatut() === Statut::ACTIF; ?>
                            <form method="post" action="statut.php">
                                <input type="hidden" name="csrf" value="<?= $_SESSION["csrf"] ?>">
                                <input type="hidden" name="id" value="<?= htmlspecialchars($u->getId()) ?>">
                                <button name="action" value="<?= $actifCompte ? "desactiver" : "activer" ?>"
                                        class="<?= $actifCompte ? "danger" : "" ?>">
                                    <?= $actifCompte ? "Désactiver" : "Activer" ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$utilisateurs): ?>
                <tr><td colspan="7">Aucun utilisateur trouvé.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>
</main>
</body>
</html>