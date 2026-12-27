<?php
require_once __DIR__ . "/../dao/AffectationDAO.php";

// Renvoie l'affectation de l'URL (?affectation=ID) si elle concerne le groupe de l'étudiant connecté.
// Sinon 404 (même réponse si elle n'existe pas ou concerne un autre groupe).
function exigerAffectationDeLEtudiant(Utilisateur $user): Affectation {
    global $pdo;

    $id = filter_var($_GET["affectation"] ?? null, FILTER_VALIDATE_INT);
    $affectation = $id ? (new AffectationDAO($pdo))->trouverParId($id) : null;

    if ($affectation === null
        || $user->getGroupeId() === null
        || $affectation->getGroupeId() !== $user->getGroupeId()) {
        http_response_code(404);
        exit("Module introuvable.");
    }
    return $affectation;
}