<?php

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");

$required_role = 'medecin';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';

$search = trim($_GET['search'] ?? '');
$mode = $_GET['mode'] ?? '';
$patients = [];

// Récupérer le service du médecin connecté
$stmt = $pdo->prepare("SELECT service FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$medecinService = $stmt->fetchColumn();

// Requête principale :
// - On récupère la dernière consultation (quel que soit son statut) pour affichage.
// - On filtre les patients selon les règles :
//   * Si le patient a une consultation active (en_attente/en_cours) et que cette consultation n'est pas du service du médecin, il est exclu.
//   * Si le patient n'a aucune consultation active, il est inclus (quel que soit le service de sa dernière consultation).
//   * Si le patient a une consultation active du service du médecin, il est inclus.
$sql = "SELECT p.id, p.identifiant_unique, p.nom, p.postnom, p.prenom,
               last_c.statut,
               last_c.id as active_consultation_id,
               last_c.identifiant_consultation as active_identifiant,
               last_c.service as service_actif
        FROM patients p
        LEFT JOIN consultations last_c ON last_c.patient_id = p.id 
            AND last_c.id = (
                SELECT id FROM consultations 
                WHERE patient_id = p.id 
                ORDER BY id DESC LIMIT 1
            )
        WHERE p.deleted_at IS NULL
        AND (
            -- Condition 1 : le patient n'a aucune consultation active
            NOT EXISTS (
                SELECT 1 FROM consultations 
                WHERE patient_id = p.id 
                  AND statut IN ('en_attente','en_cours')
            )
            OR
            -- Condition 2 : le patient a au moins une consultation active, et la dernière active est du service du médecin (ou pas de service)
            (
                EXISTS (
                    SELECT 1 FROM consultations 
                    WHERE patient_id = p.id 
                      AND statut IN ('en_attente','en_cours')
                )
                AND (
                    last_c.service = ? OR ? IS NULL
                )
            )
        )";

// Tableau des paramètres (uniquement positionnels)
$params = [];

if (!empty($search)) {
    $sql .= " AND (p.identifiant_unique LIKE ? OR p.nom LIKE ? OR p.prenom LIKE ? OR p.postnom LIKE ?)";
    $term = "%$search%";
    $params = [$term, $term, $term, $term];
}

// Ajout des deux placeholders pour le service (toujours nécessaires)
$params[] = $medecinService;
$params[] = $medecinService;

// Ajout du tri et de la limite
$sql .= " ORDER BY p.created_at DESC LIMIT 50";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$patients = $stmt->fetchAll();

$isHistorique = ($mode === 'historique');
$pageTitle = $isHistorique ? 'Historique médical – Sélection du patient' : 'Rechercher un patient';
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>
<div class="container">
    <div class="page-header">
        <h2><i class="fas fa-search"></i> <?php echo $pageTitle; ?></h2>
    </div>
    <form method="get" style="display:flex; gap:10px; margin-bottom:20px;">
        <input type="hidden" name="module" value="medecin">
        <input type="hidden" name="action" value="recherche">
        <input type="text" name="search" placeholder="ID, nom, prénom, postnom" value="<?php echo htmlspecialchars($search); ?>" style="flex:1; padding:10px; border-radius:var(--radius); border:1px solid #d2d6dc;">
        <?php if ($isHistorique): ?>
            <input type="hidden" name="mode" value="historique">
        <?php endif; ?>
        <button type="submit" class="btn btn-primary">Rechercher</button>
        <?php if (!empty($search)): ?>
            <a href="index.php?module=medecin&action=recherche<?php echo $isHistorique ? '&mode=historique' : ''; ?>" class="btn btn-secondary">Réinitialiser</a>
        <?php endif; ?>
    </form>
    <?php if (count($patients) > 0): ?>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID Patient</th>
                        <th>Nom</th>
                        <th>Prénom</th>
                        <th>Postnom</th>
                        <th>Dernière consultation</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($patients as $p): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($p['identifiant_unique']); ?></strong></td>
                        <td><?php echo htmlspecialchars($p['nom']); ?></td>
                        <td><?php echo htmlspecialchars($p['prenom']); ?></td>
                        <td><?php echo htmlspecialchars($p['postnom']); ?></td>
                        <td>
                            <?php
                            $statut = $p['statut'] ?? null;
                            $identifiant = $p['active_identifiant'] ?? '—';
                            $service = $p['service_actif'] ?? '—';
                            $isActive = in_array($statut, ['en_attente', 'en_cours']);
                            ?>
                            <?php if ($isActive): ?>
                                <span class="badge badge-info"><?php echo ucfirst($statut); ?></span>
                            <?php else: ?>
                                <span class="badge badge-secondary"><?php echo ucfirst($statut ?? 'Aucune'); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($isHistorique): ?>
                                <a href="index.php?module=medecin&action=historique&patient_id=<?php echo $p['id']; ?>" class="btn btn-sm btn-secondary">Historique</a>
                            <?php else: ?>
                                <?php if ($isActive): ?>
                                    <!-- Consultation active → accès direct -->
                                    <a href="index.php?module=medecin&action=consultation&consultation_id=<?php echo $p['active_consultation_id']; ?>&patient_id=<?php echo $p['id']; ?>" class="btn btn-sm btn-primary">Consulter <small>(<?php echo htmlspecialchars($service); ?>)</small></a>  
                                <?php else: ?>
                                    <span class="badge badge-secondary">Aucune consultation</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php elseif (!empty($search)): ?>
        <div class="alert alert-info">Aucun patient trouvé.</div>
    <?php else: ?>
        <div class="alert alert-info">Veuillez saisir un critère de recherche.</div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>