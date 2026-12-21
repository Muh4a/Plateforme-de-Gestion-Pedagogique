<?php
class SupportPedagogique {
    private ?int $id;
    private string $nomFichier;
    private string $cheminFichier;
    private string $typeFichier;
    private float $tailleFichier;
    private DateTime $dateAjout;
    private int $coursId;
    public function __construct(?int $id, string $nomFichier, string $cheminFichier, string $typeFichier, float $tailleFichier, DateTime $dateAjout, int $coursId) {
        $this->id = $id;
        $this->setNomFichier($nomFichier);
        $this->setCheminFichier($cheminFichier);
        $this->setTypeFichier($typeFichier);
        $this->setTailleFichier($tailleFichier);
        $this->dateAjout = $dateAjout;
        $this->setCoursId($coursId);
    }
    public function getId() : ?int {
        return $this->id;
    }
    public function getNomFichier() : string {
        return $this->nomFichier;
    }
    public function setNomFichier(string $nomFichier) : void {
        $nomFichier = trim($nomFichier);
        if ($nomFichier === "" || mb_strlen($nomFichier) > 255) {
            throw new InvalidArgumentException("Nom invalide !");
        }
        $this->nomFichier = $nomFichier;
    }
    public function getCheminFichier() : string {
        return $this->cheminFichier;
    }
    public function setCheminFichier(string $cheminFichier) : void {
        $cheminFichier = trim($cheminFichier);
        if ($cheminFichier === "" || mb_strlen($cheminFichier) > 500) {
            throw new InvalidArgumentException("Chemin invalide !");
        }
        $this->cheminFichier = $cheminFichier;
    }
    public function getTypeFichier() : string {
        return $this->typeFichier;
    }
    public function setTypeFichier(string $typeFichier) : void {
        $typeFichier = trim($typeFichier);
        if ($typeFichier === "" || mb_strlen($typeFichier) > 50) {
            throw new InvalidArgumentException("Type de fichier invalide !");
        }
        $this->typeFichier = $typeFichier;
    }
    public function getTailleFichier() : float {
        return $this->tailleFichier;
    }
    public function setTailleFichier(float $tailleFichier) : void {
        if($tailleFichier <= 0) {
            throw new InvalidArgumentException("Taille de fichier invalide !");
        }
        $this->tailleFichier = $tailleFichier;
    }
    public function getDateAjout() : DateTime {
        return $this->dateAjout;
    }
    public function getCoursId() : int {
        return $this->coursId;
    }
    public function setCoursId(int $coursId) : void {
        if ($coursId <= 0) {
            throw new InvalidArgumentException("Identifiant cours invalide !");
        }
        $this->coursId = $coursId;
    }
    public function changerFichier(string $nomFichier, string $cheminFichier, string $typeFichier, float $tailleFichier) : void {
    $nomFichier = trim($nomFichier);
    $cheminFichier = trim($cheminFichier);
    $typeFichier = trim($typeFichier);
    if ($nomFichier === "" || mb_strlen($nomFichier) > 255) {
        throw new InvalidArgumentException("Nom invalide !");
    }
    if ($cheminFichier === "" || mb_strlen($cheminFichier) > 500) {
        throw new InvalidArgumentException("Chemin invalide !");
    }
    if ($typeFichier === "" || mb_strlen($typeFichier) > 50) {
        throw new InvalidArgumentException("Type de fichier invalide !");
    }
    if ($tailleFichier <= 0) {
        throw new InvalidArgumentException("Taille de fichier invalide !");
    }
    $this->nomFichier = $nomFichier;
    $this->cheminFichier = $cheminFichier;
    $this->typeFichier = $typeFichier;
    $this->tailleFichier = $tailleFichier;
    }
}