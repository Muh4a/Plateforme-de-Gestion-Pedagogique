<?php
$onglets = [
    "accueil" => ["Accueil", "index.php"],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Gestion Pédagogique</title>
    <link rel="stylesheet" href="<?= $base ?>../assets/header_admin_style.css">
</head>
<body>
<nav>
    <div class="logo">
        <img src="<?= $base ?>../assets/Images/Logo INSFP.png" alt="Logo INSFP">
        <span>Plateforme de Gestion Pédagogique</span>
    </div>
    <div class="espaces">
        <?php foreach ($onglets as $cle => [$libelle, $lien]): ?>
            <a href="<?= $base . $lien ?>" class="<?= $cle === $actif ? "actif" : "" ?>"><?= $libelle ?></a>
        <?php endforeach; ?>
    </div>
    <div class="deconnexion">
        <a href="<?= $base ?>../logout.php">Déconnexion</a>
    </div>
</nav>
