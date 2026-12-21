<?php
class Cours {
    private ?int $id;
    private string $titre;
    private ?string $description;
    private DateTime $datePublication;
    private int $affectationId;
    public function __construct(?int $id, string $titre, ?string $description, DateTime $datePublication, int $affectationId) {
        $this->id = $id;
        $this->setTitre($titre);
        $this->setDescription($description);
        $this->datePublication = $datePublication;
        $this->setAffectationId($affectationId);
    }
    public function getId() : ?int {
        return $this->id;
    }
    public function getTitre() : string {
        return $this->titre;
    }
    public function setTitre(string $titre) : void {
        $titre = trim($titre);
        if ($titre === "" || mb_strlen($titre) > 200) {
            throw new InvalidArgumentException("Titre de cours invalide !");
        }
        $this->titre = $titre;
    }
    public function getDescription() : ?string {
        return $this->description;
    }
    public function setDescription(?string $description) : void {
        if ($description !== null) {
            $description = trim($description);
            if ($description === "") {
                $description = null;
            }
        }
        $this->description = $description;
    }
    public function getDatePublication() : DateTime {
        return $this->datePublication;
    }
    public function getAffectationId() : int {
        return $this->affectationId;
    }
    public function setAffectationId(int $affectationId) : void {
        if ($affectationId <= 0) {
            throw new InvalidArgumentException("Identifiant affectation invalide !");
        }
        $this->affectationId = $affectationId;
    }
    public function modifierContenu(string $titre, ?string $description) : void {
        $this->setTitre($titre);
        $this->setDescription($description);
    }
}