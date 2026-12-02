-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3306
-- Généré le : mer. 07 oct. 2026 à 07:50
-- Version du serveur : 8.4.7
-- Version de PHP : 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `supercar`
--

-- --------------------------------------------------------

--
-- Structure de la table `accueil_brands`
--

DROP TABLE IF EXISTS `accueil_brands`;
CREATE TABLE IF NOT EXISTS `accueil_brands` (
  `id_brand` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  PRIMARY KEY (`id_brand`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `accueil_brands`
--

INSERT INTO `accueil_brands` (`id_brand`, `nom`) VALUES
(4, 'Mercedes'),
(5, 'BWM'),
(6, 'Audi');

--
-- Déclencheurs `accueil_brands`
--
DROP TRIGGER IF EXISTS `audit_accueil_brands_del`;
DELIMITER $$
CREATE TRIGGER `audit_accueil_brands_del` AFTER DELETE ON `accueil_brands` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('suppression','accueil_brands', OLD.`id_brand`,
          CONCAT('Marque : ',OLD.`nom`,' (id #',OLD.`id_brand`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_accueil_brands_ins`;
DELIMITER $$
CREATE TRIGGER `audit_accueil_brands_ins` AFTER INSERT ON `accueil_brands` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('ajout','accueil_brands', NEW.`id_brand`,
          CONCAT('Marque : ',NEW.`nom`,' (id #',NEW.`id_brand`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_accueil_brands_upd`;
DELIMITER $$
CREATE TRIGGER `audit_accueil_brands_upd` AFTER UPDATE ON `accueil_brands` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('modification','accueil_brands', NEW.`id_brand`,
          CONCAT('Marque : ',NEW.`nom`,' (id #',NEW.`id_brand`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `accueil_features`
--

DROP TABLE IF EXISTS `accueil_features`;
CREATE TABLE IF NOT EXISTS `accueil_features` (
  `id_feature` int NOT NULL AUTO_INCREMENT,
  `icon` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `titre` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `description` text COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`id_feature`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `accueil_features`
--

INSERT INTO `accueil_features` (`id_feature`, `icon`, `titre`, `description`) VALUES
(1, 'verified', 'Inspection Complète', 'Tous nos véhicules passent par une inspection rigoureuse de 150 points'),
(2, 'security', 'Garantie Étendue', 'Jusqu\'à 2 ans de garantie sur toutes nos voitures d\'occasion'),
(3, 'credit_card', 'Paiement', 'Paiement sécurisé et flexible');

--
-- Déclencheurs `accueil_features`
--
DROP TRIGGER IF EXISTS `audit_accueil_features_del`;
DELIMITER $$
CREATE TRIGGER `audit_accueil_features_del` AFTER DELETE ON `accueil_features` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('suppression','accueil_features', OLD.`id_feature`,
          CONCAT('Fonction : ',OLD.`titre`,' (id #',OLD.`id_feature`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_accueil_features_ins`;
DELIMITER $$
CREATE TRIGGER `audit_accueil_features_ins` AFTER INSERT ON `accueil_features` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('ajout','accueil_features', NEW.`id_feature`,
          CONCAT('Fonction : ',NEW.`titre`,' (id #',NEW.`id_feature`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_accueil_features_upd`;
DELIMITER $$
CREATE TRIGGER `audit_accueil_features_upd` AFTER UPDATE ON `accueil_features` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('modification','accueil_features', NEW.`id_feature`,
          CONCAT('Fonction : ',NEW.`titre`,' (id #',NEW.`id_feature`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `accueil_slides`
--

DROP TABLE IF EXISTS `accueil_slides`;
CREATE TABLE IF NOT EXISTS `accueil_slides` (
  `id_slide` int NOT NULL AUTO_INCREMENT,
  `image` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `titre` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `sous_titre` text COLLATE utf8mb4_general_ci NOT NULL,
  `btn_text` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `btn_link` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`id_slide`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `accueil_slides`
--

INSERT INTO `accueil_slides` (`id_slide`, `image`, `titre`, `sous_titre`, `btn_text`, `btn_link`) VALUES
(1, 'Mercedes-Benz-S-Class.jpg', 'MERCEDES D\'OCCASION', 'Découvrez notre sélection exclusive de Mercedes d\'occasion inspectées et garanties', 'Voir la collection', 'Voitures.php?marque=MERCEDES-BENZ'),
(2, 'bmw carrousel.jpg', 'BMW D\'OCCASION', 'Performance et élégance réunies dans nos modèles BMW d\'occasion', 'Voir la collection', 'Voitures.php?marque=BMW'),
(3, 'audi_carrousel.jpeg', 'AUDI D\'OCCASION', 'Innovation et technologie au meilleur prix avec nos Audi d\'occasion', 'Voir la collection', 'Voitures.php?marque=AUDI');

--
-- Déclencheurs `accueil_slides`
--
DROP TRIGGER IF EXISTS `audit_accueil_slides_del`;
DELIMITER $$
CREATE TRIGGER `audit_accueil_slides_del` AFTER DELETE ON `accueil_slides` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('suppression','accueil_slides', OLD.`id_slide`,
          CONCAT('Slide : ',OLD.`titre`,' (id #',OLD.`id_slide`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_accueil_slides_ins`;
DELIMITER $$
CREATE TRIGGER `audit_accueil_slides_ins` AFTER INSERT ON `accueil_slides` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('ajout','accueil_slides', NEW.`id_slide`,
          CONCAT('Slide : ',NEW.`titre`,' (id #',NEW.`id_slide`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_accueil_slides_upd`;
DELIMITER $$
CREATE TRIGGER `audit_accueil_slides_upd` AFTER UPDATE ON `accueil_slides` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('modification','accueil_slides', NEW.`id_slide`,
          CONCAT('Slide : ',NEW.`titre`,' (id #',NEW.`id_slide`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `contact`
--

DROP TABLE IF EXISTS `contact`;
CREATE TABLE IF NOT EXISTS `contact` (
  `id_contact` int NOT NULL AUTO_INCREMENT,
  `message` varchar(2000) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `sujet` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `demande_info` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `id_user` int NOT NULL,
  `date_envoi` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `lu` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_contact`),
  KEY `id_user` (`id_user`),
  KEY `idx_contact_lu` (`lu`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `contact`
--

INSERT INTO `contact` (`id_contact`, `message`, `sujet`, `demande_info`, `id_user`, `date_envoi`, `lu`) VALUES
(2, 'Bjr je veux des infos ', 'Demande de devis', 'Tribeca Mall', 4, '2026-09-24 09:14:20', 1),
(3, 'Bjr je veux des infos ', 'Demande de devis', 'Tribeca Mall', 4, '2026-09-24 09:14:20', 1),
(4, 'Hello !', 'Demande d infos', 'Tribeca Mall', 5, '2026-09-24 09:14:20', 1),
(5, 'Hello !', 'Demande d infos', 'Tribeca Mall', 5, '2026-09-24 09:14:20', 1),
(6, 'Hi', 'Demande d infos aussi', 'Tribeca Mall', 6, '2026-09-24 09:14:20', 1),
(7, 'coucou toi je suis mandresy', 'disponibilité', 'Tribeca Mall', 13, '2026-09-24 09:14:20', 1),
(8, 'Je voudrais essayer une voiture chez c est a combien svp', 'Devis', 'Tribeca Mall', 15, '2026-09-24 09:14:20', 1),
(9, 'Hello je voudrais savoir si les mercedes sont dispo la semaine pro\r\n', 'Demande de dispo', 'Tribeca Mall', 17, '2026-09-24 09:14:20', 1),
(10, 'Hello', 'Demande de dispo', 'Tribeca Mall', 11, '2026-09-24 09:14:20', 1),
(11, 'Bonjour', 'Demande de dispo', 'Tribeca Mall', 11, '2026-09-24 12:22:22', 1);

--
-- Déclencheurs `contact`
--
DROP TRIGGER IF EXISTS `audit_contact_del`;
DELIMITER $$
CREATE TRIGGER `audit_contact_del` AFTER DELETE ON `contact` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('suppression','contact', OLD.`id_contact`,
          CONCAT('Message : ',COALESCE(NULLIF(OLD.`sujet`,''),'(sans sujet)'),' (id #',OLD.`id_contact`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_contact_ins`;
DELIMITER $$
CREATE TRIGGER `audit_contact_ins` AFTER INSERT ON `contact` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('ajout','contact', NEW.`id_contact`,
          CONCAT('Message : ',COALESCE(NULLIF(NEW.`sujet`,''),'(sans sujet)'),' (id #',NEW.`id_contact`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_contact_upd`;
DELIMITER $$
CREATE TRIGGER `audit_contact_upd` AFTER UPDATE ON `contact` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('modification','contact', NEW.`id_contact`,
          CONCAT('Message : ',COALESCE(NULLIF(NEW.`sujet`,''),'(sans sujet)'),' (id #',NEW.`id_contact`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `contact_avantages`
--

DROP TABLE IF EXISTS `contact_avantages`;
CREATE TABLE IF NOT EXISTS `contact_avantages` (
  `id_avantage` int NOT NULL AUTO_INCREMENT,
  `icone` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'check_circle',
  `texte` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `ordre` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_avantage`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `contact_avantages`
--

INSERT INTO `contact_avantages` (`id_avantage`, `icone`, `texte`, `ordre`) VALUES
(1, 'check_circle', 'Expertise voitures d\'occasion', 1),
(2, 'check_circle', 'Garantie 2 ans', 2),
(3, 'check_circle', 'Inspection garantie', 3),
(4, 'check_circle', 'Financement sur mesure', 4);

--
-- Déclencheurs `contact_avantages`
--
DROP TRIGGER IF EXISTS `audit_contact_avantages_del`;
DELIMITER $$
CREATE TRIGGER `audit_contact_avantages_del` AFTER DELETE ON `contact_avantages` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('suppression','contact_avantages', OLD.`id_avantage`,
          CONCAT('Avantage : ',OLD.`texte`,' (id #',OLD.`id_avantage`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_contact_avantages_ins`;
DELIMITER $$
CREATE TRIGGER `audit_contact_avantages_ins` AFTER INSERT ON `contact_avantages` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('ajout','contact_avantages', NEW.`id_avantage`,
          CONCAT('Avantage : ',NEW.`texte`,' (id #',NEW.`id_avantage`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_contact_avantages_upd`;
DELIMITER $$
CREATE TRIGGER `audit_contact_avantages_upd` AFTER UPDATE ON `contact_avantages` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('modification','contact_avantages', NEW.`id_avantage`,
          CONCAT('Avantage : ',NEW.`texte`,' (id #',NEW.`id_avantage`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `contact_page_contenu`
--

DROP TABLE IF EXISTS `contact_page_contenu`;
CREATE TABLE IF NOT EXISTS `contact_page_contenu` (
  `id` int NOT NULL AUTO_INCREMENT,
  `page_titre` varchar(255) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'CONTACTEZ-NOUS',
  `form_titre` varchar(255) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'NOUS CONTACTER',
  `showroom_image` varchar(255) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'https://sfile.chatglm.cn/images-ppt/d0b0737833b9.jpg',
  `showroom_titre` varchar(255) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'NOTRE SHOWROOM',
  `showroom_texte` varchar(500) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Notre emplacement est stratégique pour vous servir',
  `alert_icone` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'info',
  `alert_label` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Information:',
  `alert_texte` varchar(500) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Nos horaires d''été prolongés jusqu''à 18h du lundi au vendredi!',
  `telephone_icone` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'phone',
  `label_telephone` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Téléphone',
  `telephone_texte` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '+230 207 1234',
  `email_icone` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'email',
  `label_email` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Email',
  `email_texte` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'contact@supercar.mu',
  `horaires_icone` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'schedule',
  `label_horaires` varchar(100) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Horaires',
  `horaires_texte` varchar(255) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Lun-Ven: 8h30-18h | Sam: 9h-17h',
  `benefits_icone` varchar(50) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'stars',
  `benefits_titre` varchar(255) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'POURQUOI NOUS CONTACTER?',
  `footer_adresse` varchar(255) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Adresse: Trianon, Mauritius, 72261',
  `map_emplacement` varchar(255) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Ebene Mauritius Tribeca Mall',
  `footer_copyright` varchar(255) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '© 2027 SuperCAR - Projet Educatif - Tous droits réservés.',
  `date_modification` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `contact_page_contenu`
--

INSERT INTO `contact_page_contenu` (`id`, `page_titre`, `form_titre`, `showroom_image`, `showroom_titre`, `showroom_texte`, `alert_icone`, `alert_label`, `alert_texte`, `telephone_icone`, `label_telephone`, `telephone_texte`, `email_icone`, `label_email`, `email_texte`, `horaires_icone`, `label_horaires`, `horaires_texte`, `benefits_icone`, `benefits_titre`, `footer_adresse`, `footer_copyright`, `date_modification`) VALUES
(1, 'CONTACTEZ', 'NOUS CONTACTER', '../images/showroom_1790235842.jpg', 'NOTRE SHOWROOM', 'Notre emplacement est stratégique pour vous servir', 'info', 'Information:', 'Nos horaires d\'été prolongés jusqu\'à 18h du lundi au vendredi!', 'phone', 'Téléphone', '+230 207 1234', 'email', 'Email', 'contact@supercar.mu', 'schedule', 'Horaires', 'Lun-Ven: 8h30-18h | Sam: 9h-17h', 'stars', 'POURQUOI NOUS CONTACTER?', 'Adresse: Trianon, Mauritius, 72261', '© 2027 SuperCAR - Projet Educatif - Tous droits réservés.', '2026-09-24 08:13:50');

--
-- Déclencheurs `contact_page_contenu`
--
DROP TRIGGER IF EXISTS `audit_contact_page_contenu_del`;
DELIMITER $$
CREATE TRIGGER `audit_contact_page_contenu_del` AFTER DELETE ON `contact_page_contenu` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('suppression','contact_page_contenu', OLD.`id`,
          'Contenu de la page Contact',
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_contact_page_contenu_ins`;
DELIMITER $$
CREATE TRIGGER `audit_contact_page_contenu_ins` AFTER INSERT ON `contact_page_contenu` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('ajout','contact_page_contenu', NEW.`id`,
          'Contenu de la page Contact',
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_contact_page_contenu_upd`;
DELIMITER $$
CREATE TRIGGER `audit_contact_page_contenu_upd` AFTER UPDATE ON `contact_page_contenu` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('modification','contact_page_contenu', NEW.`id`,
          'Contenu de la page Contact',
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `demande_d_essai`
--

DROP TABLE IF EXISTS `demande_d_essai`;
CREATE TABLE IF NOT EXISTS `demande_d_essai` (
  `ref_demande` int NOT NULL AUTO_INCREMENT,
  `date_souhaite` date DEFAULT NULL,
  `modele_souhaite` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `heure` time DEFAULT NULL,
  `date_demande` date DEFAULT NULL,
  `id_user` int NOT NULL,
  `id_voiture` int NOT NULL,
  `statut` varchar(20) COLLATE utf8mb4_general_ci DEFAULT 'En cours',
  PRIMARY KEY (`ref_demande`),
  KEY `id_user` (`id_user`),
  KEY `id_voiture` (`id_voiture`),
  KEY `idx_essai_statut_date` (`statut`,`date_souhaite`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `demande_d_essai`
--

INSERT INTO `demande_d_essai` (`ref_demande`, `date_souhaite`, `modele_souhaite`, `heure`, `date_demande`, `id_user`, `id_voiture`, `statut`) VALUES
(3, '2026-04-23', 'Range Rover Evoque', '09:00:00', '2026-04-16', 11, 7, 'Terminé'),
(4, '2026-04-30', 'A6 2020', '17:00:00', '2026-04-23', 11, 3, 'Terminé'),
(6, '2026-05-05', 'A6 2020', '16:00:00', '2026-04-28', 11, 3, 'Refusé'),
(7, '2026-05-08', 'A6 2020', '16:00:00', '2026-05-01', 11, 3, 'Terminé'),
(8, '2026-04-24', 'Range Rover Evoque', '09:00:00', '2026-04-17', 11, 7, 'Refusé'),
(11, '2026-09-24', 'GLC-SUV', '15:00:00', '2026-09-17', 11, 1, 'Refusé'),
(13, '2026-09-26', 'Série 3 2021', '09:00:00', '2026-09-25', 11, 2, 'Terminé'),
(14, '2026-09-26', 'Série 3 2021', '09:00:00', '2026-09-25', 11, 2, 'Refusé'),
(15, '2026-09-26', 'Série 3 2021', '09:00:00', '2026-09-25', 11, 2, 'Refusé'),
(16, '2026-10-02', 'Q7 2020', '09:00:00', '2026-10-01', 11, 6, 'Refusé');

--
-- Déclencheurs `demande_d_essai`
--
-- Le trigger apres_demande_essai a été supprimé afin de ne pas bloquer les voitures en indisponible
-- lors d'une simple demande d'essai (la disponibilité étant gérée par créneau ou manuellement).
DROP TRIGGER IF EXISTS `apres_demande_essai`;
DROP TRIGGER IF EXISTS `audit_demande_d_essai_del`;
DELIMITER $$
CREATE TRIGGER `audit_demande_d_essai_del` AFTER DELETE ON `demande_d_essai` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('suppression','demande_d_essai', OLD.`ref_demande`,
          CONCAT(OLD.`modele_souhaite`,' - essai n°',OLD.`ref_demande`),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_demande_d_essai_ins`;
DELIMITER $$
CREATE TRIGGER `audit_demande_d_essai_ins` AFTER INSERT ON `demande_d_essai` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('ajout','demande_d_essai', NEW.`ref_demande`,
          CONCAT(NEW.`modele_souhaite`,' - essai n°',NEW.`ref_demande`),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_demande_d_essai_upd`;
DELIMITER $$
CREATE TRIGGER `audit_demande_d_essai_upd` AFTER UPDATE ON `demande_d_essai` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('modification','demande_d_essai', NEW.`ref_demande`,
          CONCAT(NEW.`modele_souhaite`,' - essai n°',NEW.`ref_demande`),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `historique_maintenance`
--

DROP TABLE IF EXISTS `historique_maintenance`;
CREATE TABLE IF NOT EXISTS `historique_maintenance` (
  `id_historique` int NOT NULL AUTO_INCREMENT,
  `id_voiture` int NOT NULL,
  `date_service` date NOT NULL,
  `titre` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `details` text COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`id_historique`),
  KEY `fk_maintenance_voiture` (`id_voiture`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `historique_maintenance`
--

INSERT INTO `historique_maintenance` (`id_historique`, `id_voiture`, `date_service`, `titre`, `details`) VALUES
(3, 12, '2026-09-10', 'Vidange ', 'huile 5w-50');

--
-- Déclencheurs `historique_maintenance`
--
DROP TRIGGER IF EXISTS `audit_historique_maintenance_del`;
DELIMITER $$
CREATE TRIGGER `audit_historique_maintenance_del` AFTER DELETE ON `historique_maintenance` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('suppression','historique_maintenance', OLD.`id_historique`,
          CONCAT(OLD.`titre`,' (id #',OLD.`id_historique`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_historique_maintenance_ins`;
DELIMITER $$
CREATE TRIGGER `audit_historique_maintenance_ins` AFTER INSERT ON `historique_maintenance` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('ajout','historique_maintenance', NEW.`id_historique`,
          CONCAT(NEW.`titre`,' (id #',NEW.`id_historique`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_historique_maintenance_upd`;
DELIMITER $$
CREATE TRIGGER `audit_historique_maintenance_upd` AFTER UPDATE ON `historique_maintenance` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('modification','historique_maintenance', NEW.`id_historique`,
          CONCAT(NEW.`titre`,' (id #',NEW.`id_historique`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `login`
--

DROP TABLE IF EXISTS `login`;
CREATE TABLE IF NOT EXISTS `login` (
  `id_login` int NOT NULL AUTO_INCREMENT,
  `email` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `role` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `mdp` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `id_user` int NOT NULL,
  PRIMARY KEY (`id_login`),
  UNIQUE KEY `id_user` (`id_user`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `login`
--

INSERT INTO `login` (`id_login`, `email`, `role`, `mdp`, `id_user`) VALUES
(4, 'crow@gmail.com', 'client', '$2y$10$YQuS1q8bkaLjD2AtQ4AK3uOrnHA9QAWyNoSOacqH1jQ/a5TEdsBn.', 9),
(6, 'annah@gmail.com', 'client', '$2y$10$yP7Ihhp1efCdOEQ8j6B7je28cw2mORmqU.04QX3j3KbMQg4BCcev.', 11),
(7, 'toavina@gmail.com', 'client', '$2y$10$Foi03Q5j/7kMh4AGUZZKcetqkxwn/.O1MSIG8IIAVYlr7v9sbGAhq', 12),
(8, 'Admin@supercar.mu', 'client', '$2y$10$iILtuv/05DSMsMiqJr3i6.nEXSsLmmJQHJc1kHlV.nB2XjMnjTCuO', 14),
(9, 'admin2@supercar.mu', 'admin', '$2y$10$4E/chL38DML5yEYlqhD3Au2hMNc47BWgOZfCcE47dnsHnuDntYZxG', 15),
(11, 'hakidje@gmail.com', 'client', '$2y$10$R.VoUm/bf2Le58QzVmodDutiSAbCrS/n9fcdbsO0Pa4AMDGoCjYKK', 17);

--
-- Déclencheurs `login`
--
DROP TRIGGER IF EXISTS `audit_login_del`;
DELIMITER $$
CREATE TRIGGER `audit_login_del` AFTER DELETE ON `login` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('suppression','login', OLD.`id_login`,
          CONCAT(OLD.`email`,' (id #',OLD.`id_login`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_login_ins`;
DELIMITER $$
CREATE TRIGGER `audit_login_ins` AFTER INSERT ON `login` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('ajout','login', NEW.`id_login`,
          CONCAT(NEW.`email`,' (id #',NEW.`id_login`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_login_upd`;
DELIMITER $$
CREATE TRIGGER `audit_login_upd` AFTER UPDATE ON `login` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('modification','login', NEW.`id_login`,
          CONCAT(NEW.`email`,' (id #',NEW.`id_login`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `logs_audit`
--

DROP TABLE IF EXISTS `logs_audit`;
CREATE TABLE IF NOT EXISTS `logs_audit` (
  `id_log` int NOT NULL AUTO_INCREMENT,
  `action` enum('ajout','modification','suppression') COLLATE utf8mb4_general_ci NOT NULL,
  `table_cible` varchar(64) COLLATE utf8mb4_general_ci NOT NULL,
  `id_enregistrement` varchar(32) COLLATE utf8mb4_general_ci NOT NULL,
  `libelle` varchar(255) COLLATE utf8mb4_general_ci NOT NULL DEFAULT '',
  `acteur` varchar(150) COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Système',
  `id_acteur` int DEFAULT NULL,
  `donnees_avant` json DEFAULT NULL,
  `donnees_apres` json DEFAULT NULL,
  `date_action` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_log`),
  KEY `idx_audit_date` (`date_action`),
  KEY `idx_audit_table` (`table_cible`),
  KEY `idx_audit_action` (`action`),
  KEY `idx_audit_acteur` (`acteur`)
) ENGINE=InnoDB AUTO_INCREMENT=100 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `logs_audit`
--

INSERT INTO `logs_audit` (`id_log`, `action`, `table_cible`, `id_enregistrement`, `libelle`, `acteur`, `id_acteur`, `donnees_avant`, `donnees_apres`, `date_action`) VALUES
(93, 'modification', 'demande_d_essai', '16', 'Q7 2020 - essai n°16', 'Admin2 Super', NULL, NULL, NULL, '2026-10-01 17:12:28'),
(94, 'modification', 'voitures', '1', 'MERCEDES-BENZ GLC-SUV (id #1)', 'Admin2 Super', NULL, NULL, NULL, '2026-10-01 17:35:04'),
(95, 'modification', 'voitures', '1', 'MERCEDES-BENZ GLC-SUV (id #1)', 'Système', NULL, NULL, NULL, '2026-10-01 17:36:26'),
(96, 'modification', 'accueil_slides', '1', 'Slide : MERCEDES D\'OCCASION (id #1)', 'Admin2 Super', NULL, NULL, NULL, '2026-10-01 17:41:00'),
(97, 'modification', 'accueil_slides', '1', 'Slide : MERCEDES D\'OCCASION (id #1)', 'Admin2 Super', NULL, NULL, NULL, '2026-10-01 17:41:26'),
(98, 'modification', 'voitures', '6', 'AUDI Q7 2020 (id #6)', 'Admin2 Super', NULL, NULL, NULL, '2026-10-01 17:44:05'),
(99, 'modification', 'accueil_slides', '1', 'Slide : MERCEDES D\'OCCASION (id #1)', 'Système', NULL, NULL, NULL, '2026-10-07 11:24:02');

-- --------------------------------------------------------

--
-- Structure de la table `service`
--

DROP TABLE IF EXISTS `service`;
CREATE TABLE IF NOT EXISTS `service` (
  `ref_service` int NOT NULL AUTO_INCREMENT,
  `type` varchar(255) NOT NULL,
  `image_service` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `points_cles` text NOT NULL,
  PRIMARY KEY (`ref_service`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb3;

--
-- Déchargement des données de la table `service`
--

INSERT INTO `service` (`ref_service`, `type`, `image_service`, `description`, `points_cles`) VALUES
(1, 'Inspection Complète', 'service-inspection.jpg', 'Chaque véhicule passe par une inspection rigoureuse', 'Moteur et transmission,Système de freinage,Électronique embarquée'),
(2, 'Maintenance & Reconditionnement', 'Maintenance.png', 'Maintenance de chaque véhicule avant la demande d\'essai', 'Check-up \"Zéro Défaut\",Remise à neuf mécanique,Préparation Esthétique'),
(3, 'Garantie Étendue', 'service-garantie.jpg', 'Jusqu\'à 2 ans de garantie sur toutes nos voitures d\'occasion', 'Couverture moteur,Assistance 24/7,Véhicule de remplacement'),
(4, 'Service de reprise', 'service-reprise.jpg', 'Reprise de votre véhicule actuel contre une offre avantageuse', 'Estimation gratuite,Processus simplifié,Paiement immédiat');

--
-- Déclencheurs `service`
--
DROP TRIGGER IF EXISTS `audit_service_del`;
DELIMITER $$
CREATE TRIGGER `audit_service_del` AFTER DELETE ON `service` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('suppression','service', OLD.`ref_service`,
          CONCAT(OLD.`type`,' (ref #',OLD.`ref_service`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_service_ins`;
DELIMITER $$
CREATE TRIGGER `audit_service_ins` AFTER INSERT ON `service` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('ajout','service', NEW.`ref_service`,
          CONCAT(NEW.`type`,' (ref #',NEW.`ref_service`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_service_upd`;
DELIMITER $$
CREATE TRIGGER `audit_service_upd` AFTER UPDATE ON `service` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('modification','service', NEW.`ref_service`,
          CONCAT(NEW.`type`,' (ref #',NEW.`ref_service`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `utilisateurs`
--

DROP TABLE IF EXISTS `utilisateurs`;
CREATE TABLE IF NOT EXISTS `utilisateurs` (
  `id_user` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `prenom` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `email` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `date_inscription` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `utilisateurs`
--

INSERT INTO `utilisateurs` (`id_user`, `nom`, `prenom`, `email`, `date_inscription`) VALUES
(4, 'Louis Marc', 'Invité', 'marclove@gmail.com', '2026-09-17 05:00:24'),
(5, 'Kalina ', 'Lynn', 'Lylona@gmail.com', '2026-09-17 05:00:24'),
(6, 'Leo', 'Paul', 'leopp@gmail.com', '2026-09-17 05:00:24'),
(9, 'Lola', 'Crow', 'crow@gmail.com', '2026-09-17 05:00:24'),
(11, 'RAZAFINDRAMIANDRA', 'Annah', 'annah@gmail.com', '2026-09-17 05:00:24'),
(12, 'VATOSOA', 'Toavina', 'toavina@gmail.com', '2026-09-17 05:00:24'),
(13, 'Mael', 'Mandresy', 'mandresy@gmail.com', '2026-09-17 05:00:24'),
(14, 'SUPERCAR', 'ADMIN', 'Admin@supercar.mu', '2026-09-17 05:00:24'),
(15, 'Super', 'Admin2', 'admin2@supercar.mu', '2026-09-17 05:00:24'),
(16, 'Jean', 'Saint', 'jeanbezyme@gmail.com', '2026-09-17 05:00:24'),
(17, 'Dje', 'Haki', 'hakidje@gmail.com', '2026-09-17 05:00:24');

--
-- Déclencheurs `utilisateurs`
--
DROP TRIGGER IF EXISTS `audit_utilisateurs_del`;
DELIMITER $$
CREATE TRIGGER `audit_utilisateurs_del` AFTER DELETE ON `utilisateurs` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('suppression','utilisateurs', OLD.`id_user`,
          CONCAT(OLD.`prenom`,' ',OLD.`nom`,' (id #',OLD.`id_user`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_utilisateurs_ins`;
DELIMITER $$
CREATE TRIGGER `audit_utilisateurs_ins` AFTER INSERT ON `utilisateurs` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('ajout','utilisateurs', NEW.`id_user`,
          CONCAT(NEW.`prenom`,' ',NEW.`nom`,' (id #',NEW.`id_user`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_utilisateurs_upd`;
DELIMITER $$
CREATE TRIGGER `audit_utilisateurs_upd` AFTER UPDATE ON `utilisateurs` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('modification','utilisateurs', NEW.`id_user`,
          CONCAT(NEW.`prenom`,' ',NEW.`nom`,' (id #',NEW.`id_user`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `voitures`
--

DROP TABLE IF EXISTS `voitures`;
CREATE TABLE IF NOT EXISTS `voitures` (
  `id_voiture` int NOT NULL AUTO_INCREMENT,
  `nb_place` int DEFAULT NULL,
  `modele` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `annee` int DEFAULT NULL,
  `nbr_km` int DEFAULT NULL,
  `prix` decimal(10,2) DEFAULT NULL,
  `marque` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `image` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `transmission` varchar(50) COLLATE utf8mb4_general_ci DEFAULT 'Automatique',
  `motorisation` varchar(100) COLLATE utf8mb4_general_ci DEFAULT '2.0L Turbo',
  `climatisation` varchar(50) COLLATE utf8mb4_general_ci DEFAULT 'Automatique',
  `securite` varchar(255) COLLATE utf8mb4_general_ci DEFAULT 'ABS, ESP, Airbags',
  PRIMARY KEY (`id_voiture`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `voitures`
--

INSERT INTO `voitures` (`id_voiture`, `nb_place`, `modele`, `annee`, `nbr_km`, `prix`, `marque`, `status`, `image`, `transmission`, `motorisation`, `climatisation`, `securite`) VALUES
(1, 5, 'GLC-SUV', 2025, 2000, 6000000.00, 'MERCEDES-BENZ', 'disponible', 'mercedes_benz_glc_suv_profil.png', 'Automatique 9G-TRONIC', '2.0L Turbo Hybrid', 'Automatique Bi-zone', 'ABS, ESP, Airbags, Lane Assist, Blind Spot'),
(2, 5, 'Série 3 2021', 2021, 28000, 2200000.00, 'BMW', 'disponible', '1789021423_bmw_serie_3_profil.jpeg', 'Automatique Steptronic', '2.0L Turbo Diesel', 'Automatique', 'ABS, ESP, Airbags, Contrôle de traction'),
(3, 5, 'A6 2020', 2020, 35000, 1950000.00, 'AUDI', 'disponible', 'audi_a6.jpg', 'Automatique S tronic', '2.0L TFSI Turbo', 'Automatique Bi-zone', 'ABS, ESP, Airbags, Quattro AWD'),
(4, 5, 'Classe C Coupé', 2022, 12000, 1900000.00, 'MERCEDES-BENZ', 'disponible', 'mercedes_classC.jpg', 'Automatique 9G-TRONIC', '1.5L Turbo Hybrid', 'Automatique', 'ABS, ESP, Airbags, Attention Assist'),
(6, 5, 'Q7 2020', 2020, 40000, 2800000.00, 'AUDI', 'disponible', 'audi_q7.jpg', 'Automatique Tiptronic 8 vitesses', '3.0L TDI V6', 'Automatique Tri-zone', 'ABS, ESP, Airbags, Quattro AWD, Park Assist'),
(7, 5, 'Range Rover Evoque', 2022, 30000, 4200000.00, 'LAND ROVER', 'disponible', 'range_rover.jpg', 'Automatique 9 vitesses', '2.0L Ingenium Turbo', 'Automatique Bi-zone', 'ABS, ESP, Airbags, Terrain Response, Camera arrière'),
(12, 2, 'Type 65', 2017, 2500, 7000000.00, 'DAYTONA', 'disponible', '1789016828_daytonna_65_profil.jpg', ' boîtes manuelles 5 vitesses', '5.0L Coyote', 'Non disponible', 'Harnais 5 points Simpson, Châssis tubulaire, Cage de sécurité'),
(13, 5, 'X5 ', 2021, 10000, 3900000.00, 'BMW', 'disponible', '1790235741_bmw_x5_profil.jpg', 'Automatique Steptronic 8 vitesses', '4.4 L', 'Automatique Tri-zone', 'ABS, ESP, Airbags, xDrive AWD, Camera 360°');

--
-- Déclencheurs `voitures`
--
DROP TRIGGER IF EXISTS `audit_voitures_del`;
DELIMITER $$
CREATE TRIGGER `audit_voitures_del` AFTER DELETE ON `voitures` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('suppression','voitures', OLD.`id_voiture`,
          CONCAT(OLD.`marque`,' ',OLD.`modele`,' (id #',OLD.`id_voiture`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_voitures_ins`;
DELIMITER $$
CREATE TRIGGER `audit_voitures_ins` AFTER INSERT ON `voitures` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('ajout','voitures', NEW.`id_voiture`,
          CONCAT(NEW.`marque`,' ',NEW.`modele`,' (id #',NEW.`id_voiture`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `audit_voitures_upd`;
DELIMITER $$
CREATE TRIGGER `audit_voitures_upd` AFTER UPDATE ON `voitures` FOR EACH ROW INSERT INTO `logs_audit` (`action`,`table_cible`,`id_enregistrement`,`libelle`,`acteur`)
  VALUES ('modification','voitures', NEW.`id_voiture`,
          CONCAT(NEW.`marque`,' ',NEW.`modele`,' (id #',NEW.`id_voiture`,')'),
          COALESCE(NULLIF(@audit_acteur,''),'Système'))
$$
DELIMITER ;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `contact`
--
ALTER TABLE `contact`
  ADD CONSTRAINT `contact_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `utilisateurs` (`id_user`);

--
-- Contraintes pour la table `demande_d_essai`
--
ALTER TABLE `demande_d_essai`
  ADD CONSTRAINT `demande_d_essai_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `utilisateurs` (`id_user`),
  ADD CONSTRAINT `demande_d_essai_ibfk_2` FOREIGN KEY (`id_voiture`) REFERENCES `voitures` (`id_voiture`);

--
-- Contraintes pour la table `historique_maintenance`
--
ALTER TABLE `historique_maintenance`
  ADD CONSTRAINT `fk_maintenance_voiture` FOREIGN KEY (`id_voiture`) REFERENCES `voitures` (`id_voiture`) ON DELETE CASCADE;

--
-- Contraintes pour la table `login`
--
ALTER TABLE `login`
  ADD CONSTRAINT `login_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `utilisateurs` (`id_user`);

--
-- Configuration du footer global des pages publiques
--
CREATE TABLE IF NOT EXISTS `footer_global` (
  `id` tinyint unsigned NOT NULL,
  `adresse` varchar(255) NOT NULL,
  `copyright` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `footer_global` (`id`, `adresse`, `copyright`) VALUES
(1, 'Adresse: Trianon, Mauritius, 72261', '© 2027 SuperCAR - Projet Educatif - Tous droits réservés.');

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
