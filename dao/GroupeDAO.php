<?php

require_once __DIR__ . "/../models/Groupe.php";

class GroupeDAO {
    private PDO $pdo;
    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function creer(string $nom, int $sectionId) : Groupe {
        try {
            $this->pdo->beginTransaction();
            
            $sql = "INSERT INTO groupes (nom, section_id) VALUES (?, ?);";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$nom, $sectionId]);

            $id = (int) $this->pdo->lastInsertId();
            $groupe = new Groupe($id, $nom, $sectionId);
            $this->pdo->commit();
            return $groupe;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function hydrater(array $donnees): Groupe {
        return new Groupe(
            (int) $donnees['id'],
            $donnees['nom'],
            (int) $donnees['section_id']
        );
    }

    public function trouverParId(int $id): ?Groupe {
        $sql = "SELECT * FROM groupes WHERE id = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $donnees = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$donnees) {
            return null;
        }
        return $this->hydrater($donnees);
    }
    public function trouverParNomEtSection(string $nom, int $sectionId): ?Groupe {
        $sql = "SELECT * FROM groupes WHERE nom = ? AND section_id = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$nom, $sectionId]);
        $donnees = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$donnees) {
            return null;
        }
        return $this->hydrater($donnees);
    }

    public function listerTous() : array {
        $sql = "SELECT * FROM groupes;";
        $stmt = $this->pdo->query($sql);
        $donnees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(
            fn(array $ligne): Groupe => $this->hydrater($ligne),
            $donnees
        );
    }
    public function listerParSection(int $sectionId) : array {
        $sql = "SELECT * FROM groupes WHERE section_id = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$sectionId]);
        $donnees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(
            fn(array $ligne): Groupe => $this->hydrater($ligne),
            $donnees
        );
    }
    public function modifier(Groupe $groupe): bool {
        $sql = "UPDATE groupes SET nom = ? WHERE id = ?;";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $groupe->getNom(),
            $groupe->getId()
        ]);
    }
    public function supprimer(int $id): bool {
        if (!$this->trouverParId($id)) {
            return false;
        }
        $sql = "DELETE FROM groupes WHERE id = ?;";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$id]);
    }
}