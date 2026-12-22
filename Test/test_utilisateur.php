<?php

require_once __DIR__ . "/config/dbh.inc.php";
require_once __DIR__ . "/models/UtilisateurDAO.php";

$dao = new UtilisateurDAO($pdo);

try {
    $utilisateur = $dao->creer(
        "Directeur",
        "Ecole",
        "admin",
        password_hash("admin", PASSWORD_DEFAULT),
        Role::ADMINISTRATEUR,
        null
    );

    echo "Utilisateur créé avec succès !<br>";
    echo "Identifiant : " . $utilisateur->getId() . "<br>";
    echo "Nom : " . $utilisateur->getNom() . "<br>";
    echo "Prénom : " . $utilisateur->getPrenom() . "<br>";

} catch (Throwable $e) {
    echo "Erreur : " . htmlspecialchars($e->getMessage());
}
