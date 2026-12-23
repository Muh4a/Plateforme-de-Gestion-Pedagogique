<?php

require_once __DIR__ . "/../models/Affectation.php";

class AffectationDAO {
    private PDO $pdo;
    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function creer(string $professeurId, int $groupeId, int $moduleId) : Affectation {
        try {
            $this->pdo->beginTransaction();

            $sql = "INSERT INTO affectations (professeur_id, groupe_id, module_id) VALUES (?, ?, ?);";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$professeurId, $groupeId, $moduleId]);

            $id = (int) $this->pdo->lastInsertId();
            $affectation = new Affectation($id, $professeurId, $groupeId, $moduleId);
            $this->pdo->commit();
            return $affectation;
        } catch (Throwable $th) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $th;
        }
        
    }
    private function hydrater(array $donnees): Affectation {
        return new Affectation(
            (int) $donnees['id'],
            $donnees['professeur_id'],
            (int) $donnees['groupe_id'],
            (int) $donnees['module_id']
        );
    }
    public function trouverParId(int $id): ?Affectation {
        $sql = "SELECT * FROM affectations WHERE id = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $donnees = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$donnees) {
            return null;
        }
        return $this->hydrater($donnees);
    }
    public function trouverParGroupeEtModule(int $groupeId, int $moduleId): ?Affectation {
        $sql = "SELECT * FROM affectations WHERE groupe_id = ? AND module_id = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$groupeId, $moduleId]);
        $donnees = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$donnees) {
            return null;
        }
        return $this->hydrater($donnees);
    }
    public function listerTous() : array {
        $sql = "SELECT * FROM affectations;";
        $stmt = $this->pdo->query($sql);
        $donnees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(
            fn(array $ligne): Affectation => $this->hydrater($ligne),
            $donnees
        );
    }
    public function listerParProfesseur(string $professeurId) : array {
        $sql = "SELECT * FROM affectations WHERE professeur_id = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$professeurId]);
        $donnees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(
            fn(array $ligne) : Affectation => $this->hydrater($ligne),
            $donnees
        );
    }
    public function listerParGroupe(int $groupeId) : array {
        $sql = "SELECT * FROM affectations WHERE groupe_id = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$groupeId]);
        $donnees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(
            fn(array $ligne) : Affectation => $this->hydrater($ligne),
            $donnees
        );
    }
    public function listerParModule(int $moduleId) : array {
        $sql = "SELECT * FROM affectations WHERE module_id = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$moduleId]);
        $donnees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(
            fn(array $ligne) : Affectation => $this->hydrater($ligne),
            $donnees
        );
    }
    public function modifier(Affectation $affectation): bool {
        $sql = "UPDATE affectations SET professeur_id = ? WHERE id = ?;";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $affectation->getProfesseurId(),
            $affectation->getId()
        ]);
    }
    public function supprimer(int $id) : bool {
        if (!$this->trouverParId($id)) {
            return false;
        }
        $sql = "DELETE FROM affectations WHERE id = ?;";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$id]);
    }
}