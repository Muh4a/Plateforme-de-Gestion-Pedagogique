<?php

require_once __DIR__ . "/../models/Utilisateur.php";
require_once __DIR__ . "/../services/GenerateurIdentifiantUtilisateur.php";
require_once __DIR__ . "/../enums/Role.php";
require_once __DIR__ . "/../enums/Statut.php";

class UtilisateurDAO {
    private PDO $pdo;
    private GenerateurIdentifiantUtilisateur $generateur;
    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
        $this->generateur = new GenerateurIdentifiantUtilisateur($pdo);
    }
    public function creer(string $nom, string $prenom, string $identifiantConnexion, string $motDePasseHash, Role $role, ?int $groupeId) : Utilisateur {
        try {
            $this->pdo->beginTransaction();

            $id = $this->generateur->generer($role);
            $utilisateur = new Utilisateur($id, $nom, $prenom, $identifiantConnexion, $motDePasseHash, $role, $groupeId, Statut::ACTIF);
            $sql = "INSERT INTO utilisateurs (id, nom, prenom, identifiant_connexion, mot_de_passe_hash, role, groupe_id, statut) VALUES (?, ?, ?, ?, ?, ?, ?, ?);";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$id, $nom, $prenom, $identifiantConnexion, $motDePasseHash, $role->name, $groupeId, Statut::ACTIF->name]);

            $this->pdo->commit();
            return $utilisateur;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
        
    }

    public function trouverParId(string $id) : ?Utilisateur {
        $sql = "SELECT * FROM utilisateurs WHERE id = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $donnees = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$donnees) {
            return null;
        }
        return new Utilisateur(
            $donnees['id'],
            $donnees['nom'],
            $donnees['prenom'],
            $donnees['identifiant_connexion'],
            $donnees['mot_de_passe_hash'],
            constant(Role::class . '::' . $donnees['role']),
            $donnees['groupe_id'] !== null ? (int) $donnees['groupe_id'] : null,
            constant(Statut::class . '::' . $donnees['statut'])
        );
    }
    
}