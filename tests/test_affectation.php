<?php 
require_once __DIR__ . "/../config/dbh.inc.php";
require_once __DIR__ . "/../dao/AffectationDAO.php";

$dao = new AffectationDAO($pdo);

try {
    // $affecter = $dao->creer('PRF0001', 3, 1);
    // echo "Affectation réussie";

    

} catch (Throwable $th) {
    echo "Erreur : " . htmlspecialchars($th->getMessage());
}