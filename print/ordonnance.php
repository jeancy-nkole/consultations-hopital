<?php
// Inclusion de la connexion à la base de données (objet $pdo)
require_once __DIR__ . '/../config/db.php';
// Récupération du numéro d'ordonnance depuis l'URL
$numero = $_GET['numero'] ?? '';
if (!$numero) die('Numéro d\'ordonnance manquant.');

// Récupération des informations de l'ordonnance, du patient, de la consultation et du médecin
$stmt = $pdo->prepare("SELECT o.*, p.nom as patient_nom, p.prenom as patient_prenom, p.identifiant_unique,
                              c.identifiant_consultation, c.date_consultation,
                              u.nom as med_nom, u.prenom as med_prenom
                       FROM ordonnances o
                       JOIN consultations c ON o.consultation_id = c.id
                       JOIN patients p ON c.patient_id = p.id
                       LEFT JOIN users u ON o.user_medecin_id = u.id
                       WHERE o.numero_ordonnance = ?
                       ORDER BY o.ligne_num");
$stmt->execute([$numero]);
$rows = $stmt->fetchAll();
if (!$rows) die('Ordonnance introuvable.');
$first = $rows[0];
$lignes = $rows;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ordonnance – <?php echo APP_NAME; ?></title>
    <style>
        /* Styles pour l'impression d'une ordonnance */
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f5f5f5; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
        .print-container { max-width: 700px; width: 100%; background: white; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.15); overflow: hidden; position: relative; }
        .bg-svg { position:absolute; top:0; left:0; width:100%; height:100%; z-index:0; opacity:0.06; pointer-events:none; }
        .content { position:relative; z-index:1; padding: 40px; }
        .header { background: #92bb21b5; color: white; padding: 30px 40px; margin: -40px -40px 30px -40px; }
        .header h1 { font-size: 28px; }
        .header .sub { font-size: 14px; opacity:0.8; }
        .info { display:flex; justify-content:space-between; padding:15px; background:#f8f9fa; border-left:4px solid #1a237e; margin-bottom:20px; flex-wrap:wrap; }
        .table-wrapper { overflow-x:auto; }
        table { width:100%; border-collapse:collapse; font-size:14px; }
        th { background:#1a237e; color:white; padding:10px; text-align:left; }
        td { padding:8px 10px; border-bottom:1px solid #e8e8e8; }
        .footer { margin-top:30px; border-top:2px solid #e8e8e8; padding-top:20px; display:flex; justify-content:space-between; color:#888; font-size:12px; }
        @media print { * { -webkit-print-color-adjust: exact !important; } body { background:white; } .header { background: #92bb21b5 !important; } th { background:#1a237e !important; } }
    </style>
</head>
<body>
    <div class="print-container">
        <!-- Décoration SVG -->
        <svg class="bg-svg" viewBox="0 0 100 100" preserveAspectRatio="none">
            <pattern id="p" x="0" y="0" width="20" height="20" patternUnits="userSpaceOnUse">
                <circle cx="10" cy="10" r="1.5" fill="#517e1a89" opacity="0.5"/>
                <rect x="2" y="2" width="3" height="3" fill="#7e671ac9" opacity="0.3" rx="1"/>
            </pattern>
            <rect width="100%" height="100%" fill="url(#p)"/>
        </svg>
        <div class="content">
            <div class="header">
                <h1>ORDONNANCE</h1>
                <div class="sub">Hôpital Militaire de Kikwit</div>
            </div>
            <div class="info">
                <div>
                    <strong>Patient :</strong> <?php echo htmlspecialchars($first['patient_nom'] . ' ' . $first['patient_prenom']); ?><br>
                    <small>ID : <?php echo htmlspecialchars($first['identifiant_unique']); ?></small>
                </div>
                <div>
                    <strong>Médecin :</strong> <?php echo htmlspecialchars($first['med_nom'] . ' ' . $first['med_prenom']); ?><br>
                    <small>Date : <?php echo (new DateTime($first['date_ordonnance']))->format('d/m/Y'); ?></small>
                </div>
                <div>
                    <strong>N° Consultation :</strong> <?php echo htmlspecialchars($first['identifiant_consultation']); ?>
                </div>
            </div>
            <!-- Instructions générales -->
            <?php if (!empty($first['instructions'])): ?>
                <div style="margin-bottom:20px; padding:10px; background:#f8f9fa; border-left:4px solid #4caf50;">
                    <strong>Instructions :</strong> <?php echo nl2br(htmlspecialchars($first['instructions'])); ?>
                </div>
            <?php endif; ?>
            <!-- Tableau des médicaments -->
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr><th>Médicament</th><th>Posologie</th><th>Durée</th><th>Voie</th><th>QSP</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lignes as $l): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($l['medicament']); ?></td>
                            <td><?php echo htmlspecialchars($l['posologie']); ?></td>
                            <td><?php echo htmlspecialchars($l['duree']); ?></td>
                            <td><?php echo htmlspecialchars($l['voie_administration']); ?></td>
                            <td><?php echo htmlspecialchars($l['qsp']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="footer">
                <span>Imprimé le <?php echo date('d/m/Y H:i'); ?></span>
                <span><?php echo APP_NAME; ?></span>
            </div>
        </div>
    </div>
</body>
</html>