<?php
class Groupe {
    private ?int $id;
    private string $nom;
    private int $sectionId;
    public function __construct(?int $id, string $nom, int $sectionId) {
        $this->id = $id;
        $this->setNom($nom);
        $this->setSectionId($sectionId);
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
            throw new InvalidArgumentException("Nom groupe invalide !");
        }
        $this->nom = $nom;
    }
    public function getSectionId() : int {
        return $this->sectionId;
    }
    public function setSectionId(int $sectionId) : void {
        if ($sectionId <= 0) {
            throw new InvalidArgumentException("Identifiant section invalide !");
        }
        $this->sectionId = $sectionId;
    }
}