-- ============================================================
-- Script de génération de données de test
-- Hôpital Militaire de Kikwit
-- Utilise les noms de la liste fournie, sauf ceux déjà utilisés
-- ============================================================

USE hosto_BD;

-- --------------------------------------------
-- 1. Insertion des patients
-- --------------------------------------------
-- On utilise les noms de la liste, sauf :
-- Kifumu Yongo Robert (Dr-pediatre1)
-- Matalatala Nkole Jeancy (admin1)
-- Kuyivula Pakayi Romantique (Dr-générale1)
-- Kalem Dadilène (infirmiere1)

-- Liste des patients à insérer :
-- Burandinga Pekepeke Chadrack
-- Yolo Ngondo Michael
-- Kibula Kiniama Gédeon
-- Kidi Fatiki Irène
-- Kolosa Ntenge Patrick
-- Kudifedila Mayele Samuel
-- Kuzituka Sona Inesse
-- Mabenga Massay
-- Madidi Edo
-- Makayi Mapangu Papy
-- Makumba Makumba
-- Mandanga Mukidi Tycha
-- Matalatala Makanisa Samuel
-- Muboma Elie
-- Mukidi Gradim
-- Mundelay Christian
-- Mwanza Matondo Joseph
-- Ngunza Ngunu Grace
-- Sieta Fabien Serge
-- Sumbu Sanyanke Felly
-- Betani

-- On va insérer 15 patients (par exemple).
-- Identifiants uniques : F-2026-XXXXX, numéros séquentiels.

INSERT INTO patients (identifiant_unique, type_patient, nom, postnom, prenom, date_naissance, sexe, adresse_avenue, adresse_quartier, adresse_commune, telephone_patient, nom_proche, telephone_proche, unite, grade, matricule, lieu_naissance)
VALUES
('F-2026-00001', 'NAD', 'Burandinga', 'Pekepeke', 'Chadrack', '1995-03-12', 'M', 'Avenue de la Libération', 'Quartier 1', 'Kikwit', '0812345678', 'Pekepeke', '0898765432', NULL, NULL, NULL, 'Kikwit'),
('F-2026-00002', 'NAD', 'Yolo', 'Ngondo', 'Michael', '1990-07-22', 'M', 'Avenue de l''Indépendance', 'Quartier 2', 'Kikwit', '0823456789', 'Ngondo', '0876543210', NULL, NULL, NULL, 'Kikwit'),
('F-2026-00003', 'AD', 'Kibula', 'Kiniama', 'Gédeon', '1988-11-05', 'M', 'Avenue des Militaires', 'Quartier 3', 'Kikwit', '0834567890', 'Kiniama', '0865432109', 'Bataillon 1', 'Capitaine', 'MIL-001', 'Kikwit'),
('F-2026-00004', 'NAD', 'Kidi', 'Fatiki', 'Irène', '1992-09-18', 'F', 'Avenue de la Paix', 'Quartier 4', 'Kikwit', '0845678901', 'Fatiki', '0854321098', NULL, NULL, NULL, 'Kikwit'),
('F-2026-00005', 'NAD', 'Kolosa', 'Ntenge', 'Patrick', '1993-05-30', 'M', 'Avenue de l''École', 'Quartier 5', 'Kikwit', '0856789012', 'Ntenge', '0843210987', NULL, NULL, NULL, 'Kikwit'),
('F-2026-00006', 'NAD', 'Kudifedila', 'Mayele', 'Samuel', '1991-12-14', 'M', 'Avenue du Marché', 'Quartier 6', 'Kikwit', '0867890123', 'Mayele', '0832109876', NULL, NULL, NULL, 'Kikwit'),
('F-2026-00007', 'NAD', 'Kuzituka', 'Sona', 'Inesse', '1994-06-25', 'F', 'Avenue de la Maternité', 'Quartier 7', 'Kikwit', '0878901234', 'Sona', '0821098765', NULL, NULL, NULL, 'Kikwit'),
('F-2026-00008', 'NAD', 'Mabenga', 'Massay', 'Massay', '1989-02-09', 'M', 'Avenue des Sports', 'Quartier 8', 'Kikwit', '0889012345', 'Massay', '0810987654', NULL, NULL, NULL, 'Kikwit'),
('F-2026-00009', 'NAD', 'Madidi', 'Edo', 'Edo', '1996-08-03', 'M', 'Avenue de la Poste', 'Quartier 9', 'Kikwit', '0890123456', 'Edo', '0809876543', NULL, NULL, NULL, 'Kikwit'),
('F-2026-00010', 'NAD', 'Makayi', 'Mapangu', 'Papy', '1990-04-19', 'M', 'Avenue de l''Hôpital', 'Quartier 10', 'Kikwit', '0901234567', 'Mapangu', '0798765432', NULL, NULL, NULL, 'Kikwit'),
('F-2026-00011', 'AD', 'Makumba', 'Makumba', 'Makumba', '1987-10-28', 'M', 'Avenue des Forces Armées', 'Quartier 11', 'Kikwit', '0912345678', 'Makumba', '0787654321', 'Bataillon 2', 'Sergent', 'MIL-002', 'Kikwit'),
('F-2026-00012', 'NAD', 'Mandanga', 'Mukidi', 'Tycha', '1995-01-17', 'F', 'Avenue de la Jeunesse', 'Quartier 12', 'Kikwit', '0923456789', 'Mukidi', '0776543210', NULL, NULL, NULL, 'Kikwit'),
('F-2026-00013', 'NAD', 'Matalatala', 'Makanisa', 'Samuel', '1998-07-07', 'M', 'Avenue du Progrès', 'Quartier 13', 'Kikwit', '0934567890', 'Makanisa', '0765432109', NULL, NULL, NULL, 'Kikwit'),
('F-2026-00014', 'AD', 'Muboma', 'Elie', 'Elie', '1993-03-22', 'M', 'Avenue de l''État-Major', 'Quartier 14', 'Kikwit', '0945678901', 'Elie', '0754321098', 'Bataillon 3', 'Lieutenant', 'MIL-003', 'Kikwit'),
('F-2026-00015', 'NAD', 'Mukidi', 'Gradim', 'Gradim', '1997-11-11', 'M', 'Avenue de la Solidarité', 'Quartier 15', 'Kikwit', '0956789012', 'Gradim', '0743210987', NULL, NULL, NULL, 'Kikwit');

