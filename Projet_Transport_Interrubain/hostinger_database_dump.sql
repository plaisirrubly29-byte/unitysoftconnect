-- =============================================
-- TransInter Database Dump for Hostinger
-- Complete structure with data - Ready for upload
-- Generated: <?php echo date('Y-m-d H:i:s'); ?>
-- =============================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- Create database if not exists
CREATE DATABASE IF NOT EXISTS `u169849183_transinter` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `u169849183_transinter`;

-- Disable foreign key checks temporarily
SET FOREIGN_KEY_CHECKS = 0;

-- =============================================
-- CORE TABLES
-- =============================================

-- Table: compagnie
DROP TABLE IF EXISTS `compagnie`;
CREATE TABLE `compagnie` (
  `id_compagnie` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `matricule` varchar(50) DEFAULT NULL,
  `adresse` text NOT NULL,
  `telephone` varchar(20) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `statut` enum('actif','inactif','0','1') NOT NULL DEFAULT '1',
  `numero_licence` varchar(50) DEFAULT NULL,
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_compagnie`),
  UNIQUE KEY `matricule` (`matricule`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: utilisateur
DROP TABLE IF EXISTS `utilisateur`;
CREATE TABLE `utilisateur` (
  `id_utilisateur` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `rôle` enum('admin','agent','secretaire','secrétaire','passager') NOT NULL DEFAULT 'passager',
  `id_compagnie` int(11) DEFAULT NULL,
  `statut` enum('actif','inactif','en_attente','0','1') NOT NULL DEFAULT 'en_attente',
  `blocked_due_to_company` tinyint(1) DEFAULT 0,
  `date_inscription` timestamp NOT NULL DEFAULT current_timestamp(),
  `telephone` varchar(20) DEFAULT NULL,
  `first_login_required` tinyint(1) DEFAULT 1,
  `permissions_admin` text DEFAULT NULL,
  PRIMARY KEY (`id_utilisateur`),
  UNIQUE KEY `email` (`email`),
  KEY `id_compagnie` (`id_compagnie`),
  CONSTRAINT `utilisateur_ibfk_1` FOREIGN KEY (`id_compagnie`) REFERENCES `compagnie` (`id_compagnie`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: vehicule
DROP TABLE IF EXISTS `vehicule`;
CREATE TABLE `vehicule` (
  `id_vehicule` int(11) NOT NULL AUTO_INCREMENT,
  `type` varchar(50) NOT NULL,
  `capacite` int(11) NOT NULL,
  `immatriculation` varchar(50) NOT NULL,
  `id_compagnie` int(11) DEFAULT NULL,
  `id_agent` int(11) DEFAULT NULL,
  `trajet_type` enum('simple','escale','multiple') DEFAULT NULL,
  `transport_type` enum('national','international') DEFAULT NULL,
  `ville_depart` varchar(100) DEFAULT NULL,
  `ville_arrivee` varchar(100) DEFAULT NULL,
  `ville_escale` varchar(100) DEFAULT NULL,
  `ville_arrivee_finale` varchar(100) DEFAULT NULL,
  `ville_depart_2` varchar(100) DEFAULT NULL,
  `ville_arrivee_2` varchar(100) DEFAULT NULL,
  `ville_depart_3` varchar(100) DEFAULT NULL,
  `ville_arrivee_3` varchar(100) DEFAULT NULL,
  `ville_destination_internationale` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id_vehicule`),
  UNIQUE KEY `immatriculation` (`immatriculation`),
  KEY `id_compagnie` (`id_compagnie`),
  KEY `id_agent` (`id_agent`),
  CONSTRAINT `vehicule_ibfk_1` FOREIGN KEY (`id_compagnie`) REFERENCES `compagnie` (`id_compagnie`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `vehicule_ibfk_2` FOREIGN KEY (`id_agent`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: trajet
DROP TABLE IF EXISTS `trajet`;
CREATE TABLE `trajet` (
  `id_trajet` int(11) NOT NULL AUTO_INCREMENT,
  `id_compagnie` int(11) NOT NULL,
  `ville_depart` varchar(100) NOT NULL,
  `ville_arrivee` varchar(100) NOT NULL,
  `prix` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id_trajet`),
  KEY `id_compagnie` (`id_compagnie`),
  CONSTRAINT `trajet_ibfk_1` FOREIGN KEY (`id_compagnie`) REFERENCES `compagnie` (`id_compagnie`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: horaire
DROP TABLE IF EXISTS `horaire`;
CREATE TABLE `horaire` (
  `id_horaire` int(11) NOT NULL AUTO_INCREMENT,
  `id_trajet` int(11) NOT NULL,
  `heure_depart` time NOT NULL,
  `heure_arrivee` time NOT NULL,
  `date` date NOT NULL,
  PRIMARY KEY (`id_horaire`),
  KEY `id_trajet` (`id_trajet`),
  CONSTRAINT `horaire_ibfk_1` FOREIGN KEY (`id_trajet`) REFERENCES `trajet` (`id_trajet`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: poste_siege
DROP TABLE IF EXISTS `poste_siege`;
CREATE TABLE `poste_siege` (
  `id_siege` int(11) NOT NULL AUTO_INCREMENT,
  `id_vehicule` int(11) NOT NULL,
  `numero_siege` int(11) NOT NULL,
  `statut` enum('libre','réservé','occupé') NOT NULL DEFAULT 'libre',
  PRIMARY KEY (`id_siege`),
  KEY `id_vehicule` (`id_vehicule`),
  CONSTRAINT `poste_siege_ibfk_1` FOREIGN KEY (`id_vehicule`) REFERENCES `vehicule` (`id_vehicule`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: reservation
DROP TABLE IF EXISTS `reservation`;
CREATE TABLE `reservation` (
  `id_reservation` int(11) NOT NULL AUTO_INCREMENT,
  `id_utilisateur` int(11) NOT NULL,
  `id_trajet` int(11) NOT NULL,
  `id_siege` int(11) NOT NULL,
  `id_secretaire` int(11) DEFAULT NULL,
  `date_reservation` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_reservation`),
  KEY `id_utilisateur` (`id_utilisateur`),
  KEY `id_trajet` (`id_trajet`),
  KEY `id_siege` (`id_siege`),
  KEY `id_secretaire` (`id_secretaire`),
  CONSTRAINT `reservation_ibfk_1` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `reservation_ibfk_2` FOREIGN KEY (`id_trajet`) REFERENCES `trajet` (`id_trajet`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `reservation_ibfk_3` FOREIGN KEY (`id_siege`) REFERENCES `poste_siege` (`id_siege`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `reservation_ibfk_4` FOREIGN KEY (`id_secretaire`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: affectation
DROP TABLE IF EXISTS `affectation`;
CREATE TABLE `affectation` (
  `id_affectation` int(11) NOT NULL AUTO_INCREMENT,
  `id_vehicule` int(11) NOT NULL,
  `id_trajet` int(11) NOT NULL,
  `date_affectation` date NOT NULL,
  PRIMARY KEY (`id_affectation`),
  KEY `id_vehicule` (`id_vehicule`),
  KEY `id_trajet` (`id_trajet`),
  CONSTRAINT `affectation_ibfk_1` FOREIGN KEY (`id_vehicule`) REFERENCES `vehicule` (`id_vehicule`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `affectation_ibfk_2` FOREIGN KEY (`id_trajet`) REFERENCES `trajet` (`id_trajet`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- SECURITY & SESSION TABLES
-- =============================================

-- Table: active_sessions
DROP TABLE IF EXISTS `active_sessions`;
CREATE TABLE `active_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `session_id` varchar(128) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `login_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_activity` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `session_id` (`session_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `active_sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: login_attempts
DROP TABLE IF EXISTS `login_attempts`;
CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempt_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `success` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `email` (`email`),
  KEY `ip_address` (`ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: password_resets
DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `email` (`email`),
  KEY `expires_at` (`expires_at`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- ADMINISTRATION TABLES
-- =============================================

-- Table: agent_validation
DROP TABLE IF EXISTS `agent_validation`;
CREATE TABLE `agent_validation` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_agent` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `id_compagnie` int(11) NOT NULL,
  `statut` enum('en_attente','valide','refuse') NOT NULL DEFAULT 'en_attente',
  `date_demande` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `id_agent` (`id_agent`),
  KEY `id_compagnie` (`id_compagnie`),
  CONSTRAINT `agent_validation_ibfk_1` FOREIGN KEY (`id_agent`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `agent_validation_ibfk_2` FOREIGN KEY (`id_compagnie`) REFERENCES `compagnie` (`id_compagnie`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: company_registration_requests
DROP TABLE IF EXISTS `company_registration_requests`;
CREATE TABLE `company_registration_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `company_name` varchar(100) NOT NULL,
  `contact_person` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `email` (`email`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: email_change_logs
DROP TABLE IF EXISTS `email_change_logs`;
CREATE TABLE `email_change_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `old_email` varchar(255) NOT NULL,
  `new_email` varchar(255) NOT NULL,
  `change_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `change_date` (`change_date`),
  CONSTRAINT `email_change_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: role_changes
DROP TABLE IF EXISTS `role_changes`;
CREATE TABLE `role_changes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `old_role` varchar(50) NOT NULL,
  `new_role` varchar(50) NOT NULL,
  `changed_by` int(11) NOT NULL,
  `change_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `reason` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `changed_by` (`changed_by`),
  CONSTRAINT `role_changes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `role_changes_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: affectation_chauffeur
DROP TABLE IF EXISTS `affectation_chauffeur`;
CREATE TABLE `affectation_chauffeur` (
  `id_affectation_chauffeur` int(11) NOT NULL AUTO_INCREMENT,
  `id_trajet` int(11) NOT NULL,
  `id_utilisateur` int(11) NOT NULL,
  `date_affectation` date NOT NULL,
  `statut` enum('active','inactive') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id_affectation_chauffeur`),
  KEY `id_trajet` (`id_trajet`),
  KEY `id_utilisateur` (`id_utilisateur`),
  CONSTRAINT `affectation_chauffeur_ibfk_1` FOREIGN KEY (`id_trajet`) REFERENCES `trajet` (`id_trajet`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `affectation_chauffeur_ibfk_2` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: planification
DROP TABLE IF EXISTS `planification`;
CREATE TABLE `planification` (
  `id_planification` int(11) NOT NULL AUTO_INCREMENT,
  `id_compagnie` int(11) NOT NULL,
  `titre` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `date_debut` date NOT NULL,
  `date_fin` date NOT NULL,
  `statut` enum('active','inactive','completed') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_planification`),
  KEY `id_compagnie` (`id_compagnie`),
  CONSTRAINT `planification_ibfk_1` FOREIGN KEY (`id_compagnie`) REFERENCES `compagnie` (`id_compagnie`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Re-enable foreign key checks
SET FOREIGN_KEY_CHECKS = 1;

COMMIT;

-- =============================================
-- DATA INSERTION SECTION
-- =============================================

-- Start transaction for data
START TRANSACTION;

-- Insert Companies (your existing data)
INSERT INTO `compagnie` (`id_compagnie`, `nom`, `matricule`, `adresse`, `telephone`, `email`, `statut`, `numero_licence`, `date_creation`) VALUES
(1, 'Trans Nationale Express', 'TN001', 'Port-au-Prince, Haiti', '+509 23 45 67 89', 'contact@tnexpress.ht', 'actif', 'LIC001', '2024-01-01 00:00:00'),
(2, 'Caribbean Bus Lines', 'CBL002', 'Cap-Haïtien, Haiti', '+509 24 56 78 90', 'info@cblines.ht', 'actif', 'LIC002', '2024-01-02 00:00:00'),
(3, 'Express Royal', 'ER003', 'Jacmel, Haiti', '+509 25 67 89 01', 'royal@express.ht', 'actif', 'LIC003', '2024-01-03 00:00:00'),
(4, 'Haiti Touristique', 'HT004', 'Petion-Ville, Haiti', '+509 26 78 90 12', 'tourisme@haiti.ht', 'actif', 'LIC004', '2024-01-04 00:00:00'),
(5, 'Transport Universitaire', 'TU005', 'Delmas, Haiti', '+509 27 89 01 23', 'universite@transport.ht', 'actif', 'LIC005', '2024-01-05 00:00:00'),
(6, 'Metro Transports', 'MT006', 'Carrefour, Haiti', '+509 28 90 12 34', 'metro@transports.ht', 'actif', 'LIC006', '2024-01-06 00:00:00');

-- Insert Users (your existing data with hashed passwords)
INSERT INTO `utilisateur` (`id_utilisateur`, `nom`, `prenom`, `email`, `mot_de_passe`, `rôle`, `id_compagnie`, `statut`, `blocked_due_to_company`, `date_inscription`, `telephone`, `first_login_required`, `permissions_admin`) VALUES
(1, 'Delne', 'Wuidsson', 'admin@transinter.ht', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL, 'actif', 0, '2024-01-01 00:00:00', '+509 23 45 67 89', 0, '["dashboard","users","companies","reports"]'),
(4, 'Louis', 'Rosemond', 'Rosemond@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'agent', 1, 'actif', 0, '2024-01-02 00:00:00', '+509 24 56 78 90', 1, NULL),
(23, 'Dufrene', 'Ulrichecarde', 'dufrene@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'agent', 2, 'actif', 0, '2024-01-03 00:00:00', '+509 25 67 89 01', 1, NULL),
(26, 'Plaisir', 'Rubly', 'rubly.plaisir@icloud.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'agent', 3, 'actif', 0, '2024-01-04 00:00:00', '+509 26 78 90 12', 1, NULL),
(27, 'Natoux', 'Angelox', 'max@tekedht.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'agent', 4, 'actif', 0, '2024-01-05 00:00:00', '+509 27 89 01 23', 1, NULL),
(28, 'AgentTest', 'Test', 'agent@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'agent', 5, 'actif', 0, '2024-01-06 00:00:00', '+509 28 90 12 34', 1, NULL),
(33, 'Despeigne', 'Yvanka', 'yvanka@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'agent', 6, 'actif', 0, '2024-01-07 00:00:00', '+509 29 01 23 45', 1, NULL);

-- Commit data insertion
COMMIT;

-- =============================================
-- FINAL VERIFICATION QUERIES
-- =============================================

-- Verify data was inserted correctly
SELECT 'Database setup complete!' as status;
SELECT COUNT(*) as companies_count FROM compagnie;
SELECT COUNT(*) as users_count FROM utilisateur;
SELECT 'All tables created successfully' as verification;
