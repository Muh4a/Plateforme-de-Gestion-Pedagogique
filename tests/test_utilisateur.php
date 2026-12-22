<?php

require_once __DIR__ . "/../config/dbh.inc.php";
require_once __DIR__ . "/../dao/UtilisateurDAO.php";

$dao = new UtilisateurDAO($pdo);

try {
    // $utilisateur = $dao->creer(
    //     "Directeur",
    //     "Ecole",
    //     "admin",
    //     password_hash("admin", PASSWORD_DEFAULT),
    //     Role::ADMINISTRATEUR,
    //     null
    // );

    // echo "Utilisateur créé avec succès !<br>";
    // echo "Identifiant : " . $utilisateur->getId() . "<br>";
    // echo "Nom : " . $utilisateur->getNom() . "<br>";
    // echo "Prénom : " . $utilisateur->getPrenom() . "<br>";

    $utilisateur = $dao->trouverParId("ADM0002");
    echo "Utilisateur trouvé" . "<br>";
    echo "Identifiant : " . $utilisateur->getId() . "<br>";
    echo "Nom : " . $utilisateur->getNom() . "<br>";
    echo "Prenom : " . $utilisateur->getPrenom() . "<br>";
    echo "Identifiant connexion : " . $utilisateur->getIdentifiantConnexion() . "<br>";
    echo "Role : " . $utilisateur->getRole()->name . "<br>";
    if ($utilisateur->getRole()->name === "ETUDIANT") {
        echo "Groupe : " . $utilisateur->getGroupeId() . "<br>";
    }
    echo "Statut de compte : " . $utilisateur->getStatut()->name . "<br>";
} catch (Throwable $e) {
    echo "Erreur : " . htmlspecialchars($e->getMessage());
}
