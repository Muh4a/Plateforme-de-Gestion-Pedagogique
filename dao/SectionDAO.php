<?php

require_once __DIR__ . "/../models/Section.php";

class SectionDAO {
    private PDO $pdo;
    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function creer(string $nom) : Section {
        try {
            $this->pdo->beginTransaction();

            $sql = "INSERT INTO sections (nom) VALUES (?);";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$nom]);

            $id = (int) $this->pdo->lastInsertId();
            $section = new Section($id, $nom);

            $this->pdo->commit();
            return $section;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function hydrater(array $donnees): Section {
        return new Section(
            (int) $donnees['id'],
            $donnees['nom'],
        );
    }
    public function trouverParId(int $id): ?Section {
        $sql = "SELECT * FROM sections WHERE id = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $donnees = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$donnees) {
            return null;
        }
        return $this->hydrater($donnees);
    }
    public function trouverParNom(string $nom): ?Section {
        $sql = "SELECT * FROM sections WHERE nom = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$nom]);
        $donnees = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$donnees) {
            return null;
        }
        return $this->hydrater($donnees);
    }
    public function listerTous() : array {
        $sql = "SELECT * FROM sections;";
        $stmt = $this->pdo->query($sql);
        $donnees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(
            fn(array $ligne): Section => $this->hydrater($ligne),
            $donnees
        );
    }
    public function modifier(Section $section): bool {
        $sql = "UPDATE sections SET nom = ? WHERE id = ?;";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $section->getNom(),
            $section->getId()
        ]);
    }
    public function supprimer(int $id): bool {
        if (!$this->trouverParId($id)) {
            return false;
        }
        $sql = "DELETE FROM sections WHERE id = ?;";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$id]);
    }
}
