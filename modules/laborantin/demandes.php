<?php

// Désactivation du cache navigateur pour éviter l'affichage de données périmées
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");

// Inclusion du fichier d'authentification (vérifie que l'utilisateur est connecté et que son rôle est 'laborantin')
require_once __DIR__ . '/../../includes/auth.php';
// Définition du rôle requis (laborantin)
$required_role = 'laborantin';
// Inclusion de la connexion à la base de données (objet $pdo)
require_once __DIR__ . '/../../config/db.php';
// Inclusion des fonctions utilitaires (logAction)
require_once __DIR__ . '/../../includes/functions.php';

// --- Traitement de l'action "démarrer" ---
// Si le paramètre 'start' est présent dans l'URL, on démarre le traitement des examens internes en attente
if (isset($_GET['start']) && is_numeric($_GET['start'])) {
    $consultation_id = (int)$_GET['start'];
    // Mise à jour du statut des examens internes de cette consultation passant de 'en_attente' à 'en_cours'
    $stmt = $pdo->prepare("UPDATE examens_prescrits SET statut = 'en_cours' WHERE consultation_id = ? AND statut = 'en_attente' AND type_examen = 'interne'");
    $stmt->execute([$consultation_id]);
    $affected = $stmt->rowCount(); // nombre d'examens mis à jour
    // Journalisation de l'action
    logAction($pdo, $_SESSION['user_id'], "Démarrage traitement examens", "Consultation ID: $consultation_id, examens mis à jour: $affected");
    if ($affected > 0) {
        $_SESSION['flash'] = ['type' => 'success', 'message' => "Traitement démarré pour $affected examen(s)."];
    } else {
        $_SESSION['flash'] = ['type' => 'warning', 'message' => "Aucun examen interne en attente à démarrer pour cette consultation."];
    }
    // Redirection vers la même page pour rafraîchir
    header('Location: index.php?module=laborantin&action=demandes');
    exit;
}

// --- Filtres ---
// Récupération des filtres de recherche et de statut depuis l'URL
$statut = $_GET['statut'] ?? '';
$search = $_GET['search'] ?? '';

// --- Requête avec exclusion des examens externes ---
// On construit une requête qui récupère les consultations ayant au moins un examen interne
$sql = "SELECT DISTINCT c.id as consultation_id, c.identifiant_consultation, c.date_consultation,
               p.id as patient_id, p.nom, p.postnom, p.prenom, p.identifiant_unique,
               u.id as medecin_id, u.nom as med_nom, u.prenom as med_prenom,
               COUNT(e.id) as nb_examens,
               MIN(e.statut) as statut_min, MAX(e.statut) as statut_max
        FROM consultations c
        JOIN patients p ON c.patient_id = p.id
        LEFT JOIN users u ON c.user_medecin_id = u.id
        JOIN examens_prescrits e ON e.consultation_id = c.id AND e.type_examen = 'interne'
        WHERE 1=1";
$params = [];

// Filtre par statut global (basé sur les examens internes)
if (!empty($statut) && in_array($statut, ['en_attente','en_cours','realise'])) {
    $sql .= " AND c.id IN (SELECT consultation_id FROM examens_prescrits WHERE type_examen = 'interne' AND statut = ?)";
    $params[] = $statut;
}

// Filtre par recherche (nom, prénom, ID patient ou ID consultation)
if (!empty($search)) {
    $sql .= " AND (p.nom LIKE ? OR p.prenom LIKE ? OR p.identifiant_unique LIKE ? OR c.identifiant_consultation LIKE ?)";
    $term = "%$search%";
    $params = array_merge($params, [$term, $term, $term, $term]);
}

// Regroupement et tri : on ordonne par statut global (en_attente d'abord, puis en_cours, puis realise)
// À l'intérieur de chaque catégorie, les plus récentes sont en premier (date DESC, puis id DESC)
$sql .= " GROUP BY c.id ORDER BY FIELD(
            CASE 
                WHEN MIN(e.statut) = 'realise' AND MAX(e.statut) = 'realise' THEN 'realise'
                WHEN MIN(e.statut) = 'en_cours' OR MAX(e.statut) = 'en_cours' THEN 'en_cours'
                ELSE 'en_attente'
            END, 'en_attente', 'en_cours', 'realise'
         ), c.date_consultation DESC, c.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$consultations = $stmt->fetchAll();

