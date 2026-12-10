<?php

require_once __DIR__ . '/../../includes/auth.php';
$required_role = 'medecin';
require_once __DIR__ . '/../../config/db.php';

$patient_id = $_GET['patient_id'] ?? 0;
if (!$patient_id) {
    header('Location: index.php?module=medecin&action=recherche&mode=historique');
    exit;
}
// Récupération patient
$stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ? AND deleted_at IS NULL");
$stmt->execute([$patient_id]);
$patient = $stmt->fetch();
if (!$patient) {
    header('Location: index.php?module=medecin&action=recherche&mode=historique');
    exit;
}
// Récupération des consultations avec détails
$stmt = $pdo->prepare("SELECT c.id, c.date_consultation, c.identifiant_consultation, c.motif, c.statut, c.service,
                       cv.tension_arterielle, cv.pouls, cv.frequence_cardiaque, cv.temperature, cv.taille, cv.poids,
                       d.id as diag_id, d.intitule, d.contenu,
                       e.id as examen_id, e.libelle, e.type_examen, e.statut as examen_statut,
                       r.valeur, r.unite, r.reference, r.commentaire, r.date_resultat,
                       o.numero_ordonnance, o.medicament, o.posologie, o.duree, o.voie_administration, o.qsp, o.instructions as ord_instructions
                       FROM consultations c
                       LEFT JOIN constantes_vitales cv ON c.id = cv.consultation_id
                       LEFT JOIN diagnostics d ON c.id = d.consultation_id
                       LEFT JOIN examens_prescrits e ON c.id = e.consultation_id
                       LEFT JOIN resultats_examens r ON e.id = r.examen_id
                       LEFT JOIN ordonnances o ON c.id = o.consultation_id
                       WHERE c.patient_id = ?
                       ORDER BY c.date_consultation DESC, c.id DESC");
$stmt->execute([$patient_id]);
$rows = $stmt->fetchAll();
$consultations = [];
foreach ($rows as $row) {
    $cid = $row['id'];
    if (!isset($consultations[$cid])) {
        $consultations[$cid] = [
            'consultation' => [
                'id' => $row['id'],
                'date' => $row['date_consultation'],
                'identifiant' => $row['identifiant_consultation'],
                'motif' => $row['motif'],
                'statut' => $row['statut'],
                'service' => $row['service']
            ],
            'constantes' => [
                'tension' => $row['tension_arterielle'],
                'pouls' => $row['pouls'],
                'fc' => $row['frequence_cardiaque'],
                'temp' => $row['temperature'],
                'taille' => $row['taille'],
                'poids' => $row['poids']
            ],
            'diagnostics' => [],
            'examens' => [],
            'ordonnances' => []
        ];
    }
    if (!empty($row['diag_id'])) {
        $consultations[$cid]['diagnostics'][] = [
            'id' => $row['diag_id'],
            'intitule' => $row['intitule'],
            'contenu' => $row['contenu']
        ];
    }
    if (!empty($row['examen_id'])) {
        $consultations[$cid]['examens'][] = [
            'id' => $row['examen_id'],
            'libelle' => $row['libelle'],
            'type' => $row['type_examen'],
            'statut' => $row['examen_statut'],
            'resultat' => [
                'valeur' => $row['valeur'],
                'unite' => $row['unite'],
                'reference' => $row['reference'],
                'commentaire' => $row['commentaire'],
                'date' => $row['date_resultat']
            ]
        ];
    }
    if (!empty($row['numero_ordonnance'])) {
        $consultations[$cid]['ordonnances'][] = [
            'numero' => $row['numero_ordonnance'],
            'medicament' => $row['medicament'],
            'posologie' => $row['posologie'],
            'duree' => $row['duree'],
            'voie' => $row['voie_administration'],
            'qsp' => $row['qsp'],
            'instructions' => $row['ord_instructions']
        ];
    }
}
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>
<style>
    .history-wrapper { max-width:1000px; margin:20px auto; }
    .patient-header { background:#fff; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,0.08); padding:20px; margin-bottom:30px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; }
    .consultation-card { background:#fff; border-radius:8px; box-shadow:0 2px 6px rgba(0,0,0,0.06); padding:20px; margin-bottom:25px; border-left:4px solid #3182ce; }
    .consultation-card h4 { margin:0 0 5px; color:#2c3e50; }
    .consultation-card .meta { font-size:0.9rem; color:#718096; }
    .action-buttons { display:flex; gap:10px; flex-wrap:wrap; margin-top:15px; }
    .action-buttons .btn { margin-right:5px; }
    @media print { .no-print { display:none !important; } }
</style>
<div class="container history-wrapper">
    <div class="page-header">
        <h2><i class="fas fa-history"></i> Historique médical</h2>
    </div>
    <div class="patient-header">
        <div>
            <strong>Patient :</strong> <?php echo htmlspecialchars($patient['nom'] . ' ' . $patient['prenom']); ?><br>
            <span style="color:#718096;">ID : <?php echo htmlspecialchars($patient['identifiant_unique']); ?></span>
        </div>
        <a href="index.php?module=medecin&action=recherche&mode=historique" class="btn btn-secondary">Retour à la liste</a>
    </div>
    <?php if (empty($consultations)): ?>
        <div class="alert alert-info">Aucune consultation enregistrée pour ce patient.</div>
    <?php else: ?>
        <?php foreach ($consultations as $cid => $data): ?>
            <div class="consultation-card">
                <h4>Consultation du <?php echo $data['consultation']['date']; ?></h4>
                <div class="meta">
                    N° <?php echo $data['consultation']['identifiant']; ?> – Statut : <?php echo $data['consultation']['statut']; ?>
                    <br>Service : <?php echo htmlspecialchars($data['consultation']['service'] ?? '—'); ?>
                    <br>Motif : <?php echo htmlspecialchars($data['consultation']['motif']); ?>
                    <?php if (!empty($data['constantes']['tension'])): ?>
                        <br>Constantes : TA <?php echo $data['constantes']['tension']; ?>, Pouls <?php echo $data['constantes']['pouls'] ?? 'N/A'; ?>
                    <?php endif; ?>
                </div>
                <div class="action-buttons">
                    <a href="index.php?module=medecin&action=voir_diagnostics&consultation_id=<?php echo $cid; ?>" class="btn btn-sm btn-info">Voir diagnostics</a>
                    <a href="index.php?module=medecin&action=voir_ordonnances&consultation_id=<?php echo $cid; ?>" class="btn btn-sm btn-success">Voir ordonnances</a>
                    <a href="index.php?module=medecin&action=voir_examens&consultation_id=<?php echo $cid; ?>" class="btn btn-sm btn-warning">Voir demandes</a>
                    <a href="index.php?module=medecin&action=voir_resultats&consultation_id=<?php echo $cid; ?>" class="btn btn-sm btn-secondary">Voir résultats</a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>