-- --------------------------------------------
-- 2. Insertion des consultations
-- --------------------------------------------
-- On va créer entre 1 et 3 consultations par patient, avec des statuts variés.
-- Services possibles : Médecine générale, Pédiatrie, Cardiologie, Gynécologie, Chirurgie.
-- Identifiants : C-2026-XXXXX

-- Utilisation de procédure ou de blocs pour générer des données aléatoires.
-- Comme SQL ne permet pas facilement de boucler, nous allons insérer manuellement quelques consultations.

-- Pour simplifier, nous allons créer un ensemble de consultations avec des identifiants séquentiels.

INSERT INTO consultations (patient_id, identifiant_consultation, user_infirmier_id, user_medecin_id, motif, date_consultation, statut, service)
VALUES
-- Patient 1 (Burandinga)
(1, 'C-2026-00001', 7, 2, 'Fièvre persistante', '2026-08-01', 'termine', 'Médecine générale'),
(1, 'C-2026-00002', 7, 2, 'Suivi post-traitement', '2026-08-05', 'en_cours', 'Médecine générale'),
-- Patient 2 (Yolo)
(2, 'C-2026-00003', 8, 3, 'Toux et fièvre', '2026-08-02', 'en_attente', 'Pédiatrie'),
-- Patient 3 (Kibula)
(3, 'C-2026-00004', 7, 4, 'Douleurs thoraciques', '2026-08-03', 'en_cours', 'Cardiologie'),
(3, 'C-2026-00005', 7, 4, 'Contrôle tension', '2026-08-06', 'annule', 'Cardiologie'),
-- Patient 4 (Kidi)
(4, 'C-2026-00006', 8, 6, 'Consultation prénatale', '2026-08-04', 'termine', 'Gynécologie'),
-- Patient 5 (Kolosa)
(5, 'C-2026-00007', 7, 5, 'Blessure au genou', '2026-08-05', 'en_attente', 'Chirurgie'),
-- Patient 6 (Kudifedila)
(6, 'C-2026-00008', 8, 2, 'Maux de tête', '2026-08-06', 'en_cours', 'Médecine générale'),
-- Patient 7 (Kuzituka)
(7, 'C-2026-00009', 7, 3, 'Éruption cutanée', '2026-08-07', 'termine', 'Pédiatrie'),
-- Patient 8 (Mabenga)
(8, 'C-2026-00010', 8, 4, 'Palpitations', '2026-08-08', 'en_attente', 'Cardiologie'),
-- Patient 9 (Madidi)
(9, 'C-2026-00011', 7, 5, 'Lacération au bras', '2026-08-09', 'en_cours', 'Chirurgie'),
-- Patient 10 (Makayi)
(10, 'C-2026-00012', 8, 2, 'Fatigue générale', '2026-08-10', 'termine', 'Médecine générale'),
-- Patient 11 (Makumba)
(11, 'C-2026-00013', 7, 4, 'Douleur dans le dos', '2026-08-11', 'annule', 'Cardiologie'),
-- Patient 12 (Mandanga)
(12, 'C-2026-00014', 8, 6, 'Problèmes gynécologiques', '2026-08-12', 'en_attente', 'Gynécologie'),
-- Patient 13 (Matalatala Makanisa)
(13, 'C-2026-00015', 7, 2, 'Contrôle général', '2026-08-13', 'termine', 'Médecine générale'),
-- Patient 14 (Muboma)
(14, 'C-2026-00016', 8, 5, 'Accident de travail', '2026-08-14', 'en_cours', 'Chirurgie'),
-- Patient 15 (Mukidi Gradim)
(15, 'C-2026-00017', 7, 3, 'Fièvre et vomissements', '2026-08-15', 'en_attente', 'Pédiatrie');

