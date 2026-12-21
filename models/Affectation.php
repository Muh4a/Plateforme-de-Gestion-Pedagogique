<?php
class Affectation {
    private ?int $id;
    private string $professeurId;
    private int $groupeId;
    private int $moduleId;
    public function __construct(?int $id, string $professeurId, int $groupeId, int $moduleId) {
        $this->id = $id;
        $this->setProfesseurId($professeurId);
        $this->setGroupeId($groupeId);
        $this->setModuleId($moduleId);
    }
    public function getId() : ?int {
        return $this->id;
    }
    public function getProfesseurId() : string {
        return $this->professeurId;
    }
    public function setProfesseurId(string $professeurId) : void {
        $professeurId = trim($professeurId);
        if ($professeurId === "" || mb_strlen($professeurId) > 10) {
            throw new InvalidArgumentException("Identifiant professeur invalide !");
        }
        $this->professeurId = $professeurId;
    }
    public function getGroupeId() : int {
        return $this->groupeId;
    }
    public function setGroupeId(int $groupeId) : void {
        if ($groupeId <= 0) {
            throw new InvalidArgumentException("Identifiant groupe invalide !");
        }
        $this->groupeId = $groupeId;
    }
    public function getModuleId() : int {
        return $this->moduleId;
    }
    public function setModuleId(int $moduleId) : void {
        if($moduleId <= 0) {
            throw new InvalidArgumentException("Identifiant module invalide !");
        }
        $this->moduleId = $moduleId;
    }
}