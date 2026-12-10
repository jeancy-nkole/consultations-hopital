<?php
require_once __DIR__ . '/../../includes/auth.php';
$required_role = 'infirmier';
require_once __DIR__ . '/../../config/db.php';
$stmt = $pdo->query("SELECT c.id, c.identifiant_consultation, c.service, p.identifiant_unique, p.nom, p.prenom, c.date_consultation, c.statut FROM consultations c JOIN patients p ON c.patient_id = p.id WHERE c.statut = 'en_attente' ORDER BY c.date_consultation DESC");
$pre_fiches = $stmt->fetchAll();
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>
<div class="container">
    <div class="page-header"><h2><i class="fas fa-list-alt"></i> Pré‑fiches en attente</h2></div>
    <div class="table-wrapper">
        <table class="table">
            <thead><tr><th>N° Consultation</th><th>Patient</th><th>Service</th><th>Date</th><th>Statut</th></tr></thead>
            <tbody>
                <?php foreach($pre_fiches as $row): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['identifiant_consultation']); ?></td>
                    <td><?php echo htmlspecialchars($row['nom'].' '.$row['prenom']); ?></td>
                    <td><?php echo htmlspecialchars($row['service'] ?? '—'); ?></td>
                    <td><?php echo $row['date_consultation']; ?></td>
                    <td><span class="badge badge-warning"><?php echo $row['statut']; ?></span></td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($pre_fiches)): ?><tr><td colspan="5" style="text-align:center;padding:20px;">Aucune pré‑fiche en attente.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>