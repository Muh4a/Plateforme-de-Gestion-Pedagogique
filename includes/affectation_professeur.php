<?php
require_once __DIR__ . "/../dao/AffectationDAO.php";
function exigerAffectationDuProfesseur(Utilisateur $user): Affectation {
    global $pdo;

    $id = filter_var($_GET["affectation"] ?? null, FILTER_VALIDATE_INT);
    $affectation = $id ? (new AffectationDAO($pdo))->trouverParId($id) : null;

    if ($affectation === null || $affectation->getProfesseurId() !== $user->getId()) {
        http_response_code(404);
        exit("Affectation introuvable.");
    }
    return $affectation;
}