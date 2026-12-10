create database hosto_bd;
use hosto_bd;
--

-- --------------------------------------------------------

--
-- Structure de la table `constantes_vitales`
--

DROP TABLE IF EXISTS `constantes_vitales`;
CREATE TABLE IF NOT EXISTS `constantes_vitales` (
  `id` int NOT NULL AUTO_INCREMENT,
  `consultation_id` int NOT NULL,
  `tension_arterielle` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pouls` int DEFAULT NULL,
  `frequence_cardiaque` int DEFAULT NULL,
  `temperature` decimal(4,1) DEFAULT NULL,
  `taille` int DEFAULT NULL,
  `poids` decimal(5,1) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `consultation_id` (`consultation_id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `constantes_vitales`
--

INSERT INTO `constantes_vitales` (`id`, `consultation_id`, `tension_arterielle`, `pouls`, `frequence_cardiaque`, `temperature`, `taille`, `poids`, `created_at`, `updated_at`) VALUES
(1, 1, '120/80', 72, 75, 37.0, 175, 70.0, '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(2, 2, '130/85', 80, 78, 37.2, 175, 71.0, '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(3, 4, '140/90', 85, 88, 36.8, 180, 85.0, '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(4, 6, '110/70', 70, 72, 36.5, 160, 55.0, '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(5, 8, '125/80', 78, 76, 37.1, 168, 68.0, '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(6, 9, '120/75', 75, 74, 37.3, 165, 60.0, '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(7, 11, '135/85', 82, 80, 37.0, 172, 75.0, '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(8, 12, '130/80', 76, 78, 36.9, 170, 72.0, '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(9, 13, '145/95', 90, 95, 37.4, 182, 90.0, '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(10, 15, '110/60', 65, 68, 36.7, 158, 50.0, '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(11, 16, '125/75', 74, 76, 37.1, 178, 80.0, '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(12, 17, '120/70', 72, 74, 37.0, 170, 75.0, '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(13, 10, '23', 5, 67, 1.0, 185, 180.0, '2026-08-06 08:10:54', '2026-08-06 08:10:54'),
(14, 18, '15', 121, 10, 36.0, 2, 52.0, '2026-08-06 09:20:27', '2026-08-06 09:20:27'),
(15, 19, '25', 15, 3, 36.0, 52, 12.0, '2026-08-06 09:30:35', '2026-08-06 14:26:00');

-- --------------------------------------------------------

--
-- Structure de la table `consultations`
--

DROP TABLE IF EXISTS `consultations`;
CREATE TABLE IF NOT EXISTS `consultations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `patient_id` int NOT NULL,
  `identifiant_consultation` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_infirmier_id` int NOT NULL,
  `user_medecin_id` int DEFAULT NULL,
  `motif` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_consultation` date NOT NULL,
  `heure_consultation` time DEFAULT NULL,
  `statut` enum('en_attente','en_cours','termine','annule') COLLATE utf8mb4_unicode_ci DEFAULT 'en_attente',
  `service` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `identifiant_consultation` (`identifiant_consultation`),
  KEY `user_infirmier_id` (`user_infirmier_id`),
  KEY `user_medecin_id` (`user_medecin_id`),
  KEY `idx_consultation_statut` (`statut`),
  KEY `idx_consultation_patient` (`patient_id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `consultations`
--

INSERT INTO `consultations` (`id`, `patient_id`, `identifiant_consultation`, `user_infirmier_id`, `user_medecin_id`, `motif`, `date_consultation`, `heure_consultation`, `statut`, `service`, `created_at`, `updated_at`) VALUES
(1, 1, 'C-2026-00001', 7, 2, 'Fièvre persistante', '2026-08-01', NULL, 'termine', 'Médecine générale', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(2, 1, 'C-2026-00002', 7, 2, 'Suivi post-traitement', '2026-08-05', NULL, 'en_cours', 'Médecine générale', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(3, 2, 'C-2026-00003', 8, 3, 'Toux et fièvre', '2026-08-02', NULL, 'en_attente', 'Pédiatrie', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(4, 3, 'C-2026-00004', 7, 4, 'Douleurs thoraciques', '2026-08-03', NULL, 'en_cours', 'Cardiologie', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(5, 3, 'C-2026-00005', 7, 4, 'Contrôle tension', '2026-08-06', NULL, 'annule', 'Cardiologie', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(6, 4, 'C-2026-00006', 8, 6, 'Consultation prénatale', '2026-08-04', NULL, 'termine', 'Gynécologie', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(7, 5, 'C-2026-00007', 7, 5, 'Blessure au genou', '2026-08-05', NULL, 'en_attente', 'Chirurgie', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(8, 6, 'C-2026-00008', 8, 2, 'Maux de tête', '2026-08-06', NULL, 'en_cours', 'Médecine générale', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(9, 7, 'C-2026-00009', 7, 3, 'Éruption cutanée', '2026-08-07', NULL, 'termine', 'Pédiatrie', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(10, 8, 'C-2026-00010', 8, 4, 'Palpitations', '2026-08-08', NULL, 'en_cours', 'Cardiologie', '2026-08-05 23:45:38', '2026-08-06 08:10:54'),
(11, 9, 'C-2026-00011', 7, 5, 'Lacération au bras', '2026-08-09', NULL, 'en_cours', 'Chirurgie', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(12, 10, 'C-2026-00012', 8, 2, 'Fatigue générale', '2026-08-10', NULL, 'termine', 'Médecine générale', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(13, 11, 'C-2026-00013', 7, 4, 'Douleur dans le dos', '2026-08-11', NULL, 'annule', 'Cardiologie', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(14, 12, 'C-2026-00014', 8, 6, 'Problèmes gynécologiques', '2026-08-12', NULL, 'en_attente', 'Gynécologie', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(15, 13, 'C-2026-00015', 7, 2, 'Contrôle général', '2026-08-13', NULL, 'termine', 'Médecine générale', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(16, 14, 'C-2026-00016', 8, 5, 'Accident de travail', '2026-08-14', NULL, 'en_cours', 'Chirurgie', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(17, 15, 'C-2026-00017', 7, 3, 'Fièvre et vomissements', '2026-08-15', NULL, 'en_attente', 'Pédiatrie', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(18, 16, 'C-2026-00018', 8, 4, 'maux de tete', '2026-08-06', NULL, 'en_cours', 'Cardiologie', '2026-08-06 08:59:08', '2026-08-06 09:23:26'),
(19, 17, 'C-2026-00019', 7, 6, 'avortement', '2026-08-06', NULL, 'en_cours', 'Gynécologie', '2026-08-06 09:27:35', '2026-08-06 14:26:00'),
(20, 18, 'C-2026-00020', 7, NULL, 'maux de ventre et la fievre', '2026-08-06', NULL, 'en_attente', 'Pédiatrie', '2026-08-06 10:52:31', '2026-08-06 10:52:31');

-- --------------------------------------------------------

--
-- Structure de la table `diagnostics`
--

DROP TABLE IF EXISTS `diagnostics`;
CREATE TABLE IF NOT EXISTS `diagnostics` (
  `id` int NOT NULL AUTO_INCREMENT,
  `consultation_id` int NOT NULL,
  `intitule` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contenu` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `consultation_id` (`consultation_id`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `diagnostics`
--

INSERT INTO `diagnostics` (`id`, `consultation_id`, `intitule`, `contenu`, `created_at`, `updated_at`) VALUES
(1, 1, 'Paludisme', 'Test de goutte épaisse positif. Traitement par antipaludéens prescrit.', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(2, 1, 'Anémie légère', 'Taux d\'hémoglobine à 11,5 g/dL. Supplémentation en fer recommandée.', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(3, 2, 'Suivi post-traitement', 'Patient guéri, pas de signes de récidive.', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(4, 4, 'Hypertension artérielle', 'Pression artérielle élevée (140/90). Mise sous bêtabloquants.', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(5, 6, 'Grossesse normale', 'Grossesse à 28 semaines, tout est normal.', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(6, 8, 'Céphalée tensionnelle', 'Stress et fatigue. Recommandation de repos.', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(7, 9, 'Urticaire', 'Éruption allergique probablement due à un aliment. Antihistaminiques.', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(8, 11, 'Lacération superficielle', 'Plaie nettoyée et suturée. Pas d\'infection.', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(9, 12, 'Asthénie', 'Fatigue chronique. Bilan sanguin normal.', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(10, 15, 'Contrôle annuel', 'Tous les examens sont normaux.', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(11, 16, 'Entorse du poignet', 'Radiographie normale. Repos et bandage.', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(12, 17, 'Gastroentérite', 'Vomissements et diarrhée. Réhydratation orale.', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(13, 17, 'Déshydratation modérée', 'Perte de liquide importante. Apport hydrique à augmenter.', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(14, 10, 'question1', 'Au terme de ce travail, nous pouvons dire avec une certaine satisfaction que l’objectif que nous nous étions fixé est atteint. Partis du constat d’une gestion manuelle des consultations à l’Hôpital Militaire de Kikwit – avec ses lenteurs, ses pertes de documents et son manque de confidentialité – nous avons conçu et réalisé une application web qui répond aux besoins exprimés par le personnel soignant. Notre solution repose sur une architecture intranet, utilisant PHP et MySQL, avec une interface ergonomique et un contrôle d’accès rigoureux basé sur les rôles.', '2026-08-06 08:10:54', '2026-08-06 08:10:54'),
(19, 18, 'malaria', 'ca fait deux jour que commencer a sentir les effet, vaumissement', '2026-08-06 09:23:26', '2026-08-06 09:23:26'),
(20, 18, 'grossessse', 'tsissusishus, ldhdun lxhj', '2026-08-06 09:23:26', '2026-08-06 09:23:26'),
(23, 19, 'symptome', 'goeheiklnb odhud lludid ', '2026-08-06 14:26:00', '2026-08-06 14:26:00'),
(24, 19, 'hsgssn', 'kdhdu', '2026-08-06 14:26:00', '2026-08-06 14:26:00'),
(25, 19, 'jioyeie', 'dioeie', '2026-08-06 14:26:00', '2026-08-06 14:26:00');

-- --------------------------------------------------------

--
-- Structure de la table `examens_prescrits`
--

DROP TABLE IF EXISTS `examens_prescrits`;
CREATE TABLE IF NOT EXISTS `examens_prescrits` (
  `id` int NOT NULL AUTO_INCREMENT,
  `consultation_id` int NOT NULL,
  `user_medecin_id` int NOT NULL,
  `libelle` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type_examen` enum('interne','externe') COLLATE utf8mb4_unicode_ci NOT NULL,
  `statut` enum('en_attente','en_cours','realise') COLLATE utf8mb4_unicode_ci DEFAULT 'en_attente',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `consultation_id` (`consultation_id`),
  KEY `user_medecin_id` (`user_medecin_id`),
  KEY `idx_examen_statut` (`statut`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `examens_prescrits`
--

INSERT INTO `examens_prescrits` (`id`, `consultation_id`, `user_medecin_id`, `libelle`, `type_examen`, `statut`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 'Goutte épaisse et Frottis sanguin (GEFS)', 'interne', 'realise', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(2, 1, 2, 'NFS', 'interne', 'realise', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(3, 2, 2, 'Glycémie à jeun', 'interne', 'en_attente', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(4, 2, 2, 'Créatininémie', 'interne', 'en_attente', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(5, 4, 4, 'ECBU avec Antibiogramme', 'interne', 'en_cours', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(6, 4, 4, 'Bandelette urinaire (BU)', 'interne', 'en_cours', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(7, 6, 6, 'NFS', 'interne', 'realise', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(8, 6, 6, 'VS', 'interne', 'realise', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(9, 7, 3, 'Radiographie du genou', 'externe', 'en_attente', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(10, 8, 2, 'CRP', 'interne', 'en_attente', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(11, 9, 3, 'ECBU', 'interne', 'realise', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(12, 10, 4, 'Échographie cardiaque', 'externe', 'en_attente', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(13, 11, 5, 'NFS', 'interne', 'en_cours', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(14, 12, 2, 'Glycémie à jeun', 'interne', 'realise', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(15, 13, 4, 'Hémoculture', 'interne', 'en_attente', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(16, 15, 2, 'NFS', 'interne', 'realise', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(17, 15, 2, 'Créatininémie', 'interne', 'realise', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(18, 16, 5, 'CRP', 'interne', 'en_cours', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(19, 17, 3, 'TDR Malaria', 'interne', 'en_attente', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(20, 18, 4, 'Goutte épaisse et Frottis sanguin (GEFS)', 'externe', 'en_attente', '2026-08-06 09:22:00', '2026-08-06 09:22:00'),
(21, 18, 4, 'Bandelette urinaire (BU)', 'externe', 'en_attente', '2026-08-06 09:22:00', '2026-08-06 09:22:00'),
(22, 18, 4, 'NFS (Numération Formule Sanguine)', 'externe', 'en_attente', '2026-08-06 09:22:00', '2026-08-06 09:22:00'),
(23, 19, 6, 'Goutte épaisse et Frottis sanguin (GEFS)', 'interne', 'en_attente', '2026-08-06 09:30:57', '2026-08-06 09:30:57'),
(24, 19, 6, 'Sérodiagnostic de Widal et Félix', 'interne', 'en_attente', '2026-08-06 09:30:57', '2026-08-06 09:30:57'),
(25, 19, 6, 'ECBU avec Antibiogramme', 'interne', 'en_attente', '2026-08-06 09:30:57', '2026-08-06 09:30:57'),
(26, 19, 6, 'Bandelette urinaire (BU)', 'interne', 'en_attente', '2026-08-06 09:30:57', '2026-08-06 09:30:57');

-- --------------------------------------------------------

--
-- Structure de la table `logs`
--

DROP TABLE IF EXISTS `logs`;
CREATE TABLE IF NOT EXISTS `logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `action` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `details` text COLLATE utf8mb4_unicode_ci,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_logs_user` (`user_id`),
  KEY `idx_logs_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=66 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `logs`
--

INSERT INTO `logs` (`id`, `user_id`, `action`, `details`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 1, 'Connexion réussie', 'Username: admin1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-05 21:10:54'),
(2, 1, 'Ajout utilisateur', 'ID: 2, Username: Dr-générale1, Rôle: medecin, Service: Médecine générale', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-05 21:12:59'),
(3, 1, 'Ajout utilisateur', 'ID: 3, Username: Dr-pediatre1, Rôle: medecin, Service: Pédiatrie', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-05 21:14:54'),
(4, 1, 'Ajout utilisateur', 'ID: 4, Username: Dr-cardio1, Rôle: medecin, Service: Cardiologie', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-05 21:17:19'),
(5, 1, 'Ajout utilisateur', 'ID: 5, Username: Dr-chir1, Rôle: medecin, Service: Chirurgie', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-05 21:19:09'),
(6, 1, 'Ajout utilisateur', 'ID: 6, Username: Dr-gyneco1, Rôle: medecin, Service: Gynécologie', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-05 21:20:49'),
(7, 1, 'Ajout utilisateur', 'ID: 7, Username: infirmiere1, Rôle: infirmier, Service: ', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-05 21:23:57'),
(8, 1, 'Ajout utilisateur', 'ID: 8, Username: infirmiere2, Rôle: infirmier, Service: ', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-05 21:25:15'),
(9, 1, 'Ajout utilisateur', 'ID: 9, Username: Laborantin1, Rôle: laborantin, Service: ', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-05 21:26:36'),
(10, 1, 'Ajout utilisateur', 'ID: 10, Username: Laborantin2, Rôle: laborantin, Service: ', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-05 21:28:27'),
(11, 1, 'Connexion réussie', 'Username: admin1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-05 23:46:08'),
(12, 4, 'Connexion réussie', 'Username: Dr-cardio1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-05 23:46:45'),
(13, 10, 'Connexion réussie', 'Username: Laborantin2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-05 23:57:42'),
(14, 1, 'Connexion réussie', 'Username: admin1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 08:06:32'),
(15, 4, 'Connexion réussie', 'Username: Dr-cardio1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 08:07:08'),
(16, 4, 'Changement de statut consultation', 'ID: 10, Ancien: en_attente, Nouveau: en_cours', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 08:10:54'),
(17, 2, 'Connexion réussie', 'Username: Dr-generale1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 08:11:18'),
(18, 3, 'Connexion réussie', 'Username: Dr-pediatre1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 08:13:12'),
(19, 8, 'Connexion réussie', 'Username: infirmiere2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 08:15:23'),
(20, 6, 'Connexion réussie', 'Username: Dr-gyneco1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 08:22:30'),
(21, 1, 'Connexion réussie', 'Username: admin1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 08:27:48'),
(22, 8, 'Connexion réussie', 'Username: infirmiere2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 08:28:12'),
(23, 6, 'Connexion réussie', 'Username: Dr-gyneco1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 08:29:05'),
(24, 1, 'Connexion réussie', 'Username: admin1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 08:51:38'),
(25, 1, 'Désactivation utilisateur', 'ID: 10', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 08:52:44'),
(26, 1, 'Activation utilisateur', 'ID: 10', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 08:52:50'),
(27, 1, 'Modification utilisateur', 'ID: 10, Username: Laborantin2, Rôle: laborantin, Service: ', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 08:53:11'),
(28, 8, 'Connexion réussie', 'Username: infirmiere2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 08:53:25'),
(29, 8, 'Création patient', 'ID: F-2026-00016, Nom: lombo chantal, Consultation: C-2026-00018, Service: Cardiologie', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 08:59:08'),
(30, 3, 'Connexion réussie', 'Username: Dr-pediatre1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 09:09:23'),
(31, 8, 'Connexion réussie', 'Username: infirmiere2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 09:13:33'),
(32, 4, 'Connexion réussie', 'Username: Dr-cardio1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 09:15:17'),
(33, 4, 'Changement de statut consultation', 'ID: 18, Ancien: en_attente, Nouveau: en_cours', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 09:20:27'),
(34, 4, 'Mise à jour consultation (constantes/diagnostics)', 'ID: 18, Statut: en_cours', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 09:20:49'),
(35, 4, 'Prescription examens', 'Consultation ID: 18, Examens: Goutte épaisse et Frottis sanguin (GEFS), Bandelette urinaire (BU), NFS (Numération Formule Sanguine)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 09:22:00'),
(36, 4, 'Mise à jour consultation (constantes/diagnostics)', 'ID: 18, Statut: en_cours', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 09:23:26'),
(37, 7, 'Connexion réussie', 'Username: infirmiere1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 09:24:09'),
(38, 7, 'Création patient', 'ID: F-2026-00017, Nom: ndundu joel, Consultation: C-2026-00019, Service: Gynécologie', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 09:27:35'),
(39, 6, 'Connexion réussie', 'Username: Dr-gyneco1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 09:28:19'),
(40, 6, 'Changement de statut consultation', 'ID: 19, Ancien: en_attente, Nouveau: en_cours', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 09:30:35'),
(41, 6, 'Prescription examens', 'Consultation ID: 19, Examens: Goutte épaisse et Frottis sanguin (GEFS), Sérodiagnostic de Widal et Félix, ECBU avec Antibiogramme, Bandelette urinaire (BU)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 09:30:57'),
(42, 10, 'Connexion réussie', 'Username: Laborantin2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 09:31:17'),
(43, 9, 'Connexion réussie', 'Username: Laborantin1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 09:32:03'),
(44, 10, 'Connexion réussie', 'Username: Laborantin2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 09:32:32'),
(45, 6, 'Connexion réussie', 'Username: Dr-gyneco1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 09:32:56'),
(46, 10, 'Connexion réussie', 'Username: Laborantin2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 09:33:12'),
(47, 6, 'Connexion réussie', 'Username: Dr-gyneco1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 10:40:18'),
(48, 1, 'Connexion réussie', 'Username: admin1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 10:40:47'),
(49, 7, 'Connexion réussie', 'Username: infirmiere1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 10:48:56'),
(50, 7, 'Création patient', 'ID: F-2026-00018, Nom: Kolosa patrick, Consultation: C-2026-00020, Service: Pédiatrie', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 10:52:31'),
(51, NULL, 'Tentative de connexion échouée', 'Username: medecin1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 10:54:42'),
(52, NULL, 'Tentative de connexion échouée', 'Username: Medecin1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 10:55:08'),
(53, NULL, 'Tentative de connexion échouée', 'Username: Medecin1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 10:55:31'),
(54, NULL, 'Tentative de connexion échouée', 'Username: medecin1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 10:55:43'),
(55, NULL, 'Tentative de connexion échouée', 'Username: medecin1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 10:56:11'),
(56, NULL, 'Tentative de connexion échouée', 'Username: infirmier', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 10:56:47'),
(57, NULL, 'Tentative de connexion échouée', 'Username: infirmiere1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 10:57:40'),
(58, 7, 'Connexion réussie', 'Username: infirmiere1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 10:58:13'),
(59, 1, 'Connexion réussie', 'Username: admin1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 11:33:45'),
(60, NULL, 'Tentative de connexion échouée', 'Username: Dr-générale1', '192.168.0.101', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-08-06 11:35:08'),
(61, 7, 'Connexion réussie', 'Username: infirmiere1', '192.168.0.100', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/90.0.4430.212 Safari/537.36 Edg/90.0.818.66', '2026-08-06 11:35:31'),
(62, 2, 'Connexion réussie', 'Username: Dr-générale1', '192.168.0.101', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', '2026-08-06 11:35:38'),
(63, 7, 'Connexion réussie', 'Username: infirmiere1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 14:22:25'),
(64, 6, 'Connexion réussie', 'Username: Dr-gyneco1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 14:23:56'),
(65, 6, 'Mise à jour consultation (constantes/diagnostics)', 'ID: 19, Statut: en_cours', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', '2026-08-06 14:26:00');

-- --------------------------------------------------------

--
-- Structure de la table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `type_notification` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `lu` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notification_lu` (`user_id`,`lu`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `type_notification`, `message`, `lu`, `created_at`, `updated_at`) VALUES
(1, 9, 'nouvelle_demande', 'Nouvelle demande d\'examen pour consultation 19', 0, '2026-08-06 09:30:57', '2026-08-06 09:30:57');

-- --------------------------------------------------------

--
-- Structure de la table `ordonnances`
--

DROP TABLE IF EXISTS `ordonnances`;
CREATE TABLE IF NOT EXISTS `ordonnances` (
  `id` int NOT NULL AUTO_INCREMENT,
  `numero_ordonnance` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `consultation_id` int NOT NULL,
  `user_medecin_id` int NOT NULL,
  `date_ordonnance` date NOT NULL,
  `instructions` text COLLATE utf8mb4_unicode_ci,
  `medicament` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `posologie` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `duree` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `voie_administration` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'orale',
  `qsp` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ligne_num` int DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `consultation_id` (`consultation_id`),
  KEY `user_medecin_id` (`user_medecin_id`),
  KEY `idx_ordonnance_numero` (`numero_ordonnance`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `ordonnances`
--

INSERT INTO `ordonnances` (`id`, `numero_ordonnance`, `consultation_id`, `user_medecin_id`, `date_ordonnance`, `instructions`, `medicament`, `posologie`, `duree`, `voie_administration`, `qsp`, `ligne_num`, `created_at`, `updated_at`) VALUES
(1, 'ORD-2026-00001', 1, 2, '2026-08-01', 'À prendre après les repas', 'Paracétamol', '500 mg', '7 jours', 'orale', '1 boîte', 1, '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(2, 'ORD-2026-00001', 1, 2, '2026-08-01', 'À prendre après les repas', 'Artéméther-Luméfantrine', '4 comprimés matin et soir', '3 jours', 'orale', '1 boîte', 2, '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(3, 'ORD-2026-00002', 4, 4, '2026-08-03', 'À prendre le matin à jeun', 'Amlodipine', '5 mg', '30 jours', 'orale', '1 boîte', 1, '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(4, 'ORD-2026-00002', 4, 4, '2026-08-03', 'À prendre le matin à jeun', 'Hydrochlorothiazide', '12.5 mg', '30 jours', 'orale', '1 boîte', 2, '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(5, 'ORD-2026-00003', 6, 6, '2026-08-04', 'À prendre avec de l\'eau', 'Acide folique', '5 mg', '30 jours', 'orale', '1 boîte', 1, '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(6, 'ORD-2026-00004', 9, 3, '2026-08-07', 'À appliquer sur les zones irritées', 'Crème antihistaminique', '2 fois par jour', '7 jours', 'locale', '1 tube', 1, '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(7, 'ORD-2026-00005', 12, 2, '2026-08-10', 'À prendre le matin', 'Vitamine D', '1000 UI', '30 jours', 'orale', '1 boîte', 1, '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(8, 'ORD-2026-00006', 15, 2, '2026-08-13', 'Aucune instruction particulière', 'Multivitamines', '1 comprimé par jour', '30 jours', 'orale', '1 boîte', 1, '2026-08-05 23:45:38', '2026-08-05 23:45:38');

-- --------------------------------------------------------

--
-- Structure de la table `patients`
--

DROP TABLE IF EXISTS `patients`;
CREATE TABLE IF NOT EXISTS `patients` (
  `id` int NOT NULL AUTO_INCREMENT,
  `identifiant_unique` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type_patient` enum('AD','NAD') COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `postnom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_naissance` date NOT NULL,
  `sexe` enum('M','F') COLLATE utf8mb4_unicode_ci NOT NULL,
  `adresse_avenue` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `adresse_quartier` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `adresse_commune` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telephone_patient` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nom_proche` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telephone_proche` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unite` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `grade` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `matricule` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lieu_naissance` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `identifiant_unique` (`identifiant_unique`),
  KEY `idx_patient_identifiant` (`identifiant_unique`),
  KEY `idx_patient_nom` (`nom`),
  KEY `idx_patient_prenom` (`prenom`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `patients`
--

INSERT INTO `patients` (`id`, `identifiant_unique`, `type_patient`, `nom`, `postnom`, `prenom`, `date_naissance`, `sexe`, `adresse_avenue`, `adresse_quartier`, `adresse_commune`, `telephone_patient`, `nom_proche`, `telephone_proche`, `unite`, `grade`, `matricule`, `lieu_naissance`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'F-2026-00001', 'NAD', 'Burandinga', 'Pekepeke', 'Chadrack', '1995-03-12', 'M', 'Avenue de la Libération', 'Quartier 1', 'Kikwit', '0812345678', 'Pekepeke', '0898765432', NULL, NULL, NULL, 'Kikwit', '2026-08-05 23:45:37', '2026-08-05 23:45:37', NULL),
(2, 'F-2026-00002', 'NAD', 'Yolo', 'Ngondo', 'Michael', '1990-07-22', 'M', 'Avenue de l\'Indépendance', 'Quartier 2', 'Kikwit', '0823456789', 'Ngondo', '0876543210', NULL, NULL, NULL, 'Kikwit', '2026-08-05 23:45:37', '2026-08-05 23:45:37', NULL),
(3, 'F-2026-00003', 'AD', 'Kibula', 'Kiniama', 'Gédeon', '1988-11-05', 'M', 'Avenue des Militaires', 'Quartier 3', 'Kikwit', '0834567890', 'Kiniama', '0865432109', 'Bataillon 1', 'Capitaine', 'MIL-001', 'Kikwit', '2026-08-05 23:45:37', '2026-08-05 23:45:37', NULL),
(4, 'F-2026-00004', 'NAD', 'Kidi', 'Fatiki', 'Irène', '1992-09-18', 'F', 'Avenue de la Paix', 'Quartier 4', 'Kikwit', '0845678901', 'Fatiki', '0854321098', NULL, NULL, NULL, 'Kikwit', '2026-08-05 23:45:37', '2026-08-05 23:45:37', NULL),
(5, 'F-2026-00005', 'NAD', 'Kolosa', 'Ntenge', 'Patrick', '1993-05-30', 'M', 'Avenue de l\'École', 'Quartier 5', 'Kikwit', '0856789012', 'Ntenge', '0843210987', NULL, NULL, NULL, 'Kikwit', '2026-08-05 23:45:37', '2026-08-05 23:45:37', NULL),
(6, 'F-2026-00006', 'NAD', 'Kudifedila', 'Mayele', 'Samuel', '1991-12-14', 'M', 'Avenue du Marché', 'Quartier 6', 'Kikwit', '0867890123', 'Mayele', '0832109876', NULL, NULL, NULL, 'Kikwit', '2026-08-05 23:45:37', '2026-08-05 23:45:37', NULL),
(7, 'F-2026-00007', 'NAD', 'Kuzituka', 'Sona', 'Inesse', '1994-06-25', 'F', 'Avenue de la Maternité', 'Quartier 7', 'Kikwit', '0878901234', 'Sona', '0821098765', NULL, NULL, NULL, 'Kikwit', '2026-08-05 23:45:37', '2026-08-05 23:45:37', NULL),
(8, 'F-2026-00008', 'NAD', 'Mabenga', 'Massay', 'Massay', '1989-02-09', 'M', 'Avenue des Sports', 'Quartier 8', 'Kikwit', '0889012345', 'Massay', '0810987654', NULL, NULL, NULL, 'Kikwit', '2026-08-05 23:45:37', '2026-08-05 23:45:37', NULL),
(9, 'F-2026-00009', 'NAD', 'Madidi', 'Edo', 'Edo', '1996-08-03', 'M', 'Avenue de la Poste', 'Quartier 9', 'Kikwit', '0890123456', 'Edo', '0809876543', NULL, NULL, NULL, 'Kikwit', '2026-08-05 23:45:37', '2026-08-05 23:45:37', NULL),
(10, 'F-2026-00010', 'NAD', 'Makayi', 'Mapangu', 'Papy', '1990-04-19', 'M', 'Avenue de l\'Hôpital', 'Quartier 10', 'Kikwit', '0901234567', 'Mapangu', '0798765432', NULL, NULL, NULL, 'Kikwit', '2026-08-05 23:45:37', '2026-08-05 23:45:37', NULL),
(11, 'F-2026-00011', 'AD', 'Makumba', 'Makumba', 'Makumba', '1987-10-28', 'M', 'Avenue des Forces Armées', 'Quartier 11', 'Kikwit', '0912345678', 'Makumba', '0787654321', 'Bataillon 2', 'Sergent', 'MIL-002', 'Kikwit', '2026-08-05 23:45:37', '2026-08-05 23:45:37', NULL),
(12, 'F-2026-00012', 'NAD', 'Mandanga', 'Mukidi', 'Tycha', '1995-01-17', 'F', 'Avenue de la Jeunesse', 'Quartier 12', 'Kikwit', '0923456789', 'Mukidi', '0776543210', NULL, NULL, NULL, 'Kikwit', '2026-08-05 23:45:37', '2026-08-05 23:45:37', NULL),
(13, 'F-2026-00013', 'NAD', 'Matalatala', 'Makanisa', 'Samuel', '1998-07-07', 'M', 'Avenue du Progrès', 'Quartier 13', 'Kikwit', '0934567890', 'Makanisa', '0765432109', NULL, NULL, NULL, 'Kikwit', '2026-08-05 23:45:37', '2026-08-05 23:45:37', NULL),
(14, 'F-2026-00014', 'AD', 'Muboma', 'Elie', 'Elie', '1993-03-22', 'M', 'Avenue de l\'État-Major', 'Quartier 14', 'Kikwit', '0945678901', 'Elie', '0754321098', 'Bataillon 3', 'Lieutenant', 'MIL-003', 'Kikwit', '2026-08-05 23:45:37', '2026-08-05 23:45:37', NULL),
(15, 'F-2026-00015', 'NAD', 'Mukidi', 'Gradim', 'Gradim', '1997-11-11', 'M', 'Avenue de la Solidarité', 'Quartier 15', 'Kikwit', '0956789012', 'Gradim', '0743210987', NULL, NULL, NULL, 'Kikwit', '2026-08-05 23:45:37', '2026-08-05 23:45:37', NULL),
(16, 'F-2026-00016', 'NAD', 'lombo', 'kake', 'chantal', '2026-08-06', 'M', 'shaba', 'lunia', 'wenze', '08324684', 'joel', '024589788', NULL, NULL, NULL, NULL, '2026-08-06 08:59:08', '2026-08-06 08:59:08', NULL),
(17, 'F-2026-00017', 'NAD', 'ndundu', 'meya', 'joel', '2017-08-08', 'M', 'wenze', 'lunia', 'kanzombi', '02548897', 'hugo', '0269898875', NULL, NULL, NULL, NULL, '2026-08-06 09:27:35', '2026-08-06 09:27:35', NULL),
(18, 'F-2026-00018', 'NAD', 'Kolosa', 'ntenge', 'patrick', '2004-02-22', 'M', 'kingandu', 'lumbu', 'nzinda', '0821345678', 'kokola', '0812345678', NULL, NULL, NULL, NULL, '2026-08-06 10:52:31', '2026-08-06 10:52:31', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `resultats_examens`
--

DROP TABLE IF EXISTS `resultats_examens`;
CREATE TABLE IF NOT EXISTS `resultats_examens` (
  `id` int NOT NULL AUTO_INCREMENT,
  `examen_id` int NOT NULL,
  `user_laborantin_id` int NOT NULL,
  `valeur` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unite` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `commentaire` text COLLATE utf8mb4_unicode_ci,
  `date_resultat` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `examen_id` (`examen_id`),
  KEY `user_laborantin_id` (`user_laborantin_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `resultats_examens`
--

INSERT INTO `resultats_examens` (`id`, `examen_id`, `user_laborantin_id`, `valeur`, `unite`, `reference`, `commentaire`, `date_resultat`, `created_at`, `updated_at`) VALUES
(1, 1, 9, 'Positif', '', '', 'Présence de Plasmodium falciparum', '2026-08-06 01:45:38', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(2, 2, 9, '4.5', 'million/mm³', '4.0-5.5', 'Numération normale', '2026-08-06 01:45:38', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(3, 5, 10, '5.2', 'million/mm³', '4.0-5.5', 'Normal', '2026-08-06 01:45:38', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(4, 6, 10, '12', 'mm/h', '0-15', 'Normal', '2026-08-06 01:45:38', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(5, 9, 9, 'Négatif', '', '', 'Pas d\'infection urinaire', '2026-08-06 01:45:38', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(6, 12, 10, '5.8', 'mmol/L', '3.9-6.1', 'Normal', '2026-08-06 01:45:38', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(7, 15, 9, '4.8', 'million/mm³', '4.0-5.5', 'Normal', '2026-08-06 01:45:38', '2026-08-05 23:45:38', '2026-08-05 23:45:38'),
(8, 16, 9, '85', 'µmol/L', '60-110', 'Normal', '2026-08-06 01:45:38', '2026-08-05 23:45:38', '2026-08-05 23:45:38');

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('infirmier','medecin','laborantin','admin') COLLATE utf8mb4_unicode_ci NOT NULL,
  `service` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `postnom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telephone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `actif` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `role`, `service`, `nom`, `postnom`, `prenom`, `email`, `telephone`, `actif`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'admin1', '$2y$10$qHNXIeM8dOMU8XrUjU8PrOM/iMP8BDlBZr2zJRlLaw2TBCbczMz2u', 'admin', NULL, 'Matalatala', 'Nkole', 'Jeancy', 'jeancynkolem@gmail.com', '0815513964', 1, '2026-08-05 21:10:35', '2026-08-05 21:10:35', NULL),
(2, 'Dr-générale1', '$2y$10$PzsXLlfi7FHZrrjcUTzuTukQSJodJMqu6HAsDC5tFxfBV4BkhGGaK', 'medecin', 'Médecine générale', 'Kuyivula', 'Pakayi', 'Romanique', 'kuyiv@gmail.com', '0812003943', 1, '2026-08-05 21:12:59', '2026-08-05 21:12:59', NULL),
(3, 'Dr-pediatre1', '$2y$10$jY24M6Xok1856BW7k6.UjOklzhV5mb1OCs1Jqi9xuBxwCHv47/cHC', 'medecin', 'Pédiatrie', 'Kifumu', 'Yongo', 'Robert', 'kifumurobert@gmail.com', '085548555', 1, '2026-08-05 21:14:54', '2026-08-05 21:14:54', NULL),
(4, 'Dr-cardio1', '$2y$10$7sRIvSWdj8uyvK3FuNDb9uqzM38JBw081e6zOOGJQiE6Hc/83pE2S', 'medecin', 'Cardiologie', 'Kaviya', 'Don', 'Don', 'donkaviya@gmail.com', '0810000252', 1, '2026-08-05 21:17:19', '2026-08-05 21:17:19', NULL),
(5, 'Dr-chir1', '$2y$10$075w5FGV.VL.p.KlP28pFe4jZzYah6VQFASHQsAWZV0joJKWLe.eW', 'medecin', 'Chirurgie', 'MUKANDA', 'Victoire', 'Jong', 'mukandajong@gmail.com', '0954444744', 1, '2026-08-05 21:19:09', '2026-08-05 21:19:09', NULL),
(6, 'Dr-gyneco1', '$2y$10$Q9DrfnAM9cOpFnz1KHwlaOYOTzz9OKiMDj3YhOKC7jOEzcDS7gM0i', 'medecin', 'Gynécologie', 'Nakatala', 'Claude', 'Claude', 'claudenak@gmail.com', '087555255', 1, '2026-08-05 21:20:49', '2026-08-05 21:20:49', NULL),
(7, 'infirmiere1', '$2y$10$to94b0ceG2C29byGObuTg.zUeR9t7Xl/9Rbi/8zuu7qPR3Z6yk2HW', 'infirmier', '', 'Kalem', 'Dona', 'Dadilène', 'kalemdad@gmail.com', '0822043943', 1, '2026-08-05 21:23:57', '2026-08-05 21:23:57', NULL),
(8, 'infirmiere2', '$2y$10$l08z8zcNp9bUHsXD.VrXVOC5YiCwd8VPu6jwACmjI85nraYFRtKe.', 'infirmier', '', 'Matalatala', 'Nzumba', 'Miradie', 'miradienzumba@gmail.com', '0895552666', 1, '2026-08-05 21:25:15', '2026-08-05 21:25:15', NULL),
(9, 'Laborantin1', '$2y$10$l0APMg0fmE7P3GaNohLOhuJxp3KkVLOlCF00aCNI8eoLeGJwxD8HO', 'laborantin', '', 'Kulemfuka', 'Tembe', 'Précieux', 'kulemfukaprecieux@gmail.com', '0845855855', 1, '2026-08-05 21:26:36', '2026-08-05 21:26:36', NULL),
(10, 'Laborantin2', '$2y$10$WF99ahnD5960uyMbM0ZYJeRI2LyonTCGKTIDCUqz7qeNKS5QmCHg2', 'laborantin', '', 'Yamva', 'Ruth', 'Ruth', 'Ruthyamva1@gmail.com', '0818783943', 1, '2026-08-05 21:28:27', '2026-08-06 08:53:11', NULL);

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `constantes_vitales`
--
ALTER TABLE `constantes_vitales`
  ADD CONSTRAINT `constantes_vitales_ibfk_1` FOREIGN KEY (`consultation_id`) REFERENCES `consultations` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `consultations`
--
ALTER TABLE `consultations`
  ADD CONSTRAINT `consultations_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `consultations_ibfk_2` FOREIGN KEY (`user_infirmier_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `consultations_ibfk_3` FOREIGN KEY (`user_medecin_id`) REFERENCES `users` (`id`);

--
-- Contraintes pour la table `diagnostics`
--
ALTER TABLE `diagnostics`
  ADD CONSTRAINT `diagnostics_ibfk_1` FOREIGN KEY (`consultation_id`) REFERENCES `consultations` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `examens_prescrits`
--
ALTER TABLE `examens_prescrits`
  ADD CONSTRAINT `examens_prescrits_ibfk_1` FOREIGN KEY (`consultation_id`) REFERENCES `consultations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `examens_prescrits_ibfk_2` FOREIGN KEY (`user_medecin_id`) REFERENCES `users` (`id`);

--
-- Contraintes pour la table `logs`
--
ALTER TABLE `logs`
  ADD CONSTRAINT `logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `ordonnances`
--
ALTER TABLE `ordonnances`
  ADD CONSTRAINT `ordonnances_ibfk_1` FOREIGN KEY (`consultation_id`) REFERENCES `consultations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ordonnances_ibfk_2` FOREIGN KEY (`user_medecin_id`) REFERENCES `users` (`id`);

--
-- Contraintes pour la table `resultats_examens`
--
ALTER TABLE `resultats_examens`
  ADD CONSTRAINT `resultats_examens_ibfk_1` FOREIGN KEY (`examen_id`) REFERENCES `examens_prescrits` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `resultats_examens_ibfk_2` FOREIGN KEY (`user_laborantin_id`) REFERENCES `users` (`id`);

