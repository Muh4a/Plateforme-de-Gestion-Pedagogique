<?php 
require_once __DIR__ . "/../config/dbh.inc.php";
require_once __DIR__ . "/../dao/CoursDAO.php";

$dao = new CoursDAO($pdo);

try {
    // $creerCours = $dao->creer(
    //     'Introduction a PHP',
    //     null,
    //     1
    // );
    // echo "Création réussie";

    

} catch (Throwable $th) {
    echo "Erreur : " . htmlspecialchars($th->getMessage());
}