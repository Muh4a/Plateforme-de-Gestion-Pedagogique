<?php
session_start();
require_once __DIR__ . "/config/dbh.inc.php";
require_once __DIR__ . "/services/AuthService.php";

$erreur = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        $auth = new AuthService(new UtilisateurDAO($pdo));
        $user = $auth->connexion($_POST["identifiant"] ?? "", $_POST["mot_de_passe"] ?? "");

        session_regenerate_id(true);
        $_SESSION["user_id"] = $user->getId();
        $_SESSION["role"] = $user->getRole()->name;

        header("Location: index.php");
        exit;
    } catch (DomainException $e) {
        $erreur = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="utf-8"><title>Connexion</title></head>
<body>
    <?php if ($erreur): ?><p><?= htmlspecialchars($erreur) ?></p><?php endif; ?>
    <form method="post">
        <label>Identifiant <input name="identifiant" required></label>
        <label>Mot de passe <input type="password" name="mot_de_passe" required></label>
        <button>Se connecter</button>
    </form>
</body>
</html>