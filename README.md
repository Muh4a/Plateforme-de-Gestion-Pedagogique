# Plateforme de gestion pédagogique

Application web en PHP avec trois espaces : **administrateur**, **professeur** et **étudiant**.
Projet réalisé dans le cadre du BTS Développeur Web et Mobile (INSFP).

## Fonctionnalités

| Espace | Fonctionnalités |
|---|---|
| Administrateur | Gestion des utilisateurs (ajout, liste, statut), des sections, des groupes, des modules et des affectations |
| Professeur | Ajout et consultation des cours, supports pédagogiques |
| Étudiant | Consultation des cours, téléchargement des supports |

## Technologies

- PHP 8.1 ou plus (enums)
- MySQL / MariaDB
- HTML, CSS
- Serveur Apache (XAMPP, WAMP ou Laragon)

## Installation

1. Cloner le dépôt dans le dossier web (`htdocs` ou `www`) :
   ```bash
   git clone https://github.com/Muh4a/Plateforme-de-Gestion-Pedagogique.git
   ```
2. Créer une base de données, puis importer `config/gestion_pedagogique.sql`.
3. Copier `config/dbh.inc.example.php` vers `config/dbh.inc.php`, puis renseigner les identifiants MySQL.
4. Vérifier que PHP peut écrire dans `storage/supports/`.
5. Ouvrir `http://localhost/Plateforme-de-Gestion-Pedagogique/`.

## Structure

```
admin/        Pages de l'espace administrateur
professeur/   Pages de l'espace professeur
etudiant/     Pages de l'espace étudiant
models/       Classes métier
dao/          Accès à la base de données
services/     Logique applicative (authentification, identifiants)
enums/        Rôles et statuts
includes/     Éléments partagés (authentification, en-têtes, upload)
config/       Connexion et script SQL
storage/      Fichiers déposés (accès direct bloqué par .htaccess)
assets/       CSS et images
```

## Évolutions prévues

- API REST en PHP
- Application mobile Android (Kotlin)
- Gestion des spécialités