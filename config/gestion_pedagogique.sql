-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : jeu. 24 déc. 2026 à 13:50
-- Version du serveur : 10.11.19-MariaDB
-- Version de PHP : 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `gestion_pedagogique`
--

-- --------------------------------------------------------

--
-- Structure de la table `affectations`
--

CREATE TABLE `affectations` (
  `id` int(11) NOT NULL,
  `professeur_id` varchar(10) NOT NULL,
  `groupe_id` int(11) NOT NULL,
  `module_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `affectations`
--

INSERT INTO `affectations` (`id`, `professeur_id`, `groupe_id`, `module_id`) VALUES
(1, 'PRF0001', 3, 1);

-- --------------------------------------------------------

--
-- Structure de la table `compteurs_identifiants`
--

CREATE TABLE `compteurs_identifiants` (
  `role` enum('ADMINISTRATEUR','PROFESSEUR','ETUDIANT') NOT NULL,
  `dernier_numero` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `compteurs_identifiants`
--

INSERT INTO `compteurs_identifiants` (`role`, `dernier_numero`) VALUES
('ADMINISTRATEUR', 1),
('PROFESSEUR', 1),
('ETUDIANT', 0);

-- --------------------------------------------------------

--
-- Structure de la table `cours`
--

CREATE TABLE `cours` (
  `id` int(11) NOT NULL,
  `titre` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `date_publication` datetime NOT NULL DEFAULT current_timestamp(),
  `affectation_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `cours`
--

INSERT INTO `cours` (`id`, `titre`, `description`, `date_publication`, `affectation_id`) VALUES
(1, 'Introduction a PHP', NULL, '2026-12-24 00:28:17', 1);

-- --------------------------------------------------------

--
-- Structure de la table `groupes`
--

CREATE TABLE `groupes` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `section_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `groupes`
--

INSERT INTO `groupes` (`id`, `nom`, `section_id`) VALUES
(3, 'A', 1);

-- --------------------------------------------------------

--
-- Structure de la table `modules`
--

CREATE TABLE `modules` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `modules`
--

INSERT INTO `modules` (`id`, `nom`) VALUES
(1, 'PHP');

-- --------------------------------------------------------

--
-- Structure de la table `sections`
--

CREATE TABLE `sections` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `sections`
--

INSERT INTO `sections` (`id`, `nom`) VALUES
(1, 'A'),
(2, 'B');

-- --------------------------------------------------------

--
-- Structure de la table `supports_pedagogiques`
--

CREATE TABLE `supports_pedagogiques` (
  `id` int(11) NOT NULL,
  `nom_fichier` varchar(255) NOT NULL,
  `chemin_fichier` varchar(500) NOT NULL,
  `type_fichier` varchar(50) NOT NULL,
  `taille_fichier` float UNSIGNED NOT NULL,
  `date_ajout` datetime NOT NULL DEFAULT current_timestamp(),
  `cours_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `utilisateurs`
--

CREATE TABLE `utilisateurs` (
  `id` varchar(10) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `identifiant_connexion` varchar(20) NOT NULL,
  `mot_de_passe_hash` varchar(255) NOT NULL,
  `role` enum('ADMINISTRATEUR','PROFESSEUR','ETUDIANT') NOT NULL,
  `groupe_id` int(11) DEFAULT NULL,
  `statut` enum('ACTIF','INACTIF') NOT NULL DEFAULT 'ACTIF'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `utilisateurs`
--

INSERT INTO `utilisateurs` (`id`, `nom`, `prenom`, `identifiant_connexion`, `mot_de_passe_hash`, `role`, `groupe_id`, `statut`) VALUES
('ADM0001', 'Directeur', 'INSFP', 'admin', '$2y$12$KQMcRhdZt3W1zDEawWZff.1PlNuMMW50cZmehGxwn2NhkR6MSl6OK', 'ADMINISTRATEUR', NULL, 'ACTIF'),
('PRF0001', 'Professeur', 'TEST', 'prof_test', '$2y$12$irsUJgdJOOSz8WviR/yPc.YXBNsZtYi2NkY96izhhALiooDcl/oZC', 'PROFESSEUR', NULL, 'ACTIF');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `affectations`
--
ALTER TABLE `affectations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_groupe_module` (`groupe_id`,`module_id`),
  ADD KEY `idx_affectation_professeur` (`professeur_id`),
  ADD KEY `idx_affectation_module` (`module_id`);

--
-- Index pour la table `compteurs_identifiants`
--
ALTER TABLE `compteurs_identifiants`
  ADD PRIMARY KEY (`role`);

--
-- Index pour la table `cours`
--
ALTER TABLE `cours`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_cours_affectation` (`affectation_id`);

--
-- Index pour la table `groupes`
--
ALTER TABLE `groupes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_section_groupe` (`section_id`,`nom`);

--
-- Index pour la table `modules`
--
ALTER TABLE `modules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_module_nom` (`nom`);

--
-- Index pour la table `sections`
--
ALTER TABLE `sections`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_section_nom` (`nom`);

--
-- Index pour la table `supports_pedagogiques`
--
ALTER TABLE `supports_pedagogiques`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_support_cours` (`cours_id`);

--
-- Index pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_identifiant` (`identifiant_connexion`),
  ADD KEY `idx_utilisateur_groupe` (`groupe_id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `affectations`
--
ALTER TABLE `affectations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `cours`
--
ALTER TABLE `cours`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `groupes`
--
ALTER TABLE `groupes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `modules`
--
ALTER TABLE `modules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `sections`
--
ALTER TABLE `sections`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `supports_pedagogiques`
--
ALTER TABLE `supports_pedagogiques`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `affectations`
--
ALTER TABLE `affectations`
  ADD CONSTRAINT `fk_affectation_groupe` FOREIGN KEY (`groupe_id`) REFERENCES `groupes` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_affectation_module` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_affectation_professeur` FOREIGN KEY (`professeur_id`) REFERENCES `utilisateurs` (`id`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `cours`
--
ALTER TABLE `cours`
  ADD CONSTRAINT `fk_cours_affectation` FOREIGN KEY (`affectation_id`) REFERENCES `affectations` (`id`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `groupes`
--
ALTER TABLE `groupes`
  ADD CONSTRAINT `fk_groupe_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `supports_pedagogiques`
--
ALTER TABLE `supports_pedagogiques`
  ADD CONSTRAINT `fk_support_cours` FOREIGN KEY (`cours_id`) REFERENCES `cours` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  ADD CONSTRAINT `fk_utilisateur_groupe` FOREIGN KEY (`groupe_id`) REFERENCES `groupes` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
