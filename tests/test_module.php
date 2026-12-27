<?php

require_once __DIR__ . "/../config/dbh.inc.php";
require_once __DIR__ . "/../dao/ModuleDAO.php";

$dao = new ModuleDAO($pdo);

try {
    // $creer = $dao->creer("PHP");
    // echo "Module créer" . "<br/>";

    echo "-----------" . "<br/>";

    $modules = $dao->trouverParNom("PHP");
    echo "Identifiant : " . $modules->getId() . "<br/>";
    echo "Nom : " . $modules->getNom() . "<br/>";
} catch (Throwable $th) {
    echo "Erreur : " . htmlspecialchars($th->getMessage());
}