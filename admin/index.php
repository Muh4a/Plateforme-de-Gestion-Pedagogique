<?php
require_once __DIR__ . "/../includes/auth.php";
foreach (["Section", "Groupe", "Module", "Affectation"] as $nom) {
    require_once __DIR__ . "/../dao/{$nom}DAO.php";
}
$user = exigerRole(Role::ADMINISTRATEUR);

$utilisateurs = (new UtilisateurDAO($pdo))->listerTous();
$total = count($utilisateurs);

// titre => [total, lien, couleur, icône]
$cartes = [
    "Utilisateurs" => [$total, "utilisateurs/liste.php", "#2f6fe4", "👥"],
    "Sections" => [count((new SectionDAO($pdo))->listerTous()), "sections/index.php", "#2e9e6b", "🏫"],
    "Groupes" => [count((new GroupeDAO($pdo))->listerTous()), "groupes/index.php", "#7652c4", "🎓"],
    "Modules" => [count((new ModuleDAO($pdo))->listerTous()), "modules/index.php", "#e09b1a", "📘"],
    "Affectations" => [count((new AffectationDAO($pdo))->listerTous()), "affectations/index.php", "#1f929c", "🔗"],
];

// Répartition par rôle
$roles = [
    "ETUDIANT" => ["Étudiants", "#2f6fe4"],
    "PROFESSEUR" => ["Professeurs", "#2e9e6b"],
    "ADMINISTRATEUR" => ["Administrateurs", "#7652c4"],
];
$nombres = array_count_values(array_map(fn($u) => $u->getRole()->name, $utilisateurs));

$debut = 0;
$segments = [];
foreach ($roles as $cle => [, $couleur]) {
    $fin = $debut + (($nombres[$cle] ?? 0) / max($total, 1)) * 100;
    $segments[] = "$couleur {$debut}% {$fin}%";
    $debut = $fin;
}

$actions = [
    "Ajouter un utilisateur" => "utilisateurs/ajouter.php",
    "Créer une section" => "sections/ajouter.php",
    "Créer un groupe" => "groupes/ajouter.php",
    "Ajouter un module" => "modules/ajouter.php",
    "Créer une affectation" => "affectations/ajouter.php",
];

$base = "";
$actif = "accueil";
require __DIR__ . "/../includes/header_admin.php";
?>
<link rel="stylesheet" href="../assets/admin_accueil.css">

<div class="accueil">
    <section class="bienvenue">
        <h1>Bonjour, <?= htmlspecialchars($user->getPrenom()) ?> 👋</h1>
        <p>Bienvenue sur votre plateforme de gestion pédagogique.</p>
    </section>

    <div class="cartes">
        <?php foreach ($cartes as $titre => [$nombre, $lien, $couleur, $icone]): ?>
            <div class="carte" style="--c: <?= $couleur ?>">
                <span class="icone"><?= $icone ?></span>
                <div>
                    <h2><?= $titre ?></h2>
                    <strong><?= $nombre ?></strong>
                </div>
                <a href="<?= $lien ?>">Gérer →</a>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="bas">
        <section class="bloc">
            <h3>Aperçu général</h3>
            <div class="apercu">
                <div class="anneau" style="background: conic-gradient(<?= implode(", ", $segments) ?>)">
                    <div><strong><?= $total ?></strong>Utilisateurs</div>
                </div>
                <ul>
                    <?php foreach ($roles as $cle => [$libelle, $couleur]): ?>
                        <?php $n = $nombres[$cle] ?? 0; ?>
                        <li style="--c: <?= $couleur ?>">
                            <span><?= $libelle ?></span>
                            <b><?= $n ?></b>
                            <small>(<?= round($n * 100 / max($total, 1), 1) ?> %)</small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>

        <section class="bloc">
            <h3>Actions rapides</h3>
            <?php foreach ($actions as $libelle => $lien): ?>
                <?php if (file_exists(__DIR__ . "/" . $lien)): ?>
                    <a class="action" href="<?= $lien ?>"><?= $libelle ?> <span>›</span></a>
                <?php else: ?>
                    <span class="action inactive"><?= $libelle ?> <small>Bientôt</small></span>
                <?php endif; ?>
            <?php endforeach; ?>
        </section>
    </div>
</div>
</main>
<footer class="pied">Institut National Spécialisé de Formation Professionnelle</footer>
</body></html>