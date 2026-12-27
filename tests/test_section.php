<?php

require_once __DIR__ . "/../config/dbh.inc.php";
require_once __DIR__ . "/../dao/SectionDAO.php";

$dao = new SectionDAO($pdo);

try {
    // $section = $dao->creer("B");
    // echo 'Section créer';
    $sections = $dao->listerTous();
    echo $sections['nom'];
    
} catch (Throwable $th) {
    echo "Erreur : " . htmlspecialchars($th->getMessage());
}