-- --------------------------------------------
-- 3. Constantes vitales pour certaines consultations
-- --------------------------------------------
INSERT INTO constantes_vitales (consultation_id, tension_arterielle, pouls, frequence_cardiaque, temperature, taille, poids)
VALUES
(1, '120/80', 72, 75, 37.0, 175, 70.0),
(2, '130/85', 80, 78, 37.2, 175, 71.0),
(4, '140/90', 85, 88, 36.8, 180, 85.0),
(6, '110/70', 70, 72, 36.5, 160, 55.0),
(8, '125/80', 78, 76, 37.1, 168, 68.0),
(9, '120/75', 75, 74, 37.3, 165, 60.0),
(11, '135/85', 82, 80, 37.0, 172, 75.0),
(12, '130/80', 76, 78, 36.9, 170, 72.0),
(13, '145/95', 90, 95, 37.4, 182, 90.0),
(15, '110/60', 65, 68, 36.7, 158, 50.0),
(16, '125/75', 74, 76, 37.1, 178, 80.0),
(17, '120/70', 72, 74, 37.0, 170, 75.0);

-- --------------------------------------------
-- 4. Diagnostics pour certaines consultations
-- --------------------------------------------
INSERT INTO diagnostics (consultation_id, intitule, contenu)
VALUES
(1, 'Paludisme', 'Test de goutte épaisse positif. Traitement par antipaludéens prescrit.'),
(1, 'Anémie légère', 'Taux d''hémoglobine à 11,5 g/dL. Supplémentation en fer recommandée.'),
(2, 'Suivi post-traitement', 'Patient guéri, pas de signes de récidive.'),
(4, 'Hypertension artérielle', 'Pression artérielle élevée (140/90). Mise sous bêtabloquants.'),
(6, 'Grossesse normale', 'Grossesse à 28 semaines, tout est normal.'),
(8, 'Céphalée tensionnelle', 'Stress et fatigue. Recommandation de repos.'),
(9, 'Urticaire', 'Éruption allergique probablement due à un aliment. Antihistaminiques.'),
(11, 'Lacération superficielle', 'Plaie nettoyée et suturée. Pas d''infection.'),
(12, 'Asthénie', 'Fatigue chronique. Bilan sanguin normal.'),
(15, 'Contrôle annuel', 'Tous les examens sont normaux.'),
(16, 'Entorse du poignet', 'Radiographie normale. Repos et bandage.'),
(17, 'Gastroentérite', 'Vomissements et diarrhée. Réhydratation orale.'),
(17, 'Déshydratation modérée', 'Perte de liquide importante. Apport hydrique à augmenter.');

