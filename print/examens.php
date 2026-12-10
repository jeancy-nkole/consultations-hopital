<?php
// print/examens.php - Impression des examens prescrits d'une consultation
// Appelé depuis modules/medecin/voir_examens.php via iframe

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

// Récupération des examens prescrits avec leurs résultats éventuels
$stmt = $pdo->prepare("SELECT e.*, r.valeur, r.unite, r.reference, r.commentaire, r.date_resultat
                       FROM examens_prescrits e
                       LEFT JOIN resultats_examens r ON e.id = r.examen_id
                       WHERE e.consultation_id = ?
                       ORDER BY FIELD(e.statut, 'en_attente', 'en_cours', 'realise'), e.id");
$stmt->execute([$consultation_id]);
$examens = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Demandes d'examens – <?php echo APP_NAME; ?></title>
    <style>
        /* Styles pour l'impression des examens */
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f5f5f5; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
        .print-container { max-width: 800px; width: 100%; background: white; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.15); overflow: hidden; position: relative; }
        .bg-svg { position:absolute; top:0; left:0; width:100%; height:100%; z-index:0; opacity:0.06; pointer-events:none; }
        .content { position:relative; z-index:1; padding: 40px; }
        .header { background: #92bb21b5; color: white; padding: 30px 40px; margin: -40px -40px 30px -40px; }
        .header h1 { font-size: 28px; }
        .header .sub { font-size: 14px; opacity:0.8; }
        .info { display:flex; justify-content:space-between; padding:15px; background:#f8f9fa; border-left:4px solid #1a237e; margin-bottom:20px; flex-wrap:wrap; }
        .table-wrapper { overflow-x:auto; }
        table { width:100%; border-collapse:collapse; margin-top:10px; }
        th { background:#1a237e; color:white; padding:10px; text-align:left; }
        td { padding:8px 10px; border-bottom:1px solid #e8e8e8; vertical-align:top; }
        .statut-badge { display:inline-block; padding:2px 10px; border-radius:20px; font-size:0.75rem; font-weight:600; }
        .statut-badge.en_attente { background:#fefcbf; color:#975a16; }
        .statut-badge.en_cours { background:#bee3f8; color:#2a4365; }
        .statut-badge.realise { background:#c6f6d5; color:#22543d; }
        .resultat-cell { font-size:0.9em; color:#333; }
        .resultat-cell .val { font-weight:bold; }
        .resultat-cell .ref { color:#666; font-size:0.85em; }
        .resultat-cell .comm { font-style:italic; color:#555; }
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
                <circle cx="10" cy="10" r="1.5" fill="#471a7ed7" opacity="0.5"/>
                <rect x="2" y="2" width="3" height="3" fill="#5d7e1ad6" opacity="0.3" rx="1"/>
            </pattern>
            <rect width="100%" height="100%" fill="url(#p)"/>
        </svg>
        <div class="content">
            <div class="header">
                <h1>DEMANDES D'EXAMENS</h1>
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
            <?php if (empty($examens)): ?>
                <p style="text-align:center; color:#888;">Aucun examen prescrit pour cette consultation.</p>
            <?php else: ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th style="width:40%;">Examen</th>
                                <th style="width:15%;">Type</th>
                                <th style="width:15%;">Statut</th>
                                <th style="width:30%;">Résultat</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($examens as $e): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($e['libelle']); ?></strong></td>
                                <td><?php echo $e['type_examen']; ?></td>
                                <td><span class="statut-badge <?php echo $e['statut']; ?>"><?php echo $e['statut']; ?></span></td>
                                <td class="resultat-cell">
                                    <?php if ($e['statut'] === 'realise' && !empty($e['valeur'])): ?>
                                        <span class="val"><?php echo htmlspecialchars($e['valeur']); ?></span>
                                        <?php if (!empty($e['unite'])): ?> <?php echo htmlspecialchars($e['unite']); ?><?php endif; ?>
                                        <?php if (!empty($e['reference'])): ?><br><span class="ref">Réf : <?php echo htmlspecialchars($e['reference']); ?></span><?php endif; ?>
                                        <?php if (!empty($e['commentaire'])): ?><br><span class="comm"><?php echo nl2br(htmlspecialchars($e['commentaire'])); ?></span><?php endif; ?>
                                        <?php if (!empty($e['date_resultat'])): ?><br><small>Le <?php echo $e['date_resultat']; ?></small><?php endif; ?>
                                    <?php else: ?>
                                        <em>Non encore réalisé</em>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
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