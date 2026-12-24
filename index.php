<?php
require_once __DIR__ . "/includes/auth.php";
$user = exigerRole();

$page = match ($user->getRole()) {
    Role::ADMINISTRATEUR => "admin/index.php",
    Role::PROFESSEUR     => "professeur/index.php",
    Role::ETUDIANT       => "etudiant/index.php",
};
header("Location: $page");
exit;