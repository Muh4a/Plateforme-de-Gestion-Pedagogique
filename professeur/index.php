<?php
require_once __DIR__ . "/../includes/auth.php";
foreach (["Section", "Groupe", "Module", "Affectation"] as $nom) {
    require_once __DIR__ . "/../dao/{$nom}DAO.php";
}
$user = exigerRole(Role::PROFESSEUR);

$affectations = (new AffectationDAO($pdo))->listerParProfesseur($user->getId());
$groupeDAO = new GroupeDAO($pdo);
$sectionDAO = new SectionDAO($pdo);
$moduleDAO = new ModuleDAO($pdo);

$lignes = [];
foreach ($affectations as $a) {
    $groupe = $groupeDAO->trouverParId($a->getGroupeId());
    $section = $groupe ? $sectionDAO->trouverParId($groupe->getSectionId()) : null;
    $module = $moduleDAO->trouverParId($a->getModuleId());
    $lignes[] = [
        "id"      => $a->getId(),
        "section" => $section?->getNom() ?? "—",
        "groupe"  => $groupe?->getNom() ?? "—",
        "module"  => $module?->getNom() ?? "—",
    ];
}

$base = "";
$actif = "accueil";
require __DIR__ . "/../includes/header_professeur.php";
?>
<link rel="stylesheet" href="../assets/listes.css?v=<?= filemtime(__DIR__ . "/../assets/listes.css") ?>">
<link rel="stylesheet" href="../assets/admin_accueil.css">
<link rel="stylesheet" href="../assets/professeur_accueil.css?v=<?= filemtime(__DIR__ . "/../assets/professeur_accueil.css") ?>">

<div class="page">
    <div class="titre">
        <h1>Bonjour, <?= htmlspecialchars($user->getPrenom()) ?></h1>
    </div>

    <h2>Mes affectations</h2>

    <div class="tableau">
        <table>
            <tr>
                <th>Section</th>
                <th>Groupe</th>
                <th>Module</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($lignes as $l): ?>
                <tr>
                    <td><?= htmlspecialchars($l["section"]) ?></td>
                    <td><?= htmlspecialchars($l["groupe"]) ?></td>
                    <td><?= htmlspecialchars($l["module"]) ?></td>
                    <td class="actions">
                        <a class="bouton" href="cours/index.php?affectation=<?= (int) $l["id"] ?>">Cours</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$lignes): ?>
                <tr><td colspan="4">Aucune affectation pour le moment.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>
<footer class="pied">
    Institut National Spécialisé de Formation Professionnelle
</footer>
</body>
</html>