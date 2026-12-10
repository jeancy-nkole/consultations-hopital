<?php
// print/ordonnances_consultation.php - Impression de toutes les ordonnances d'une consultation
// Appelé depuis modules/medecin/voir_ordonnances.php via iframe

// Inclusion du fichier d'authentification (vérifie que l'utilisateur est connecté)
require_once __DIR__ . '/../includes/auth.php';
// Inclusion de la connexion à la base de données (objet $pdo)
require_once __DIR__ . '/../config/db.php';

// Récupération de l'ID de la consultation (GET ou POST)
$consultation_id = $_GET['consultation_id'] ?? $_POST['consultation_id'] ?? 0;
if (!$consultation_id) {
    echo '<p style="text-align:center; padding:20px; font-weight:bold;">Aucune consultation spécifiée.</p>';
    exit;
}

// Récupération des informations de la consultation, du patient et du médecin
$stmt = $pdo->prepare("SELECT c.id as consultation_id, c.date_consultation, c.identifiant_consultation,
                              p.id as patient_id, p.nom, p.prenom, p.identifiant_unique,
                              u.nom as med_nom, u.prenom as med_prenom
                       FROM consultations c
                       JOIN patients p ON c.patient_id = p.id
                       LEFT JOIN users u ON c.user_medecin_id = u.id
                       WHERE c.id = ?");
$stmt->execute([$consultation_id]);
$info = $stmt->fetch();
if (!$info) {
    echo '<p style="text-align:center; padding:20px; font-weight:bold;">Consultation introuvable.</p>';
    exit;
}

// Récupération de toutes les ordonnances de la consultation
$stmt = $pdo->prepare("SELECT * FROM ordonnances WHERE consultation_id = ? ORDER BY numero_ordonnance, ligne_num");
$stmt->execute([$consultation_id]);
$rows = $stmt->fetchAll();

// Regroupement par numéro d'ordonnance pour l'affichage
$grouped = [];
foreach ($rows as $o) {
    $num = $o['numero_ordonnance'];
    if (!isset($grouped[$num])) {
        $grouped[$num] = [
            'numero' => $num,
            'date' => $o['date_ordonnance'],
            'instructions' => $o['instructions'],
            'lignes' => []
        ];
    }
    $grouped[$num]['lignes'][] = [
        'medicament' => $o['medicament'],
        'posologie' => $o['posologie'],
        'duree' => $o['duree'],
        'voie' => $o['voie_administration'],
        'qsp' => $o['qsp']
    ];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ordonnances – <?php echo APP_NAME; ?></title>
    <style>
        /* Styles pour l'impression des ordonnances d'une consultation */
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f5f5f5; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
        .print-container { max-width: 800px; width: 100%; background: white; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.15); overflow: hidden; position: relative; }
        .bg-svg { position:absolute; top:0; left:0; width:100%; height:100%; z-index:0; opacity:0.06; pointer-events:none; }
        .content { position:relative; z-index:1; padding: 40px; }
        .header { background: #92bb21b5; color: white; padding: 30px 40px; margin: -40px -40px 30px -40px; }
        .header h1 { font-size: 28px; }
        .header .sub { font-size: 14px; opacity:0.8; }
        .info { display:flex; justify-content:space-between; padding:15px; background:#f8f9fa; border-left:4px solid #1a237e; margin-bottom:20px; flex-wrap:wrap; }
        .ordonnance-card { border:1px solid #e8e8e8; border-radius:8px; padding:20px; margin-bottom:20px; background:#fafafa; border-left:5px solid #38a169; }
        .ordonnance-card h4 { color:#1a237e; margin:0 0 5px; }
        .ordonnance-card .meta { font-size:0.9rem; color:#718096; margin-bottom:10px; }
        .table-wrapper { overflow-x:auto; }
        table { width:100%; border-collapse:collapse; margin-top:10px; }
        th { background:#1a237e; color:white; padding:10px; text-align:left; }
        td { padding:8px 10px; border-bottom:1px solid #e8e8e8; }
        .footer { margin-top:30px; border-top:2px solid #e8e8e8; padding-top:20px; display:flex; justify-content:space-between; color:#888; font-size:12px; }
        .signature { margin-top:20px; text-align:right; font-size:0.9rem; border-top:1px dashed #ccc; padding-top:15px; }
        @media print { * { -webkit-print-color-adjust: exact !important; } body { background:white; } .header { background: #92bb21b5 !important; } th { background:#1a237e !important; } }
    </style>
</head>
<body>
    <div class="print-container">
        <!-- Décoration SVG -->
        <svg class="bg-svg" viewBox="0 0 100 100" preserveAspectRatio="none">
            <pattern id="p" x="0" y="0" width="20" height="20" patternUnits="userSpaceOnUse">
                <circle cx="10" cy="10" r="1.5" fill="#517e1a" opacity="0.5"/>
                <rect x="2" y="2" width="3" height="3" fill="#367149" opacity="0.3" rx="1"/>
            </pattern>
            <rect width="100%" height="100%" fill="url(#p)"/>
        </svg>
        <div class="content">
            <div class="header">
                <h1>ORDONNANCES</h1>
                <div class="sub">Hôpital Militaire de Kikwit</div>
            </div>
            <div class="info">
                <div>
                    <strong>Patient :</strong> <?php echo htmlspecialchars($info['nom'] . ' ' . $info['prenom']); ?><br>
                    <small>ID : <?php echo htmlspecialchars($info['identifiant_unique']); ?></small>
                </div>
                <div>
                    <strong>Consultation :</strong> <?php echo htmlspecialchars($info['identifiant_consultation']); ?><br>
                    <small>Date : <?php echo $info['date_consultation']; ?></small>
                </div>
            </div>
            <?php if (empty($grouped)): ?>
                <p style="text-align:center; color:#888;">Aucune ordonnance pour cette consultation.</p>
            <?php else: ?>
                <?php foreach ($grouped as $num => $ord): ?>
                    <div class="ordonnance-card">
                        <h4>Ordonnance N° <?php echo htmlspecialchars($ord['numero']); ?></h4>
                        <div class="meta">
                            <span>Date : <?php echo $ord['date']; ?></span>
                            <?php if (!empty($ord['instructions'])): ?>
                                <br><strong>Instructions :</strong> <?php echo htmlspecialchars($ord['instructions']); ?>
                            <?php endif; ?>
                        </div>
                        <div class="table-wrapper">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Médicament</th>
                                        <th>Posologie</th>
                                        <th>Durée</th>
                                        <th>Voie</th>
                                        <th>QSP</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($ord['lignes'] as $ligne): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($ligne['medicament']); ?></td>
                                        <td><?php echo htmlspecialchars($ligne['posologie']); ?></td>
                                        <td><?php echo htmlspecialchars($ligne['duree']); ?></td>
                                        <td><?php echo htmlspecialchars($ligne['voie']); ?></td>
                                        <td><?php echo htmlspecialchars($ligne['qsp']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <div class="signature">
                <strong>Médecin :</strong> <?php echo htmlspecialchars($info['med_nom'] . ' ' . $info['med_prenom']); ?>
            </div>
            <div class="footer">
                <span>Imprimé le <?php echo date('d/m/Y H:i'); ?></span>
                <span><?php echo APP_NAME; ?></span>
            </div>
        </div>
    </div>
</body>
</html>