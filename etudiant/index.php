<?php
require_once __DIR__ . "/../includes/auth.php";
foreach (["Section", "Groupe", "Affectation", "Module", "Cours"] as $nom) {
    require_once __DIR__ . "/../dao/{$nom}DAO.php";
}
$user = exigerRole(Role::ETUDIANT);

$groupeId = $user->getGroupeId();
$groupe = $groupeId ? (new GroupeDAO($pdo))->trouverParId($groupeId) : null;
$section = $groupe ? (new SectionDAO($pdo))->trouverParId($groupe->getSectionId()) : null;

$moduleDAO = new ModuleDAO($pdo);
$utilisateurDAO = new UtilisateurDAO($pdo);
$coursDAO = new CoursDAO($pdo);

$lignes = [];
$affectations = $groupe ? (new AffectationDAO($pdo))->listerParGroupe($groupeId) : [];
foreach ($affectations as $a) {
    $module = $moduleDAO->trouverParId($a->getModuleId());
    $prof = $utilisateurDAO->trouverParId($a->getProfesseurId());
    $lignes[] = [
        "id"         => $a->getId(),
        "module"     => $module?->getNom() ?? "—",
        "professeur" => $prof ? $prof->getPrenom() . " " . $prof->getNom() : "—",
        "nbCours"    => count($coursDAO->listerParAffectation($a->getId())),
    ];
}
usort($lignes, fn($a, $b) => strnatcasecmp($a["module"], $b["module"]));

$base = "";
$actif = "accueil";
require __DIR__ . "/../includes/header_etudiant.php";
?>
<link rel="stylesheet" href="../assets/listes.css?v=<?= filemtime(__DIR__ . "/../assets/listes.css") ?>">
<link rel="stylesheet" href="../assets/admin_accueil.css">
<link rel="stylesheet" href="../assets/etudiant_accueil.css?v=<?= filemtime(__DIR__ . "/../assets/etudiant_accueil.css") ?>">

<div class="page">
    <div class="titre">
        <div>
            <h1>Bonjour, <?= htmlspecialchars($user->getPrenom()) ?></h1>
            <?php if ($groupe): ?>
                <p class="intitule">Section <?= htmlspecialchars($section?->getNom() ?? "—") ?> · Groupe <?= htmlspecialchars($groupe->getNom()) ?></p>
            <?php endif; ?>
        </div>
    </div>

    <h2>Mes modules</h2>

    <?php if (!$groupe): ?>
        <p role="alert">Vous n'êtes rattaché à aucun groupe pour le moment. Contactez l'administration.</p>
    <?php else: ?>
        <div class="tableau">
            <table>
                <tr>
                    <th>Module</th>
                    <th>Professeur</th>
                    <th>Cours</th>
                    <th>Actions</th>
                </tr>
                <?php foreach ($lignes as $l): ?>
                    <tr>
                        <td><?= htmlspecialchars($l["module"]) ?></td>
                        <td><?= htmlspecialchars($l["professeur"]) ?></td>
                        <td><?= (int) $l["nbCours"] ?></td>
                        <td class="actions">
                            <a class="bouton" href="cours.php?affectation=<?= (int) $l["id"] ?>">Voir les cours</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$lignes): ?>
                    <tr><td colspan="4">Aucun module pour votre groupe pour le moment.</td></tr>
                <?php endif; ?>
            </table>
        </div>
    <?php endif; ?>
</div>
<footer class="pied">
    Institut National Spécialisé de Formation Professionnelle
</footer>
</body>
</html>