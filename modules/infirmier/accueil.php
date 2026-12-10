<?php

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");

$required_role = 'infirmier';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';

$search = trim($_GET['search'] ?? '');
$patients = [];
$sql = "SELECT p.id, p.identifiant_unique, p.nom, p.postnom, p.prenom,
        (SELECT c.statut 
         FROM consultations c
         WHERE c.patient_id = p.id 
           AND c.statut IN ('en_attente','en_cours')
         ORDER BY c.id DESC
         LIMIT 1) as statut,
        (SELECT c.id
         FROM consultations c
         WHERE c.patient_id = p.id 
           AND c.statut IN ('en_attente','en_cours')
         ORDER BY c.id DESC
         LIMIT 1) as active_consultation_id,
        (SELECT c.service
         FROM consultations c
         WHERE c.patient_id = p.id 
           AND c.statut IN ('en_attente','en_cours')
         ORDER BY c.id DESC
         LIMIT 1) as service
        FROM patients p WHERE p.deleted_at IS NULL";
$params = [];
if (!empty($search)) {
    $sql .= " AND (p.identifiant_unique LIKE ? OR p.nom LIKE ? OR p.prenom LIKE ?)";
    $term = "%$search%";
    $params = [$term, $term, $term];
}
$sql .= " ORDER BY p.created_at DESC LIMIT 50";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$patients = $stmt->fetchAll();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>
<div class="container">
    <div class="page-header">
        <h2><i class="fas fa-user-plus"></i> Accueil du patient</h2>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?php echo htmlspecialchars($flash['type']); ?>"><?php echo htmlspecialchars($flash['message']); ?></div>
    <?php endif; ?>

    <form method="get" style="display:flex; gap:10px; margin-bottom:20px;">
        <input type="hidden" name="module" value="infirmier">
        <input type="hidden" name="action" value="accueil">
        <input type="text" name="search" placeholder="ID, nom ou prénom" value="<?php echo htmlspecialchars($search); ?>" style="flex:1; padding:10px; border-radius:var(--radius); border:1px solid #d2d6dc;">
        <button type="submit" class="btn btn-primary">Rechercher</button>
        <a href="index.php?module=infirmier&action=nouveau_patient" class="btn btn-success"><i class="fas fa-plus"></i> Nouveau</a>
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
                        <th>Service</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($patients as $p): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($p['identifiant_unique']); ?></td>
                        <td><?php echo htmlspecialchars($p['nom']); ?></td>
                        <td><?php echo htmlspecialchars($p['prenom']); ?></td>
                        <td><?php echo htmlspecialchars($p['postnom']); ?></td>
                        <td><?php echo htmlspecialchars($p['service'] ?? '—'); ?></td>
                        <td>
                            <?php
                            $statut = $p['statut'] ?? null;
                            if ($statut === 'en_attente') echo '<span class="badge badge-warning">En attente</span>';
                            elseif ($statut === 'en_cours') echo '<span class="badge badge-info">En cours</span>';
                            else echo '<span class="badge badge-secondary">—</span>';
                            ?>
                        </td>
                        <td>
                            <?php
                            $canCreatePreFiche = empty($p['active_consultation_id']);
                            ?>
                            <?php if ($canCreatePreFiche): ?>
                                <a href="index.php?module=infirmier&action=pre_fiche&patient_id=<?php echo $p['id']; ?>" class="btn btn-sm btn-info">Pré‑fiche</a>
                            <?php else: ?>
                                <span class="badge badge-secondary" style="cursor:not-allowed; background:#ccc;" title="Consultation <?php echo $p['active_consultation_id']; ?> active">Consultation en cours</span>
                                <a href="index.php?module=infirmier&action=pre_fiche&patient_id=<?php echo $p['id']; ?>&view=1" class="btn btn-sm btn-outline-secondary">Voir</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php elseif (!empty($search)): ?>
        <div class="alert alert-info">Aucun patient trouvé pour cette recherche.</div>
    <?php else: ?>
        <div class="alert alert-info">Aucun patient enregistré. Cliquez sur <strong>Nouveau</strong> pour en créer un.</div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>