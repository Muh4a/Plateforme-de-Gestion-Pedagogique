<?php

require_once __DIR__ . "/../config/dbh.inc.php";
require_once __DIR__ . "/../dao/UtilisateurDAO.php";

$dao = new UtilisateurDAO($pdo);

try {
    // $utilisateur = $dao->creer(
    //     "Directeur",
    //     "INSFP",
    //     "admin",
    //     password_hash("admin", PASSWORD_DEFAULT),
    //     Role::ADMINISTRATEUR,
    //     null
    // );
    // $utilisateur = $dao->creer(
    //     "Professeur",
    //     "TEST",
    //     "prof_test",
    //     password_hash("prof_test", PASSWORD_DEFAULT),
    //     Role::PROFESSEUR,
    //     null
    // );
    // $utilisateur = $dao->creer(
    //     "Etudiant",
    //     "TEST",
    //     "etudiant_test",
    //     password_hash("etud_test", PASSWORD_DEFAULT),
    //     Role::ETUDIANT,
    //     3
    // );

    // echo "Utilisateur créé avec succès !<br>";
    // echo "Identifiant : " . $utilisateur->getId() . "<br>";
    // echo "Nom : " . $utilisateur->getNom() . "<br>";
    // echo "Prénom : " . $utilisateur->getPrenom() . "<br>";

    // $utilisateur = $dao->trouverParId("ADM0001");
    // echo "Utilisateur trouvé" . "<br>";
    // echo "Identifiant : " . $utilisateur->getId() . "<br>";
    // echo "Nom : " . $utilisateur->getNom() . "<br>";
    // echo "Prenom : " . $utilisateur->getPrenom() . "<br>";
    // echo "Identifiant connexion : " . $utilisateur->getIdentifiantConnexion() . "<br>";
    // echo "Role : " . $utilisateur->getRole()->name . "<br>";
    // if ($utilisateur->getRole()->name === "ETUDIANT") {
    //     echo "Groupe : " . $utilisateur->getGroupeId() . "<br>";
    // }
    // echo "Statut de compte : " . $utilisateur->getStatut()->name . "<br>";

    // echo "<br>" . "<br>";

    // $utilisateur = $dao->trouverParIdentifiantConnexion("admin");
    // echo "Utilisateur trouvé" . "<br>";
    // echo "Identifiant : " . $utilisateur->getId() . "<br>";
    // echo "Nom : " . $utilisateur->getNom() . "<br>";
    // echo "Prenom : " . $utilisateur->getPrenom() . "<br>";
    // echo "Identifiant connexion : " . $utilisateur->getIdentifiantConnexion() . "<br>";
    // echo "Role : " . $utilisateur->getRole()->name . "<br>";
    // if ($utilisateur->getRole()->name === "ETUDIANT") {
    //     echo "Groupe : " . $utilisateur->getGroupeId() . "<br>";
    // }
    // echo "Statut de compte : " . $utilisateur->getStatut()->name . "<br>";

    // $stmt = $pdo->prepare("SELECT mot_de_passe_hash FROM utilisateurs WHERE id = ?;");
    // $stmt->execute(["ADM0001"]);
    // $motDePasseHash = $stmt->fetchColumn();
    // $utilisateur = $dao->trouverParId("ADM0001");
    // $utilisateurModifie = new Utilisateur(
    //     $utilisateur->getId(),
    //     "Moh",
    //     "Dz",
    //     $utilisateur->getIdentifiantConnexion(),
    //     $motDePasseHash,
    //     $utilisateur->getRole(),
    //     $utilisateur->getGroupeId(),
    //     $utilisateur->getStatut()
    // );
    // $resultat = $dao->modifier($utilisateurModifie);
    // if ($resultat) {
    //     echo "Utilisateur modifié avec succès !<br>";
    // } else {
    //     echo "Aucune ligne modifiée.<br>";
    // }

    // $utilisateurVerifie = $dao->trouverParId("ADM0001");

    // echo "Nom après modification : " . $utilisateurVerifie->getNom();

    // $utilisateurs = $dao->listerParRole(Role::ADMINISTRATEUR);
    // foreach ($utilisateurs as $utilisateur) {
    //     echo $utilisateur->getId() . " - ";
    //     echo $utilisateur->getNom() . " ";
    //     echo $utilisateur->getPrenom() . "<br>";
    // }

    $utilisateurs = $dao->listerTous();
    foreach ($utilisateurs as $utilisateur) {
        echo $utilisateur->getId() . " - ";
        echo $utilisateur->getNom() . " ";
        echo $utilisateur->getPrenom() . "<br>";
    }

} catch (Throwable $th) {
    echo "Erreur : " . htmlspecialchars($th->getMessage());
}
