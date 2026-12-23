<?php

require_once __DIR__ . "/../models/Cours.php";

class CoursDAO {
    private PDO $pdo;
    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }
    private function hydrater(array $donnees): Cours {
        return new Cours(
            (int) $donnees['id'],
            $donnees['titre'],
            $donnees['description'],
            new DateTime($donnees['date_publication']),
            (int) $donnees['affectation_id']
        );
    }
    public function creer(string $titre, ?string $description, int $affectationId): Cours {
        try {
            $this->pdo->beginTransaction();

            $sql = "INSERT INTO cours (titre, description, affectation_id) VALUES (?, ?, ?);";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$titre, $description, $affectationId]);

            $id = (int) $this->pdo->lastInsertId();

            $sql = "SELECT * FROM cours WHERE id = ?;";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$id]);
            $donnees = $stmt->fetch(PDO::FETCH_ASSOC);

            $cours = $this->hydrater($donnees);

            $this->pdo->commit();
            return $cours;
        } catch (Throwable $th) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $th;
        }
    }
    public function trouverParId(int $id): ?Cours {
        $sql = "SELECT * FROM cours WHERE id = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $donnees = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$donnees) {
            return null;
        }
        return $this->hydrater($donnees);
    }
    public function listerTous(): array {
        $sql = "SELECT * FROM cours;";
        $stmt = $this->pdo->query($sql);
        $donnees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(
            fn(array $ligne): Cours => $this->hydrater($ligne),
            $donnees
        );
    }
    public function listerParAffectation(int $affectationId): array {
        $sql = "SELECT * FROM cours WHERE affectation_id = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$affectationId]);
        $donnees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(
            fn(array $ligne): Cours => $this->hydrater($ligne),
            $donnees
        );
    }

    public function modifier(Cours $cours): bool {
        $sql = "UPDATE cours SET titre = ?, description = ? WHERE id = ?;";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $cours->getTitre(),
            $cours->getDescription(),
            $cours->getId()
        ]);
    }
    public function supprimer(int $id): bool {
        if (!$this->trouverParId($id)) {
            return false;
        }

        $sql = "DELETE FROM cours WHERE id = ?;";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([$id]);
    }
}
