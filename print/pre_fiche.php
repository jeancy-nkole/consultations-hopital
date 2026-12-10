<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

$patient_id = (int)($_GET['patient_id'] ?? 0);
if (!$patient_id) die('Patient manquant.');

$stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ? AND deleted_at IS NULL");
$stmt->execute([$patient_id]);
$patient = $stmt->fetch();
if (!$patient) die('Patient introuvable.');

// Correction: ORDER BY id DESC pour prendre la plus récente en_attente
$stmt = $pdo->prepare("SELECT motif, identifiant_consultation, date_consultation, statut 
                       FROM consultations 
                       WHERE patient_id = ? AND statut IN ('en_attente','en_cours') 
                       ORDER BY id DESC LIMIT 1");
$stmt->execute([$patient_id]);
$cons = $stmt->fetch();

// Fallback: si aucune active, prendre la dernière toute statut
if (!$cons) {
    $stmt = $pdo->prepare("SELECT motif, identifiant_consultation, date_consultation, statut FROM consultations WHERE patient_id = ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$patient_id]);
    $cons = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Pré‑fiche – <?php echo APP_NAME; ?></title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f5f5f5; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
        .print-container { max-width: 700px; width: 100%; background: white; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.15); overflow: hidden; position: relative; }
        .bg-svg { position:absolute; top:0; left:0; width:100%; height:100%; z-index:0; opacity:0.06; pointer-events:none; }
        .content { position:relative; z-index:1; padding: 40px; }
        .header { background: linear-gradient(135deg, #61a303eb, #8dab39); color: white; padding: 30px 40px; margin: -40px -40px 30px -40px; }
        .header h1 { font-size: 28px; }
        .header .sub { font-size: 14px; opacity:0.8; }
        .info { display:flex; justify-content:space-between; padding:15px; background:#f8f9fa; border-left:4px solid #1a7e38c0; margin-bottom:20px; flex-wrap:wrap; }
        .patient-grid { display:grid; grid-template-columns:1fr 1fr; gap:10px; border:1px solid #e8e8e8; padding:15px; border-radius:8px; background:#fafafa; }
        .patient-grid .item { padding:4px 0; }
        .motif { margin-top:20px; padding:15px; background:#f8f9fa; border-radius:8px; border-left:4px solid #4caf50; }
        .footer { margin-top:30px; border-top:2px solid #e8e8e8; padding-top:20px; display:flex; justify-content:space-between; color:#888; font-size:12px; }
        @media print { * { -webkit-print-color-adjust: exact !important; } body { background:white; } .header { background: linear-gradient(135deg, #1a237e, #3949ab) !important; } }
    </style>
</head>
<body>
    <div class="print-container">
        <svg class="bg-svg" viewBox="0 0 100 100" preserveAspectRatio="none">
            <pattern id="p" x="0" y="0" width="20" height="20" patternUnits="userSpaceOnUse">
                <circle cx="10" cy="10" r="1.5" fill="#92bb21b5" opacity="0.5"/>
                <rect x="2" y="2" width="3" height="3" fill="#57bb21e4" opacity="0.3" rx="1"/>
            </pattern>
            <rect width="100%" height="100%" fill="url(#p)"/>
        </svg>
        <div class="content">
            <div class="header">
                <h1>PRÉ‑FICHE DE CONSULTATION</h1>
                <div class="sub">Hôpital Militaire de Kikwit – <?php echo htmlspecialchars($cons['identifiant_consultation'] ?? ''); ?> – <?php echo htmlspecialchars($cons['statut'] ?? ''); ?></div>
            </div>
            <div class="info">
                <div>
                    <strong>ID Patient :</strong> <?php echo htmlspecialchars($patient['identifiant_unique']); ?><br>
                    <strong>Date :</strong> <?php echo date('d/m/Y'); ?>
                </div>
                <div>
                    <strong>Type :</strong> <?php echo htmlspecialchars($patient['type_patient']); ?><br>
                    <strong>N° Consultation :</strong> <?php echo htmlspecialchars($cons['identifiant_consultation'] ?? '—'); ?>
                </div>
            </div>
            <div class="patient-grid">
                <div class="item"><strong>Nom :</strong> <?php echo htmlspecialchars($patient['nom']); ?></div>
                <div class="item"><strong>Prénom :</strong> <?php echo htmlspecialchars($patient['prenom']); ?></div>
                <div class="item"><strong>Postnom :</strong> <?php echo htmlspecialchars($patient['postnom']); ?></div>
                <div class="item"><strong>Sexe :</strong> <?php echo htmlspecialchars($patient['sexe']); ?></div>
                <div class="item"><strong>Date naissance :</strong> <?php echo htmlspecialchars($patient['date_naissance']); ?></div>
                <?php if ($patient['type_patient'] === 'AD'): ?>
                    <div class="item"><strong>Unité :</strong> <?php echo htmlspecialchars($patient['unite'] ?? '—'); ?></div>
                    <div class="item"><strong>Grade :</strong> <?php echo htmlspecialchars($patient['grade'] ?? '—'); ?></div>
                    <div class="item"><strong>Matricule :</strong> <?php echo htmlspecialchars($patient['matricule'] ?? '—'); ?></div>
                <?php endif; ?>
            </div>
            <?php if ($cons && !empty($cons['motif'])): ?>
                <div class="motif">
                    <strong>Motif :</strong> <?php echo nl2br(htmlspecialchars($cons['motif'])); ?>
                </div>
            <?php endif; ?>
            <div class="footer">
                <span>Imprimé le <?php echo date('d/m/Y H:i'); ?></span>
                <span><?php echo APP_NAME; ?></span>
            </div>
        </div>
    </div>
    <script>window.print();</script>
</body>
</html>
