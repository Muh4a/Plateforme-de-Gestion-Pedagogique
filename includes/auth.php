<?php
session_start();
require_once __DIR__ . "/../config/dbh.inc.php";
require_once __DIR__ . "/../dao/UtilisateurDAO.php";

function cheminVersRacine(): string {
    // includes/ est toujours directement sous le projet racine.
    // Un "../" depuis includes/auth.php → racine du projet.
    return "../";
}

function exigerRole(Role ...$roles): Utilisateur {
    global $pdo;

    $id = $_SESSION["user_id"] ?? null;
    $user = $id ? (new UtilisateurDAO($pdo))->trouverParId($id) : null;

    if ($user === null || $user->getStatut() !== Statut::ACTIF) {
        session_unset();
        header("Location: " . cheminVersRacine() . "login.php");
        exit;
    }
    if ($roles && !in_array($user->getRole(), $roles, true)) {
        http_response_code(403);
        exit("Accès refusé.");
    }
    return $user;
}