<?php

require_once __DIR__ . "/../models/Module.php";

class ModuleDAO {
    private PDO $pdo;
    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function creer(string $nom) : Module {
        try {
            $this->pdo->beginTransaction();

            $sql = "INSERT INTO modules (nom) VALUES (?);";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$nom]);

            $id = (int) $this->pdo->lastInsertId();
            $module = new Module($id, $nom);
            $this->pdo->commit();
            return $module;
        } catch (Throwable $th) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $th;
        }
    }
    private function hydrater(array $donnees): Module {
        return new Module(
            (int) $donnees['id'],
            $donnees['nom']
        );
    }
    public function trouverParId(int $id): ?Module {
        $sql = "SELECT * FROM modules WHERE id = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $donnees = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$donnees) {
            return null;
        }
        return $this->hydrater($donnees);
    }
    public function trouverParNom(string $nom): ?Module {
        $sql = "SELECT * FROM modules WHERE nom = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$nom]);
        $donnees = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$donnees) {
            return null;
        }
        return $this->hydrater($donnees);
    }
    public function listerTous() : array {
        $sql = "SELECT * FROM modules;";
        $stmt = $this->pdo->query($sql);
        $donnees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(
            fn(array $ligne): Module => $this->hydrater($ligne),
            $donnees
        );
    }
    public function modifier(Module $module): bool {
        $sql = "UPDATE modules SET nom = ? WHERE id = ?;";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $module->getNom(),
            $module->getId()
        ]);
    }
    public function supprimer(int $id): bool {
        if (!$this->trouverParId($id)) {
            return false;
        }
        $sql = "DELETE FROM modules WHERE id = ?;";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$id]);
    }
}