<?php
session_start();
require_once __DIR__ . "/../config/dbh.inc.php";
require_once __DIR__ . "/../dao/UtilisateurDAO.php";
require_once __DIR__ . "/acces_refuse.php";

function cheminVersRacine(): string {
    // Racine du projet = dossier parent de includes/
    $racine = realpath(__DIR__ . "/..");
    // Dossier du script réellement exécuté (ex. .../admin/sections)
    $dossier = dirname(realpath($_SERVER["SCRIPT_FILENAME"]));
    // Partie du chemin située sous la racine
    $relatif = trim(substr($dossier, strlen($racine)), DIRECTORY_SEPARATOR);

    $profondeur = $relatif === "" ? 0 : substr_count($relatif, DIRECTORY_SEPARATOR) + 1;
    return str_repeat("../", $profondeur);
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
        pageAccesRefuse($user->getRole());
    }
    return $user;
}