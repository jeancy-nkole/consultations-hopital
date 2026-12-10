<?php
// dashboard.php - Tableau de bord

// Inclusion du fichier d'authentification (vérifie que l'utilisateur est connecté)
require_once __DIR__ . '/includes/auth.php';
// Récupération du rôle de l'utilisateur depuis la session
$role = $_SESSION['role'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord – <?php echo APP_NAME; ?></title>
    <!-- Inclusion des styles CSS communs -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>css/style.css">
</head>
<body>
    <!-- Inclusion du header avec la navigation -->
    <?php include __DIR__ . '/includes/header.php'; ?>
    <div class="container">
        <div class="page-header">
            <h2><i class="fas fa-chart-pie"></i> Tableau de bord</h2>
            <span class="badge badge-role"><?php echo ucfirst($role); ?></span>
        </div>
        <!-- Grille des cartes d'accès rapide selon le rôle -->
        <div class="dashboard-grid">
            <?php if ($role === 'infirmier'): ?>
                <div class="card">
                    <div class="card-icon"><i class="fas fa-plus-circle"></i></div>
                    <h3>Accueil patient</h3>
                    <p>Créer un nouveau patient, générer la pré‑fiche et imprimer le ticket.</p>
                    <a href="index.php?module=infirmier&action=accueil" class="btn btn-primary">Accéder</a>
                </div>
                <div class="card">
                    <div class="card-icon"><i class="fas fa-list-alt"></i></div>
                    <h3>Pré‑fiches</h3>
                    <p>Consulter la liste des pré‑fiches en attente de consultation.</p>
                    <a href="index.php?module=infirmier&action=liste_patients" class="btn btn-secondary">Voir</a>
                </div>
            <?php endif; ?>
            <?php if ($role === 'medecin'): ?>
                <div class="card">
                    <div class="card-icon"><i class="fas fa-stethoscope"></i></div>
                    <h3>Rechercher un patient</h3>
                    <p>Accéder à la fiche de consultation, saisir constantes et diagnostics.</p>
                    <a href="index.php?module=medecin&action=recherche" class="btn btn-primary">Rechercher</a>
                </div>
                <div class="card">
                    <div class="card-icon"><i class="fas fa-history"></i></div>
                    <h3>Historique médical</h3>
                    <p>Consulter l'historique complet d'un patient avec timeline inversée.</p>
                    <a href="index.php?module=medecin&action=recherche&mode=historique" class="btn btn-secondary">Voir</a>
                </div>
                <div class="card">
                    <div class="card-icon"><i class="fas fa-flask"></i></div>
                    <h3>Résultats d'examens</h3>
                    <p>Voir tous les examens prescrits avec leurs résultats.</p>
                    <a href="index.php?module=medecin&action=resultats" class="btn btn-info">Voir</a>
                </div>
            <?php endif; ?>
            <?php if ($role === 'laborantin'): ?>
                <div class="card">
                    <div class="card-icon"><i class="fas fa-microscope"></i></div>
                    <h3>Demandes d'examens</h3>
                    <p>Consulter les examens en attente et saisir les résultats.</p>
                    <a href="index.php?module=laborantin&action=demandes" class="btn btn-primary">Voir</a>
                </div>
            <?php endif; ?>
            <?php if ($role === 'admin'): ?>
                <div class="card">
                    <div class="card-icon"><i class="fas fa-users-cog"></i></div>
                    <h3>Gestion des utilisateurs</h3>
                    <p>Ajouter, modifier ou désactiver des utilisateurs.</p>
                    <a href="index.php?module=admin&action=users" class="btn btn-primary">Gérer</a>
                </div>
                <div class="card">
                    <div class="card-icon"><i class="fas fa-file-alt"></i></div>
                    <h3>Logs système</h3>
                    <p>Consulter l'historique des actions sensibles.</p>
                    <a href="index.php?module=admin&action=logs" class="btn btn-secondary">Consulter</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Carte d'explications selon le rôle (centrée) -->
        <div class="explication-card">
            <?php if ($role === 'infirmier'): ?>
                <h3><i class="fas fa-info-circle"></i> Guide d'utilisation – Infirmier</h3>
                <ul>
                    <li><i class="fas fa-user-plus"></i> <strong>Accueil patient :</strong> Créez un nouveau patient (civil ou militaire) et générez automatiquement une pré‑fiche de consultation. Le système attribue un identifiant unique au patient et un numéro de consultation.</li>
                    <li><i class="fas fa-list-alt"></i> <strong>Pré‑fiches :</strong> Consultez la liste des patients en attente de consultation. Vous pouvez imprimer la pré‑fiche pour la remettre au médecin.</li>
                    <li><i class="fas fa-print"></i> <strong>Impression :</strong> Chaque pré‑fiche peut être imprimée avec les informations du patient et le motif de la consultation.</li>
                </ul>
            <?php elseif ($role === 'medecin'): ?>
                <h3><i class="fas fa-info-circle"></i> Guide d'utilisation – Médecin</h3>
                <ul>
                    <li><i class="fas fa-search"></i> <strong>Rechercher un patient :</strong> Trouvez un patient par son identifiant, nom ou prénom. S'il a une consultation active (en attente ou en cours), vous pouvez y accéder directement.</li>
                    <li><i class="fas fa-stethoscope"></i> <strong>Consultation :</strong> Saisissez les constantes vitales (TA, pouls, FC, température, taille, poids) et les diagnostics. L'enregistrement fait passer la consultation en cours et permet de la terminer ou de l'annuler.</li>
                    <li><i class="fas fa-history"></i> <strong>Historique :</strong> Consultez l'ensemble des consultations d'un patient avec les diagnostics, examens et ordonnances associés, classés par date.</li>
                    <li><i class="fas fa-flask"></i> <strong>Résultats d'examens :</strong> Visualisez tous les résultats d'examens prescrits, filtrés par patient ou par date.</li>
                    <li><i class="fas fa-prescription-bottle"></i> <strong>Ordonnances :</strong> Prescrivez des médicaments avec posologie, durée et instructions. Imprimez l'ordonnance pour le patient.</li>
                    <li><i class="fas fa-microscope"></i> <strong>Demandes d'examens :</strong> Prescrivez des examens (interne ou externe) et recevez les résultats une fois réalisés par le laborantin.</li>
                </ul>
            <?php elseif ($role === 'laborantin'): ?>
                <h3><i class="fas fa-info-circle"></i> Guide d'utilisation – Laborantin</h3>
                <ul>
                    <li><i class="fas fa-list"></i> <strong>Demandes d'examens :</strong> Consultez la liste des consultations avec des examens prescrits. Filtrez par statut (en attente, en cours, réalisé) ou par patient.</li>
                    <li><i class="fas fa-play"></i> <strong>Démarrer :</strong> Pour une consultation, vous pouvez démarrer le traitement de tous les examens en attente en un clic (statut passe à "en cours").</li>
                    <li><i class="fas fa-edit"></i> <strong>Saisie des résultats :</strong> Pour chaque examen, saisissez la valeur, l'unité, la référence et un commentaire. Le statut devient "réalisé" et le médecin reçoit une notification.</li>
                    <li><i class="fas fa-print"></i> <strong>Impression :</strong> Sélectionnez plusieurs examens et imprimez leurs résultats pour les remettre au médecin ou au patient.</li>
                </ul>
            <?php elseif ($role === 'admin'): ?>
                <h3><i class="fas fa-info-circle"></i> Guide d'utilisation – Administrateur</h3>
                <ul>
                    <li><i class="fas fa-users"></i> <strong>Gestion des utilisateurs :</strong> Ajoutez, modifiez, activez/désactivez ou supprimez logiquement des utilisateurs. Chaque utilisateur a un rôle (infirmier, médecin, laborantin, admin).</li>
                    <li><i class="fas fa-file-alt"></i> <strong>Logs système :</strong> Consultez l'historique des actions sensibles (connexions, créations de patients, modifications d'utilisateurs, etc.) avec la date, l'utilisateur et l'adresse IP.</li>
                    <li><i class="fas fa-shield-alt"></i> <strong>Sécurité :</strong> Toutes les actions sont journalisées pour assurer la traçabilité. La gestion des utilisateurs est protégée par des tokens CSRF.</li>
                </ul>
            <?php endif; ?>
        </div>
    </div>
    <!-- Inclusion du pied de page -->
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>