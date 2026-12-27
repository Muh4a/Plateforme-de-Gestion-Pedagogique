<?php
function pageAccesRefuse(Role $role): void {
    http_response_code(403);

    $racine = cheminVersRacine();
    $accueil = $racine . match ($role) {
        Role::ADMINISTRATEUR => "admin/index.php",
        Role::PROFESSEUR     => "professeur/index.php",
        Role::ETUDIANT       => "etudiant/index.php",
    };
    $libelleRole = match ($role) {
        Role::ADMINISTRATEUR => "administrateur",
        Role::PROFESSEUR     => "professeur",
        Role::ETUDIANT       => "étudiant",
    };
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Accès refusé - Gestion Pédagogique</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background: #f4f6f9;
            color: #222;
        }
        header {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            padding: 14px 24px;
            background: #fff;
            border-bottom: 1px solid #e3e7ee;
        }
        header img { height: 44px; }
        header span { font-weight: 600; }
        main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .carte {
            background: #fff;
            max-width: 480px;
            width: 100%;
            padding: 40px 32px;
            border-radius: 12px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, .08);
            text-align: center;
        }
        .code {
            font-size: 56px;
            font-weight: 700;
            color: #c0392b;
            margin: 0;
        }
        h1 { font-size: 22px; margin: 8px 0 12px; }
        p { color: #555; line-height: 1.5; margin: 0 0 24px; }
        .actions { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }
        .actions a {
            padding: 10px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
        }
        .principal { background: #1f5fa8; color: #fff; }
        .secondaire { background: #eef1f6; color: #333; }
    </style>
</head>
<body>
<header>
    <img src="<?= $racine ?>assets/Images/Logo INSFP.png" alt="Logo INSFP">
    <span>Plateforme de Gestion Pédagogique</span>
</header>
<main>
    <section class="carte">
        <p class="code">403</p>
        <h1>Accès refusé</h1>
        <p>Cette page est réservée à un autre espace que le vôtre.
           Vous êtes connecté en tant que <?= $libelleRole ?>.</p>
        <div class="actions">
            <a class="principal" href="<?= $accueil ?>">Retour à mon espace</a>
            <a class="secondaire" href="<?= $racine ?>logout.php">Déconnexion</a>
        </div>
    </section>
</main>
</body>
</html>
<?php
    exit;
}