-- --------------------------------------------
-- 5. Examens prescrits (internes et externes)
-- --------------------------------------------
-- On va prescrire des examens pour plusieurs consultations.
-- Les examens sont des libellés prédéfinis (comme dans le formulaire).

INSERT INTO examens_prescrits (consultation_id, user_medecin_id, libelle, type_examen, statut)
VALUES
-- Consultation 1 (termine) : examens internes réalisés
(1, 2, 'Goutte épaisse et Frottis sanguin (GEFS)', 'interne', 'realise'),
(1, 2, 'NFS', 'interne', 'realise'),
-- Consultation 2 (en_cours) : examens internes en attente et en cours
(2, 2, 'Glycémie à jeun', 'interne', 'en_attente'),
(2, 2, 'Créatininémie', 'interne', 'en_attente'),
-- Consultation 4 (en_cours) : examens internes en cours
(4, 4, 'ECBU avec Antibiogramme', 'interne', 'en_cours'),
(4, 4, 'Bandelette urinaire (BU)', 'interne', 'en_cours'),
-- Consultation 6 (termine) : examens internes réalisés
(6, 6, 'NFS', 'interne', 'realise'),
(6, 6, 'VS', 'interne', 'realise'),
-- Consultation 7 (en_attente) : examens externes
(7, 3, 'Radiographie du genou', 'externe', 'en_attente'),
-- Consultation 8 (en_cours) : examens internes en attente
(8, 2, 'CRP', 'interne', 'en_attente'),
-- Consultation 9 (termine) : examens internes réalisés
(9, 3, 'ECBU', 'interne', 'realise'),
-- Consultation 10 (en_attente) : examens externes
(10, 4, 'Échographie cardiaque', 'externe', 'en_attente'),
-- Consultation 11 (en_cours) : examens internes en cours
(11, 5, 'NFS', 'interne', 'en_cours'),
-- Consultation 12 (termine) : examens internes réalisés
(12, 2, 'Glycémie à jeun', 'interne', 'realise'),
-- Consultation 13 (annule) : examens internes en attente (mais annulés)
(13, 4, 'Hémoculture', 'interne', 'en_attente'),
-- Consultation 15 (termine) : examens internes réalisés
(15, 2, 'NFS', 'interne', 'realise'),
(15, 2, 'Créatininémie', 'interne', 'realise'),
-- Consultation 16 (en_cours) : examens internes en cours
(16, 5, 'CRP', 'interne', 'en_cours'),
-- Consultation 17 (en_attente) : examens internes en attente
(17, 3, 'TDR Malaria', 'interne', 'en_attente');

-- --------------------------------------------
-- 6. Résultats d'examens (pour les examens réalisés)
-- --------------------------------------------
-- On insère des résultats pour les examens avec statut 'realise'.
-- On utilise les laborantins existants (id 9 et 10).

