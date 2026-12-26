<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../dao/GroupeDAO.php";
require_once __DIR__ . "/../../dao/SectionDAO.php";
$user = exigerRole(Role::ADMINISTRATEUR);

$_SESSION["csrf"] ??= bin2hex(random_bytes(32));
$erreur = null;

$nom = trim($_POST["nom"] ?? "");
$prenom = trim($_POST["prenom"] ?? "");
$identifiant = trim($_POST["identifiant"] ?? "");
$role = $_POST["role"] ?? "ETUDIANT";
$groupe = (int) ($_POST["groupe_id"] ?? 0);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals($_SESSION["csrf"], $_POST["csrf"] ?? "")) {
        http_response_code(403);
        exit("Requête invalide.");
    }
    $mdp = $_POST["mot_de_passe"] ?? "";
    try {
        $roleChoisi = match ($role) {
            "ADMINISTRATEUR" => Role::ADMINISTRATEUR,
            "PROFESSEUR"     => Role::PROFESSEUR,
            "ETUDIANT"       => Role::ETUDIANT,
            default => throw new InvalidArgumentException("Rôle invalide."),
        };
        if (mb_strlen($nom) > 100 || mb_strlen($prenom) > 100 || mb_strlen($identifiant) > 20) {
            throw new InvalidArgumentException("Un champ est trop long.");
        }
        $groupeId = ($roleChoisi === Role::ETUDIANT && $groupe > 0) ? $groupe : null;

        (new UtilisateurDAO($pdo))->creer(
            $nom, $prenom, $identifiant,
            password_hash($mdp, PASSWORD_DEFAULT),
            $roleChoisi, $groupeId
        );
        header("Location: ../index.php");
        exit;
    } catch (InvalidArgumentException $e) {
        $erreur = $e->getMessage();
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? null) !== 1062) throw $e;
        $erreur = "Cet identifiant de connexion existe déjà.";
    }
}

$groupes = (new GroupeDAO($pdo))->listerTous();
$sections = new SectionDAO($pdo);
$base = "../";
$actif = "utilisateurs";
require __DIR__ . "/../../includes/header_admin.php";
?>
<link rel="stylesheet" href="../../assets/ajouter.css">

<div class="page-form">
    <h1>Ajouter un utilisateur</h1>
    <?php if ($erreur): ?><p class="erreur"><?= htmlspecialchars($erreur) ?></p><?php endif; ?>

    <form class="formulaire" method="post">
        <input type="hidden" name="csrf" value="<?= $_SESSION["csrf"] ?>">

        <label>Nom <input name="nom" maxlength="100" value="<?= htmlspecialchars($nom) ?>" required></label>
        <label>Prénom <input name="prenom" maxlength="100" value="<?= htmlspecialchars($prenom) ?>" required></label>
        <label>Identifiant <input name="identifiant" maxlength="20" value="<?= htmlspecialchars($identifiant) ?>" required></label>
        <label>Mot de passe <input type="password" name="mot_de_passe" minlength="8" required></label>

        <label>Rôle
            <select name="role">
                <?php foreach (["ETUDIANT", "PROFESSEUR", "ADMINISTRATEUR"] as $r): ?>
                    <option <?= $r === $role ? "selected" : "" ?>><?= $r ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Groupe (étudiant seulement)
            <select name="groupe_id">
                <option value="0">— Aucun —</option>
                <?php foreach ($groupes as $g): ?>
                    <option value="<?= $g->getId() ?>" <?= $g->getId() === $groupe ? "selected" : "" ?>>
                        <?= htmlspecialchars($sections->trouverParId($g->getSectionId())->getNom() . " / " . $g->getNom()) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <div class="boutons">
            <a href="liste.php">Annuler</a>
            <button>Ajouter</button>
        </div>
    </form>
</div>
</main>
</body>
</html>