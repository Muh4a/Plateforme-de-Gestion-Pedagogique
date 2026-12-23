<?php
class Module {
    private ?int $id;
    private string $nom;
    public function __construct(?int $id, string $nom) {
        $this->id = $id;
        $this->setNom($nom);
    }
    public function getId() : ?int {
        return $this->id;
    }
    public function getNom() : string {
        return $this->nom;
    }
    public function setNom(string $nom) : void {
        $nom = trim($nom);
        if ($nom === "" || mb_strlen($nom) > 100) {
            throw new InvalidArgumentException("Nom module invalide !");
        }
        $this->nom = $nom;
    }
}