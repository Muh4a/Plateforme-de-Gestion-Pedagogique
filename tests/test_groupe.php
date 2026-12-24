<?php

require_once __DIR__ . "/../config/dbh.inc.php";
require_once __DIR__ . "/../dao/GroupeDAO.php";

$dao = new GroupeDAO($pdo);

try {
    // $creationGroupe = $dao->creer("A", 2);
    // echo "Groupe créer avec succés";

    $groupes = $dao->trouverParNomEtSection("A", 1);
    echo "Identifiant : " . $groupes->getId() . "<br/>";
    echo "Nom : " . $groupes->getNom() . "<br/>";
    echo "Section : " . $groupes->getSectionId();


} catch (Throwable $th) {
    echo "Erreur : " . htmlspecialchars($th->getMessage());
}