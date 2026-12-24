<?php
require_once __DIR__ . "/../dao/UtilisateurDAO.php";

class AuthService {
    private UtilisateurDAO $utilisateur;
    public function __construct(UtilisateurDAO $utilisateur) {
        $this->utilisateur = $utilisateur;
    }
    public function connexion(string $identifiantConnexion, string $motDePasse) : Utilisateur {
        $user = $this->utilisateur->trouverParIdentifiantConnexion(trim($identifiantConnexion));
        if ($user === null || !$user->verifierMotDePasse($motDePasse)) {
            throw new DomainException("Identifiant ou mot de passe incorrect.");
        }
        if ($user->getStatut() !== Statut::ACTIF) {
            throw new DomainException("Compte inactif.");
        }
        return $user;
    }
}