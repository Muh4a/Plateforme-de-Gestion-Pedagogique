<?php
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../dao/CoursDAO.php";
require_once __DIR__ . "/../../dao/SupportPedagogiqueDAO.php";
require_once __DIR__ . "/../../includes/affectation_professeur.php";
require_once __DIR__ . "/../../includes/upload_support.php";
$user = exigerRole(Role::PROFESSEUR);
$affectation = exigerAffectationDuProfesseur($user);

$id = filter_input(INPUT_GET, "support", FILTER_VALIDATE_INT);
$support = $id ? (new SupportPedagogiqueDAO($pdo))->trouverParId($id) : null;
$cours = $support ? (new CoursDAO($pdo))->trouverParId($support->getCoursId()) : null;
$chemin = $support ? DOSSIER_SUPPORTS . "/" . basename($support->getCheminFichier()) : "";

// Le support doit appartenir à un cours de l'affectation du professeur connecté
if ($cours === null || $cours->getAffectationId() !== $affectation->getId() || !is_file($chemin)) {
    http_response_code(404);
    exit("Fichier introuvable.");
}

$nom = $support->getNomFichier();
$nomAscii = preg_replace('/[^A-Za-z0-9._-]/', "_", $nom);

header("Content-Type: application/octet-stream");
header("Content-Disposition: attachment; filename=\"$nomAscii\"; filename*=UTF-8''" . rawurlencode($nom));
header("Content-Length: " . filesize($chemin));
header("X-Content-Type-Options: nosniff");
readfile($chemin);
exit;