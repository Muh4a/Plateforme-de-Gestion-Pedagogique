<?php
require_once __DIR__ . "/../enums/Role.php";
require_once __DIR__ . "/../enums/Statut.php";
class Utilisateur {
    private ?string $id;
    private string $nom;
    private string $prenom;
    private string $identifiantConnexion;
    private string $motDePasseHash;
    private readonly Role $role;
    private Statut $statut;
    private ?int $groupeId;
    public function __construct(?string $id, string $nom, string $prenom, string $identifiantConnexion, string $motDePasseHash, Role $role, ?int $groupeId, Statut $statut) {
        $this->id = $id;
        $this->setNom($nom);
        $this->setPrenom($prenom);
        $this->setIdentifiantConnexion($identifiantConnexion);
        $this->setMotDePasseHash($motDePasseHash);
        $this->role = $role;
        $this->setGroupeId($groupeId);
        $this->setStatut($statut);
    }
    public function getId() : ?string {
        return $this->id;
    }
    public function getNom() : string {
        return $this->nom;
    }
    public function setNom(string $nom): void {
        if (trim($nom) === "") {
        throw new InvalidArgumentException("Entrez un nom valide");
        }
        $this->nom = trim($nom);
    }
    public function getPrenom() : string {
        return $this->prenom;
    }
    public function setPrenom(string $prenom) : void {
        if (trim($prenom) === "") {
        throw new InvalidArgumentException("Entrez un prénom valide");
        }
        $this->prenom = trim($prenom);
    }
    public function getIdentifiantConnexion() : string {
        return $this->identifiantConnexion;
    }
    public function setIdentifiantConnexion(string $identifiantConnexion) : void {
        if (trim($identifiantConnexion) === "") {
            throw new InvalidArgumentException("Entrez un identifiant de connexion valide");
        }
        $this->identifiantConnexion = trim($identifiantConnexion);
    }
    public function setMotDePasseHash(string $motDePasseHash) : void {
        if ($motDePasseHash === "") {
            throw new InvalidArgumentException("Entrez un mot de passe valide");
        }
        $this->motDePasseHash = $motDePasseHash;
    }
    public function verifierMotDePasse(string $motDePasse): bool {
        return password_verify($motDePasse, $this->motDePasseHash);
    }
    public function getRole() : Role {
        return $this->role;
    }
    public function getStatut() : Statut {
        return $this->statut;
    }
    public function setStatut(Statut $statut) : void {
        $this->statut = $statut;
    }
    public function getGroupeId() : ?int {
        return $this->groupeId;
    }
    public function setGroupeId(?int $groupeId): void {
        if ($groupeId !== null && $groupeId <= 0) {
            throw new InvalidArgumentException("L'identifiant du groupe doit être positif");
        }
        if ($this->role === Role::ETUDIANT && $groupeId === null) {
            throw new InvalidArgumentException("Un étudiant doit obligatoirement appartenir à un groupe");
        }
        if ($this->role !== Role::ETUDIANT && $groupeId !== null) {
            throw new InvalidArgumentException("Seuls les étudiants peuvent appartenir à un groupe");
        }
        $this->groupeId = $groupeId;
    }
    public function activer() : void {
        $this->setStatut(Statut::ACTIF);
    }
    public function desactiver() : void {
        $this->setStatut(Statut::INACTIF);
    }
}