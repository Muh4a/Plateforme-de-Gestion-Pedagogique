<?php
require_once __DIR__ . "/../includes/auth.php";
foreach (["Module", "Cours", "SupportPedagogique"] as $nom) {
    require_once __DIR__ . "/../dao/{$nom}DAO.php";
}
require_once __DIR__ . "/../includes/affectation_etudiant.php";
require_once __DIR__ . "/../includes/upload_support.php";
$user = exigerRole(Role::ETUDIANT);
$affectation = exigerAffectationDeLEtudiant($user);

$module = (new ModuleDAO($pdo))->trouverParId($affectation->getModuleId());
$prof = (new UtilisateurDAO($pdo))->trouverParId($affectation->getProfesseurId());
$supportDAO = new SupportPedagogiqueDAO($pdo);

$cours = (new CoursDAO($pdo))->listerParAffectation($affectation->getId());
usort($cours, fn($a, $b) => $b->getDatePublication() <=> $a->getDatePublication());

$base = "";
$actif = "accueil";
require __DIR__ . "/../includes/header_etudiant.php";
?>
<link rel="stylesheet" href="../assets/listes.css?v=<?= filemtime(__DIR__ . "/../assets/listes.css") ?>">
<link rel="stylesheet" href="../assets/etudiant_accueil.css?v=<?= filemtime(__DIR__ . "/../assets/etudiant_accueil.css") ?>">

<div class="page">
    <div class="titre">
        <div>
            <h1><?= htmlspecialchars($module?->getNom() ?? "Module") ?></h1>
            <?php if ($prof): ?>
                <p class="intitule">Professeur : <?= htmlspecialchars($prof->getPrenom() . " " . $prof->getNom()) ?></p>
            <?php endif; ?>
        </div>
    </div>

    <p><a href="index.php">← Mes modules</a></p>

    <div class="tableau">
        <table>
            <tr>
                <th>Titre</th>
                <th>Description</th>
                <th>Publié le</th>
                <th>Supports</th>
            </tr>
            <?php foreach ($cours as $c): ?>
                <?php $supports = $supportDAO->listerParCours($c->getId()); ?>
                <tr>
                    <td><?= htmlspecialchars($c->getTitre()) ?></td>
                    <td><?= nl2br(htmlspecialchars((string) $c->getDescription())) ?></td>
                    <td><?= $c->getDatePublication()->format("d/m/Y H:i") ?></td>
                    <td>
                        <?php if ($supports): ?>
                            <ul class="liste-supports">
                                <?php foreach ($supports as $s): ?>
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
                </tr>
            <?php endforeach; ?>
            <?php if (!$cours): ?>
                <tr><td colspan="4">Aucun cours publié pour le moment.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>
</body>
</html>