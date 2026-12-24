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

    private function hydrater(array $donnees): Utilisateur {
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
    public function trouverParId(string $id) : ?Utilisateur {
        $sql = "SELECT * FROM utilisateurs WHERE id = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $donnees = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$donnees) {
            return null;
        }
        return $this->hydrater($donnees);
    }
    public function trouverParIdentifiantConnexion(string $identifiant): ?Utilisateur {
        $sql = "SELECT * FROM utilisateurs WHERE identifiant_connexion = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$identifiant]);
        $donnees = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$donnees) {
            return null;
        }
        return $this->hydrater($donnees);
    }

    public function modifier(Utilisateur $utilisateur): bool {
        $sql = "UPDATE utilisateurs SET nom = ?, prenom = ?, identifiant_connexion = ?, groupe_id = ?, statut = ? WHERE id = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $utilisateur->getNom(),
            $utilisateur->getPrenom(),
            $utilisateur->getIdentifiantConnexion(),
            $utilisateur->getGroupeId(),
            $utilisateur->getStatut()->name,
            $utilisateur->getId()
        ]);
        return $stmt->rowCount() > 0;
    }
    private function modifierStatut(Utilisateur $utilisateur): bool {
        $sql = "UPDATE utilisateurs SET statut = ? WHERE id = ?;";
        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            $utilisateur->getStatut()->name,
            $utilisateur->getId()
        ]);

        return $stmt->rowCount() > 0;
    }

    public function desactiver(string $id) : bool {
        $utilisateur = $this->trouverParId($id);
        if ($utilisateur === null) {
            throw new InvalidArgumentException("Aucun utilisateur trouvé");
        }
        if ($utilisateur->getStatut() === Statut::INACTIF) {
            throw new DomainException("Ce compte est déjà inactif.");
        }
        $utilisateur->desactiver();
        return $this->modifierStatut($utilisateur);
    }
    public function activer(string $id): bool {
        $utilisateur = $this->trouverParId($id);
        if ($utilisateur === null) {
            throw new InvalidArgumentException("Aucun utilisateur trouvé");
        }
        if ($utilisateur->getStatut() === Statut::ACTIF) {
            throw new DomainException("Ce compte est déjà actif.");
        }
        $utilisateur->activer();
        return $this->modifierStatut($utilisateur);
    }
    public function listerTous() : array {
        $sql = "SELECT * FROM utilisateurs;";
        $stmt = $this->pdo->query($sql);
        $donnees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(
            fn(array $ligne): Utilisateur => $this->hydrater($ligne),
            $donnees
        );
    }
    public function listerParRole(Role $role) : array {
        $sql = "SELECT * FROM utilisateurs WHERE role = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$role->name]);
        $donnees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(
            fn(array $ligne): Utilisateur => $this->hydrater($ligne),
            $donnees
        );
    }
    public function listerParStatut(Statut $statut) : array {
        $sql = "SELECT * FROM utilisateurs WHERE statut = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$statut->name]);
        $donnees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(
            fn(array $ligne): Utilisateur => $this->hydrater($ligne),
            $donnees
        );
    }
    public function listerParGroupe(int $groupeId): array {
        $sql = "SELECT * FROM utilisateurs WHERE groupe_id = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$groupeId]);
        $donnees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(
            fn(array $ligne): Utilisateur => $this->hydrater($ligne),
            $donnees
        );
    }
    public function listerParSection(int $sectionId): array {
        $sql = "SELECT u.*
            FROM utilisateurs u
            INNER JOIN groupes g ON g.id = u.groupe_id
            WHERE g.section_id = ?
            ORDER BY u.nom, u.prenom;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$sectionId]);
        $donnees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(
            fn(array $ligne): Utilisateur => $this->hydrater($ligne),
            $donnees
        );
    }
}