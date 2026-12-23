<?php

require_once __DIR__ . "/../models/SupportPedagogique.php";

class SupportPedagogiqueDAO {
    private PDO $pdo;
    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }
    public function creer(string $nomFichier, string $cheminFichier, string $typeFichier, float $tailleFichier, int $coursId) : SupportPedagogique {
        try {
            $this->pdo->beginTransaction();

            $sql = "INSERT INTO supports_pedagogiques (nom_fichier, chemin_fichier, type_fichier, taille_fichier, cours_id) VALUES (?, ?, ?, ?, ?);";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$nomFichier, $cheminFichier, $typeFichier, $tailleFichier, $coursId]);
            $id = (int) $this->pdo->lastInsertId();

            $sql = "SELECT * FROM supports_pedagogiques WHERE id = ?;";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$id]);
            $donnees = $stmt->fetch(PDO::FETCH_ASSOC);
            $support = $this->hydrater($donnees);

            $this->pdo->commit();
            return $support;
        } catch (Throwable $th) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $th;
        }
    }
    private function hydrater(array $donnees): SupportPedagogique {
        return new SupportPedagogique(
            (int) $donnees['id'],
            $donnees['nom_fichier'],
            $donnees['chemin_fichier'],
            $donnees['type_fichier'],
            (float) $donnees['taille_fichier'],
            new DateTime($donnees['date_ajout']),
            (int) $donnees['cours_id']
        );
    }

    public function trouverParId(int $id): ?SupportPedagogique {
        $sql = "SELECT * FROM supports_pedagogiques WHERE id = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $donnees = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$donnees) {
            return null;
        }
        return $this->hydrater($donnees);
    }
    public function listerTous(): array {
        $sql = "SELECT * FROM supports_pedagogiques;";
        $stmt = $this->pdo->query($sql);
        $donnees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(
            fn(array $ligne): SupportPedagogique => $this->hydrater($ligne),
            $donnees
        );
    }

    public function listerParCours(int $coursId): array {
        $sql = "SELECT * FROM supports_pedagogiques WHERE cours_id = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$coursId]);
        $donnees = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(
            fn(array $ligne): SupportPedagogique => $this->hydrater($ligne),
            $donnees
        );
    }

    public function modifier(SupportPedagogique $support): bool {
        $sql = "UPDATE supports_pedagogiques SET nom_fichier = ?, chemin_fichier = ?, type_fichier = ?, taille_fichier = ? WHERE id = ?;";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $support->getNomFichier(),
            $support->getCheminFichier(),
            $support->getTypeFichier(),
            $support->getTailleFichier(),
            $support->getId()
        ]);
    }
    public function supprimer(int $id): bool {
        if (!$this->trouverParId($id)) {
            return false;
        }
        $sql = "DELETE FROM supports_pedagogiques WHERE id = ?;";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$id]);
    }
}
