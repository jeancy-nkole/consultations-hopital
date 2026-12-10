<?php
require_once __DIR__ . '/../../includes/auth.php';
$required_role = 'medecin';
require_once __DIR__ . '/../../config/db.php';

$consultation_id = $_GET['consultation_id'] ?? 0;
if (!$consultation_id) {
    header('Location: index.php?module=medecin&action=recherche');
    exit;
}

// Récupérer le service du médecin
$stmt = $pdo->prepare("SELECT service FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$medecinService = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT c.id as consultation_id, c.date_consultation, c.identifiant_consultation, c.service,
                              p.id as patient_id, p.nom, p.prenom, p.identifiant_unique
                       FROM consultations c
                       JOIN patients p ON c.patient_id = p.id
                       WHERE c.id = ?");
$stmt->execute([$consultation_id]);
$info = $stmt->fetch();
if (!$info || ($medecinService && $info['service'] !== $medecinService)) {
    $_SESSION['flash'] = ['type' => 'danger', 'message' => "Accès refusé."];
    header('Location: index.php?module=medecin&action=recherche');
    exit;
}

$stmt = $pdo->prepare("SELECT e.*, r.valeur, r.unite, r.reference, r.commentaire, r.date_resultat 
                       FROM examens_prescrits e 
                       LEFT JOIN resultats_examens r ON e.id = r.examen_id 
                       WHERE e.consultation_id = ? 
                       ORDER BY FIELD(e.statut, 'en_attente', 'en_cours', 'realise'), e.id");
$stmt->execute([$consultation_id]);
$examens = $stmt->fetchAll();

// Vérifier s'il y a des examens externes
$hasExterne = false;
foreach ($examens as $e) {
    if ($e['type_examen'] === 'externe') {
        $hasExterne = true;
        break;
    }
}
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>
<style>
    .examen-card { background:#fff; border-radius:8px; box-shadow:0 2px 6px rgba(0,0,0,0.06); padding:20px; margin-bottom:20px; border-left:5px solid #d69e2e; }
    .examen-card h4 { margin:0 0 8px; color:#2c3e50; }
    .examen-card .statut { display:inline-block; padding:2px 10px; border-radius:20px; font-size:0.75rem; font-weight:600; }
    .no-print { display: inline; }
    #printFrame { width:0; height:0; border:0; }
    #printFrameExterne { width:0; height:0; border:0; }
    @media print { .no-print { display:none !important; } .examen-card { border:1px solid #000; box-shadow:none; } }
    .btn-print-externe { background:#f6ad55; color:white; }
    .btn-print-externe:hover { background:#ed8936; }
</style>
<div class="container" style="max-width:800px;">
    <div class="page-header">
        <h2><i class="fas fa-microscope"></i> Demandes d'examens</h2>
    </div>
    <div style="background:#fff; padding:15px; border-radius:8px; box-shadow:0 2px 6px rgba(0,0,0,0.06); margin-bottom:20px;">
        <strong>Patient :</strong> <?php echo htmlspecialchars($info['nom'] . ' ' . $info['prenom']); ?> (<?php echo $info['identifiant_unique']; ?>)<br>
        <strong>Consultation :</strong> <?php echo $info['identifiant_consultation']; ?> du <?php echo $info['date_consultation']; ?>
    </div>

    <?php if ($hasExterne): ?>
        <div style="margin-bottom:15px;">
            <form action="<?php echo BASE_URL; ?>print/examens_externes.php" method="post" target="printFrameExterne" style="display:inline;">
                <input type="hidden" name="consultation_id" value="<?php echo $consultation_id; ?>">
                <button type="submit" class="btn btn-print-externe btn-sm" onclick="setTimeout(function(){ document.getElementById('printFrameExterne').contentWindow.print(); }, 500);">🖨️ Imprimer les examens externes</button>
            </form>
            <iframe id="printFrameExterne" name="printFrameExterne"></iframe>
        </div>
    <?php endif; ?>

    <?php if (empty($examens)): ?>
        <div class="alert alert-info">Aucun examen prescrit pour cette consultation.</div>
    <?php else: ?>
        <?php foreach ($examens as $e): ?>
            <div class="examen-card">
                <h4><?php echo htmlspecialchars($e['libelle']); ?></h4>
                <div style="font-size:0.9rem; color:#718096;">
                    Type : <?php echo $e['type_examen']; ?>
                    <span class="statut badge badge-<?php echo $e['statut']==='realise'?'success':($e['statut']==='en_cours'?'info':'warning'); ?>"><?php echo $e['statut']; ?></span>
                </div>
                <?php if ($e['statut'] === 'realise' && !empty($e['valeur'])): ?>
                    <div style="margin-top:10px; background:#f8fafc; padding:10px; border-radius:4px;">
                        <strong>Résultat :</strong> <?php echo htmlspecialchars($e['valeur']); ?> <?php echo htmlspecialchars($e['unite'] ?? ''); ?><br>
                        <?php if (!empty($e['reference'])): ?><strong>Référence :</strong> <?php echo htmlspecialchars($e['reference']); ?><br><?php endif; ?>
                        <?php if (!empty($e['commentaire'])): ?><strong>Commentaire :</strong> <?php echo nl2br(htmlspecialchars($e['commentaire'])); ?><br><?php endif; ?>
                        <small>Résultat du <?php echo $e['date_resultat']; ?></small>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
    <div class="no-print" style="margin-top:20px;">
        <form method="post" action="<?php echo BASE_URL; ?>print/examens.php" target="printFrame">
            <input type="hidden" name="consultation_id" value="<?php echo $consultation_id; ?>">
            <button type="submit" class="btn btn-primary" onclick="setTimeout(function(){ document.getElementById('printFrame').contentWindow.print(); }, 500);">🖨️ Imprimer tous les examens</button>
            <a href="index.php?module=medecin&action=historique&patient_id=<?php echo $info['patient_id']; ?>" class="btn btn-secondary">Retour</a>
        </form>
        <iframe id="printFrame" name="printFrame"></iframe>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>