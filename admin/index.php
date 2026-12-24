<?php
require_once __DIR__ . "/../includes/auth.php";
$user = exigerRole(Role::ADMINISTRATEUR);
?>
<h1>Bonjour <?= htmlspecialchars($user->getPrenom()) ?></h1>
<a href="../logout.php">Déconnexion</a>