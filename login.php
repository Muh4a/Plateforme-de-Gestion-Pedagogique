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
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Connexion - INSFP Connect</title>
    <link rel="stylesheet" href="assets/login.css" />
    <link rel="icon" href="Images/Logo.png" />
  </head>
  <body class="body-login-page">
    <header class="header-login">
      <img src="assets/Images/Drapeau Algérie.png" alt="Drapeau Algérie" class="dz" />
      <div class="radp-mefp">
        <div class="radp">
          <p>REPUBLIQUE ALGERIENNE DEMOCRATIQUE ET POPULAIRE</p>
        </div>
        <div class="mefp">
          <p>Ministère de l'enseignement et de la formation professionnels</p>
        </div>
      </div>
      <img
        src="assets/Images/Logo Ministere.png"
        alt="Logo Ministère"
        class="ministere"
      />
    </header>
    <main class="login">
      <h1 class="title">Plateforme de Gestion Pédagogique</h1>
      <div class="login-card">
        <div class="login-card-content">
          <div class="login-card-content-title">
            <img src="assets/Images/Logo INSFP.png" alt="Logo INSFP" />
            <p>Institut National Spécialisé de Formation Professionnelle</p>
          </div>
          <div class="login-forms">
            <form action="" method="POST">
              <div class="matricule">
                <input
                  type="text"
                  name="identifiant"
                  placeholder="Nom d'utilisateur"
                  required
                />
              </div>
              <div class="mdp">
                <input
                  type="password"
                  name="mot_de_passe"
                  placeholder="Mot de passe"
                  required
                />
              </div>
              <div class="btn-connect">
                <button type="submit">Se connecter</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </main>
    <footer class="footer-login">
      <a class="lien-mefp" href="https://mvet.gov.dz" target="_blank"
        >Ministère de la Formation et de l’Enseignement professionnels</a
      >
      <p class="lien-github">
        Developpé par :
        <a href="https://github.com/Muh4a" target="_blank">Muh4a</a>
        &
        <a href="https://github.com/zakabrb98" target="_blank">Zaka</a>
      </p>
    </footer>
  </body>
</html>
