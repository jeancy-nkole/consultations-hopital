<?php
require_once __DIR__ . '/../config/db.php';
$examen_id = $_GET['examen_id'] ?? 0;
if (!$examen_id) die('Examen manquant.');
$stmt = $pdo->prepare("SELECT e.id as examen_id, e.libelle,
                              r.valeur, r.unite, r.reference, r.commentaire, r.date_resultat,
                              c.id as consultation_id, c.identifiant_consultation, c.date_consultation,
                              p.id as patient_id, p.identifiant_unique, p.nom, p.prenom, p.date_naissance, p.sexe,
                              u.nom as med_nom, u.prenom as med_prenom,
                              lab.nom as lab_nom, lab.prenom as lab_prenom
                       FROM examens_prescrits e
                       JOIN consultations c ON e.consultation_id = c.id
                       JOIN patients p ON c.patient_id = p.id
                       LEFT JOIN resultats_examens r ON e.id = r.examen_id
                       LEFT JOIN users u ON c.user_medecin_id = u.id
                       LEFT JOIN users lab ON r.user_laborantin_id = lab.id
                       WHERE e.id = ?");
$stmt->execute([$examen_id]);
$row = $stmt->fetch();
if (!$row || $row['statut'] !== 'realise') die('Résultat introuvable.');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Résultat d’examen – <?php echo APP_NAME; ?></title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f5f5f5; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
        .print-container { max-width: 700px; width: 100%; background: white; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.15); overflow: hidden; position: relative; }
        .bg-svg { position:absolute; top:0; left:0; width:100%; height:100%; z-index:0; opacity:0.06; pointer-events:none; }
        .content { position:relative; z-index:1; padding: 40px; }
        .header { background: linear-gradient(135deg, #92bb21b5, #429d3b96); color: white; padding: 30px 40px; margin: -40px -40px 30px -40px; }
        .header h1 { font-size: 28px; }
        .header .sub { font-size: 14px; opacity:0.8; }
        .info { display:flex; justify-content:space-between; padding:15px; background:#f8f9fa; border-left:4px solid #1a237e; margin-bottom:20px; flex-wrap:wrap; }
        .result-card { border:1px solid #e8e8e8; padding:20px; border-radius:8px; background:#fafafa; }
        .result-card p { margin:5px 0; }
        .footer { margin-top:30px; border-top:2px solid #e8e8e8; padding-top:20px; display:flex; justify-content:space-between; color:#888; font-size:12px; }
        @media print { * { -webkit-print-color-adjust: exact !important; } body { background:white; } .header { background: linear-gradient(135deg, #1a237e, #3949ab) !important; } }
    </style>
</head>
<body>
    <div class="print-container">
        <svg class="bg-svg" viewBox="0 0 100 100" preserveAspectRatio="none">
            <pattern id="p" x="0" y="0" width="20" height="20" patternUnits="userSpaceOnUse">
                <circle cx="10" cy="10" r="1.5" fill="#92bb21b5" opacity="0.5"/>
                <rect x="2" y="2" width="3" height="3" fill="#21bbacb5" opacity="0.3" rx="1"/>
            </pattern>
            <rect width="100%" height="100%" fill="url(#p)"/>
        </svg>
        <div class="content">
            <div class="header">
                <h1>RÉSULTAT D’EXAMEN</h1>
                <div class="sub">Hôpital Militaire de Kikwit</div>
            </div>
            <div class="info">
                <div>
                    <strong>Patient :</strong> <?php echo htmlspecialchars($row['nom'] . ' ' . $row['prenom']); ?><br>
                    <small>ID : <?php echo htmlspecialchars($row['identifiant_unique']); ?></small>
                </div>
                <div>
                    <strong>Médecin :</strong> <?php echo htmlspecialchars($row['med_nom'] . ' ' . $row['med_prenom']); ?><br>
                    <small>Date : <?php echo $row['date_consultation']; ?></small>
                </div>
                <div>
                    <strong>N° Consultation :</strong> <?php echo htmlspecialchars($row['identifiant_consultation']); ?>
                </div>
            </div>
            <div class="result-card">
                <p><strong>Examen :</strong> <?php echo htmlspecialchars($row['libelle']); ?></p>
                <p><strong>Valeur :</strong> <?php echo htmlspecialchars($row['valeur']); ?> <?php echo htmlspecialchars($row['unite'] ?? ''); ?></p>
                <?php if (!empty($row['reference'])): ?><p><strong>Référence :</strong> <?php echo htmlspecialchars($row['reference']); ?></p><?php endif; ?>
                <?php if (!empty($row['commentaire'])): ?><p><strong>Commentaire :</strong> <?php echo nl2br(htmlspecialchars($row['commentaire'])); ?></p><?php endif; ?>
                <p><strong>Laborantin :</strong> <?php echo htmlspecialchars($row['lab_nom'] . ' ' . $row['lab_prenom']); ?></p>
                <p><small>Résultat du <?php echo $row['date_resultat']; ?></small></p>
            </div>
            <div class="footer">
                <span>Imprimé le <?php echo date('d/m/Y H:i'); ?></span>
                <span><?php echo APP_NAME; ?></span>
            </div>
        </div>
    </div>
</body>
</html>