INSERT INTO resultats_examens (examen_id, user_laborantin_id, valeur, unite, reference, commentaire)
VALUES
-- Examen 1 (GEFS) - consultation 1
(1, 9, 'Positif', '', '', 'Présence de Plasmodium falciparum'),
-- Examen 2 (NFS) - consultation 1
(2, 9, '4.5', 'million/mm³', '4.0-5.5', 'Numération normale'),
-- Examen 3 (NFS) - consultation 6
(5, 10, '5.2', 'million/mm³', '4.0-5.5', 'Normal'),
-- Examen 4 (VS) - consultation 6
(6, 10, '12', 'mm/h', '0-15', 'Normal'),
-- Examen 5 (ECBU) - consultation 9
(9, 9, 'Négatif', '', '', 'Pas d''infection urinaire'),
-- Examen 6 (Glycémie à jeun) - consultation 12
(12, 10, '5.8', 'mmol/L', '3.9-6.1', 'Normal'),
-- Examen 7 (NFS) - consultation 15
(15, 9, '4.8', 'million/mm³', '4.0-5.5', 'Normal'),
-- Examen 8 (Créatininémie) - consultation 15
(16, 9, '85', 'µmol/L', '60-110', 'Normal');

-- --------------------------------------------
-- 7. Ordonnances pour certaines consultations
-- --------------------------------------------
-- On va créer des ordonnances pour les consultations terminées ou en cours.

-- Ordonnance 1 (consultation 1)
INSERT INTO ordonnances (numero_ordonnance, consultation_id, user_medecin_id, date_ordonnance, instructions, medicament, posologie, duree, voie_administration, qsp, ligne_num)
VALUES
('ORD-2026-00001', 1, 2, '2026-08-01', 'À prendre après les repas', 'Paracétamol', '500 mg', '7 jours', 'orale', '1 boîte', 1),
('ORD-2026-00001', 1, 2, '2026-08-01', 'À prendre après les repas', 'Artéméther-Luméfantrine', '4 comprimés matin et soir', '3 jours', 'orale', '1 boîte', 2);

-- Ordonnance 2 (consultation 4)
INSERT INTO ordonnances (numero_ordonnance, consultation_id, user_medecin_id, date_ordonnance, instructions, medicament, posologie, duree, voie_administration, qsp, ligne_num)
VALUES
('ORD-2026-00002', 4, 4, '2026-08-03', 'À prendre le matin à jeun', 'Amlodipine', '5 mg', '30 jours', 'orale', '1 boîte', 1),
('ORD-2026-00002', 4, 4, '2026-08-03', 'À prendre le matin à jeun', 'Hydrochlorothiazide', '12.5 mg', '30 jours', 'orale', '1 boîte', 2);

-- Ordonnance 3 (consultation 6)
INSERT INTO ordonnances (numero_ordonnance, consultation_id, user_medecin_id, date_ordonnance, instructions, medicament, posologie, duree, voie_administration, qsp, ligne_num)
VALUES
('ORD-2026-00003', 6, 6, '2026-08-04', 'À prendre avec de l''eau', 'Acide folique', '5 mg', '30 jours', 'orale', '1 boîte', 1);

-- Ordonnance 4 (consultation 9)
INSERT INTO ordonnances (numero_ordonnance, consultation_id, user_medecin_id, date_ordonnance, instructions, medicament, posologie, duree, voie_administration, qsp, ligne_num)
VALUES
('ORD-2026-00004', 9, 3, '2026-08-07', 'À appliquer sur les zones irritées', 'Crème antihistaminique', '2 fois par jour', '7 jours', 'locale', '1 tube', 1);

-- Ordonnance 5 (consultation 12)
INSERT INTO ordonnances (numero_ordonnance, consultation_id, user_medecin_id, date_ordonnance, instructions, medicament, posologie, duree, voie_administration, qsp, ligne_num)
VALUES
('ORD-2026-00005', 12, 2, '2026-08-10', 'À prendre le matin', 'Vitamine D', '1000 UI', '30 jours', 'orale', '1 boîte', 1);

-- Ordonnance 6 (consultation 15)
INSERT INTO ordonnances (numero_ordonnance, consultation_id, user_medecin_id, date_ordonnance, instructions, medicament, posologie, duree, voie_administration, qsp, ligne_num)
VALUES
('ORD-2026-00006', 15, 2, '2026-08-13', 'Aucune instruction particulière', 'Multivitamines', '1 comprimé par jour', '30 jours', 'orale', '1 boîte', 1);

-- --------------------------------------------
-- Fin du script
-- --------------------------------------------