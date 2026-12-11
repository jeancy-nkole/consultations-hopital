# Gestion des consultations — Hôpital militaire de Kikwit
Application web de suivi des consultations : patients, constantes, diagnostics, examens, ordonnances, documents imprimables. PHP et MySQL, quatre rôles, sans framework.
![Consultation](docs/captures/consultation.jpg) ![Ordonnance](docs/captures/ordonnance.jpg) ![Journal](docs/captures/journal.jpg)
**Installation** — copier le dossier dans `www/` (WAMP), importer `sql/hosto_bd.sql` puis `sql/initial_data.sql`, renseigner `config/config.php`, ouvrir `initialConfig.php` pour créer le premier administrateur, puis supprimer ce fichier.
**Rôles** — infirmier (accueil, constantes) · médecin (consultation, ordonnance) · laborantin (saisie des résultats) · administrateur (comptes, journal d'audit).
**Sécurité** — mots de passe hachés, requêtes préparées, jetons anti-CSRF sur les formulaires, journal des actions avec adresse IP. Projet de cursus : non audité pour une mise en production.
Projet tutoré de licence en informatique, université de Kikwit, réalisé à trois — Jeancy Matalatala Nkole · jeancynkolem@gmail.com · Kikwit, RDC
