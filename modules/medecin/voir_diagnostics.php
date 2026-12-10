<?php
// Inclusion du fichier d'authentification (vérifie l'utilisateur et le rôle)
require_once __DIR__ . '/../../includes/auth.php';
// Définition du rôle requis (médecin)
$required_role = 'medecin';
// Inclusion de la connexion à la base de données (objet $pdo)
require_once __DIR__ . '/../../config/db.php';

// Récupération de l'ID de la consultation depuis l'URL
$consultation_id = $_GET['consultation_id'] ?? 0;
if (!$consultation_id) {
    header('Location: index.php?module=medecin&action=recherche');
    exit;
}
// Récupération des informations de la consultation et du patient
$stmt = $pdo->prepare("SELECT c.id as consultation_id, c.date_consultation, c.identifiant_consultation, 
                              p.id as patient_id, p.nom, p.prenom, p.identifiant_unique 
                       FROM consultations c 
                       JOIN patients p ON c.patient_id = p.id 
                       WHERE c.id = ?");
$stmt->execute([$consultation_id]);
$info = $stmt->fetch();
if (!$info) {
    header('Location: index.php?module=medecin&action=recherche');
    exit;
}
// Récupération des diagnostics de cette consultation
$stmt = $pdo->prepare("SELECT * FROM diagnostics WHERE consultation_id = ? ORDER BY id");
$stmt->execute([$consultation_id]);
$diagnostics = $stmt->fetchAll();
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>
<style>
    /* Styles CSS pour la page de visualisation des diagnostics */
    .diagnostic-card { background:#fff; border-radius:8px; box-shadow:0 2px 6px rgba(0,0,0,0.06); padding:20px; margin-bottom:20px; border-left:5px solid #3182ce; }
    .diagnostic-card h4 { margin:0 0 8px; color:#2c3e50; }
    .diagnostic-card .content { background:#f8fafc; padding:12px; border-radius:4px; margin:10px 0; }
    .no-print { display: inline; }
    #printFrame { width:0; height:0; border:0; }
    @media print { .no-print { display:none !important; } .diagnostic-card { border:1px solid #000; box-shadow:none; } }
</style>
<div class="container" style="max-width:800px;">
    <div class="page-header">
        <h2><i class="fas fa-stethoscope"></i> Diagnostics</h2>
    </div>
    <!-- En-tête avec les informations du patient et de la consultation -->
    <div style="background:#fff; padding:15px; border-radius:8px; box-shadow:0 2px 6px rgba(0,0,0,0.06); margin-bottom:20px;">
        <strong>Patient :</strong> <?php echo htmlspecialchars($info['nom'] . ' ' . $info['prenom']); ?> (<?php echo $info['identifiant_unique']; ?>)<br>
        <strong>Consultation :</strong> <?php echo $info['identifiant_consultation']; ?> du <?php echo $info['date_consultation']; ?>
    </div>
    <?php if (empty($diagnostics)): ?>
        <div class="alert alert-info">Aucun diagnostic pour cette consultation.</div>
    <?php else: ?>
        <!-- Affichage de chaque diagnostic -->
        <?php foreach ($diagnostics as $d): ?>
            <div class="diagnostic-card">
                <h4><?php echo htmlspecialchars($d['intitule']); ?></h4>
                <div class="content"><?php echo nl2br(htmlspecialchars($d['contenu'])); ?></div>
                <div style="font-size:0.8rem; color:#718096;">Enregistré le <?php echo $d['created_at']; ?></div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
    <div class="no-print" style="margin-top:20px;">
        <!-- Formulaire pour imprimer les diagnostics via iframe -->
        <form method="post" action="<?php echo BASE_URL; ?>print/diagnostics.php" target="printFrame">
            <input type="hidden" name="consultation_id" value="<?php echo $consultation_id; ?>">
            <button type="submit" class="btn btn-primary" onclick="setTimeout(function(){ document.getElementById('printFrame').contentWindow.print(); }, 500);">🖨️ Imprimer</button>
            <a href="index.php?module=medecin&action=historique&patient_id=<?php echo $info['patient_id']; ?>" class="btn btn-secondary">Retour</a>
        </form>
        <iframe id="printFrame" name="printFrame"></iframe>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>