// Post-traitement : calcul du statut global et du nombre d'examens en attente pour chaque consultation
foreach ($consultations as &$c) {
    if ($c['statut_min'] === 'realise' && $c['statut_max'] === 'realise') {
        $c['statut_global'] = 'realise';
    } elseif ($c['statut_min'] === 'en_cours' || $c['statut_max'] === 'en_cours') {
        $c['statut_global'] = 'en_cours';
    } else {
        $c['statut_global'] = 'en_attente';
    }
    // Compter les examens encore en attente pour cette consultation
    $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM examens_prescrits WHERE consultation_id = ? AND statut = 'en_attente' AND type_examen = 'interne'");
    $stmtCheck->execute([$c['consultation_id']]);
    $c['nb_en_attente'] = $stmtCheck->fetchColumn();
}
unset($c); // bonne pratique pour éviter les références

// Récupération d'un éventuel message flash
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>
<style>
    /* Styles CSS pour la page des demandes d'examens */
    .filter-bar { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 20px; align-items: center; }
    .filter-bar select, .filter-bar input { padding: 8px 12px; border: 1px solid #d2d6dc; border-radius: 4px; }
    .statut-badge { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
    .statut-badge.en_attente { background: #fefcbf; color: #975a16; }
    .statut-badge.en_cours { background: #bee3f8; color: #2a4365; }
    .statut-badge.realise { background: #c6f6d5; color: #22543d; }
    .action-buttons .btn { margin-right: 5px; }
    @media print { .no-print { display: none !important; } }
</style>
<div class="container">
    <div class="page-header">
        <h2><i class="fas fa-microscope"></i> Demandes d'examens (internes)</h2>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?php echo $flash['type']; ?>">
            <?php echo htmlspecialchars($flash['message']); ?>
        </div>
    <?php endif; ?>

    <!-- Barre de filtres -->
    <div class="filter-bar no-print">
        <form method="get" action="index.php" style="display: flex; flex-wrap: wrap; gap: 10px; width: 100%;">
            <!-- CHAMPS CACHÉS POUR CONSERVER LE MODULE ET L'ACTION -->
            <input type="hidden" name="module" value="laborantin">
            <input type="hidden" name="action" value="demandes">

            <input type="text" name="search" placeholder="Patient, ID consultation..." value="<?php echo htmlspecialchars($search); ?>" style="flex: 1; min-width: 200px;">
            <select name="statut">
                <option value="">Tous les statuts</option>
                <option value="en_attente" <?php echo $statut === 'en_attente' ? 'selected' : ''; ?>>En attente</option>
                <option value="en_cours" <?php echo $statut === 'en_cours' ? 'selected' : ''; ?>>En cours</option>
                <option value="realise" <?php echo $statut === 'realise' ? 'selected' : ''; ?>>Réalisé</option>
            </select>
            <button type="submit" class="btn btn-primary">Filtrer</button>
            <a href="index.php?module=laborantin&action=demandes" class="btn btn-secondary">Réinitialiser</a>
        </form>
    </div>

    <!-- Liste des consultations avec examens -->
    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th>Patient</th>
                    <th>Médecin</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($consultations)): ?>
                    <tr><td colspan="4" style="text-align:center; padding:30px;">Aucune demande d'examen interne trouvée.</td></tr>
                <?php else: ?>
                    <?php foreach ($consultations as $c): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($c['nom'] . ' ' . $c['prenom']); ?></strong><br>
                            <small><?php echo htmlspecialchars($c['identifiant_unique']); ?></small>
                        </td>
                        <td>
                            <?php if ($c['med_nom']): ?>
                                <?php echo htmlspecialchars($c['med_nom'] . ' ' . $c['med_prenom']); ?>
                            <?php else: ?>
                                <em>Non assigné</em>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="statut-badge <?php echo $c['statut_global']; ?>">
                                <?php echo $c['statut_global']; ?>
                                (<?php echo $c['nb_examens']; ?> examen<?php echo $c['nb_examens'] > 1 ? 's' : ''; ?>)
                            </span>
                        </td>
                        <td class="action-buttons">
                            <a href="index.php?module=laborantin&action=voir_demandes&consultation_id=<?php echo $c['consultation_id']; ?>" class="btn btn-sm btn-info">Voir</a>
                            <?php if ($c['statut_global'] === 'en_attente' && $c['nb_en_attente'] > 0): ?>
                                <a href="index.php?module=laborantin&action=demandes&start=<?php echo $c['consultation_id']; ?>" class="btn btn-sm btn-secondary" onclick="return confirm('Démarrer le traitement de tous les examens internes en attente de cette consultation ?')">Démarrer</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>