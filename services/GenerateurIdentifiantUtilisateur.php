<?php
require_once __DIR__ . "/../enums/Role.php";
class GenerateurIdentifiantUtilisateur {
    private PDO $pdo;
    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }
    public function generer(Role $role): string {

        if (!$this->pdo->inTransaction()) {
            throw new LogicException(
                "La génération d'un identifiant nécessite une transaction."
            );
        }

        $prefixe = match ($role) {
            Role::ADMINISTRATEUR => "ADM",
            Role::PROFESSEUR => "PRF",
            Role::ETUDIANT => "ETU"
        };

        $sql = "SELECT dernier_numero FROM compteurs_identifiants WHERE role = ? FOR UPDATE;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$role->name]);
        $dernierNumero = $stmt->fetchColumn();

        if ($dernierNumero === false) {
            throw new RuntimeException("Compteur introuvable pour ce rôle.");
        }

        $nouveauNumero = (int) $dernierNumero + 1;

        if($nouveauNumero > 9999999) {
            throw new OverflowException("Nombre maximal atteint");
        }

        $sql = "UPDATE compteurs_identifiants SET dernier_numero = ? WHERE role = ?;";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$nouveauNumero, $role->name]);

        $numeroFormate = str_pad((string) $nouveauNumero, 4, "0", STR_PAD_LEFT);

        return $prefixe . $numeroFormate;
    }
}