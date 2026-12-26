<?php
require_once __DIR__ . "/../../includes/auth.php";
$user = exigerRole(Role::ADMINISTRATEUR);

if ($_SERVER["REQUEST_METHOD"] !== "POST"
    || !hash_equals($_SESSION["csrf"] ?? "", $_POST["csrf"] ?? "")) {
    http_response_code(403);
    exit("Requête invalide.");
}

$id = $_POST["id"] ?? "";
$action = $_POST["action"] ?? "";
$dao = new UtilisateurDAO($pdo);

if ($id !== $user->getId()) {
    try {
        if ($action === "activer") $dao->activer($id);
        if ($action === "desactiver") $dao->desactiver($id);
    } catch (DomainException | InvalidArgumentException $e) {
        // Déjà dans cet état ou compte introuvable : rien à faire
    }
}

header("Location: liste.php");
exit;