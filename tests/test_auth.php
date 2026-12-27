<?php

require_once __DIR__ . "/../config/dbh.inc.php";
require_once __DIR__ . "/../services/AuthService.php";

$utilisateurDAO = new UtilisateurDAO($pdo);
$authService = new AuthService($utilisateurDAO);

try {
    $user = $authService->connexion("admin", "admin");

    echo "Test 1 : Réussi — " . $user->getIdentifiantConnexion() . "<br>";

} catch (DomainException $e) {
    echo "Test 1 : Échec — " . $e->getMessage() . "<br>";
}

// 2. Mauvais mot de passe
try {
    $authService->connexion("prof_test", "MauvaisMotDePasse");

    echo "Test 2 : Échec — La connexion aurait dû être refusée.<br>";

} catch (DomainException $e) {
    echo "Test 2 : Réussi — Connexion refusée: " . htmlspecialchars($e->getMessage()) . "<br>";
}


try {
    $authService->connexion("etudiant_test", "etud_test");

    echo "Test 3 : Échec — Le compte aurait dû être refusé.<br>";

} catch (DomainException $e) {
    echo "Test 3 : Réussi — Connexion refusée: " . htmlspecialchars($e->getMessage()) . "<br>";
}

try {
    $authService->connexion("inconnu", "x");
    echo "Test 4 : Échec<br>";
} catch (DomainException $e) {
    echo "Test 4 : Réussi — " . htmlspecialchars($e->getMessage()) . "<br>";
}