<?php

// Inclusion du fichier d'authentification (vérifie que l'utilisateur est connecté et a le rôle 'laborantin')
require_once __DIR__ . '/../../includes/auth.php';
// Définition du rôle requis (laborantin)
$required_role = 'laborantin';
// Inclusion de la connexion à la base de données (objet $pdo)
require_once __DIR__ . '/../../config/db.php';

// Récupération des IDs des examens sélectionnés depuis le POST
$examen_ids = $_POST['examen_ids'] ?? [];
if (empty($examen_ids)) {
    // Si aucun examen sélectionné, on affiche un message simple (pas de redirection car c'est une iframe)
    echo '<p style="text-align:center; padding:20px; font-weight:bold;">Aucun examen sélectionné.</p>';
    exit;
}

// Sécurisation des IDs : conversion en entier
$ids = array_map('intval', $examen_ids);
// Création des placeholders pour la requête SQL (?,?,...)
$placeholders = implode(',', array_fill(0, count($ids), '?'));

// Récupération des détails des examens sélectionnés avec résultats et laborantin
$sql = "SELECT e.id, e.libelle, e.type_examen, e.statut,
               c.identifiant_consultation, c.date_consultation,
               p.identifiant_unique, p.nom, p.prenom, p.sexe, p.date_naissance,
               u.nom as med_nom, u.prenom as med_prenom,
               r.valeur, r.unite, r.reference, r.commentaire, r.date_resultat,
               lab.nom as lab_nom, lab.prenom as lab_prenom
        FROM examens_prescrits e
        JOIN consultations c ON e.consultation_id = c.id
        JOIN patients p ON c.patient_id = p.id
        LEFT JOIN users u ON c.user_medecin_id = u.id
        LEFT JOIN resultats_examens r ON e.id = r.examen_id
        LEFT JOIN users lab ON r.user_laborantin_id = lab.id
        WHERE e.id IN ($placeholders)";
$stmt = $pdo->prepare($sql);
$stmt->execute($ids);
$examens = $stmt->fetchAll();

if (empty($examens)) {
    echo '<p style="text-align:center; padding:20px; font-weight:bold;">Aucun examen valide trouvé.</p>';
    exit;
}

// On prend les infos du premier examen pour les en-têtes
$consultation = $examens[0];

// Affichage pour impression (sans en-têtes HTML de la page mère)
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Demandes d'examens sélectionnées</title>
    <style>
        /* Styles pour l'impression */
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f5f5f5; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
        .print-container { max-width: 800px; width: 100%; background: white; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.15); overflow: hidden; position: relative; }
        .content { padding: 40px; }
        .header { background: linear-gradient(135deg, #627e1ad6, #65ab39); color: white; padding: 30px 40px; margin: -40px -40px 30px -40px; }
        .header h1 { font-size: 28px; }
        .header .sub { font-size: 14px; opacity:0.8; }
        .info { display:flex; justify-content:space-between; padding:15px; background:#f8f9fa; border-left:4px solid #1a237e; margin-bottom:20px; flex-wrap:wrap; }
        .table-wrapper { overflow-x:auto; }
        table { width:100%; border-collapse:collapse; margin-top:10px; }
        th { background:#1a237e; color:white; padding:10px; text-align:left; }
        td { padding:8px 10px; border-bottom:1px solid #e8e8e8; vertical-align:top; }
        .resultat-cell { font-size:0.9em; color:#333; }
        .resultat-cell .val { font-weight:bold; }
        .resultat-cell .ref { color:#666; font-size:0.85em; }
        .resultat-cell .comm { font-style:italic; color:#555; }
        .signature { margin-top:30px; border-top:2px solid #e8e8e8; padding-top:20px; display:flex; justify-content:flex-end; }
        .signature .lab { font-weight:bold; }
        .footer { margin-top:20px; display:flex; justify-content:space-between; color:#888; font-size:12px; }
        @media print { * { -webkit-print-color-adjust: exact !important; } body { background:white; } .header { background: linear-gradient(135deg, #1a237e, #3949ab) !important; } th { background:#1a237e !important; } }
    </style>
</head>
<body>
    <div class="print-container">
        <div class="content">
            <div class="header">
                <h1>DEMANDES D'EXAMENS</h1>
                <div class="sub">Hôpital Militaire de Kikwit</div>
            </div>
            <!-- Informations du patient, médecin, consultation -->
            <div class="info">
                <div>
                    <strong>Patient :</strong> <?php echo htmlspecialchars($consultation['nom'] . ' ' . $consultation['prenom']); ?><br>
                    <small>ID : <?php echo htmlspecialchars($consultation['identifiant_unique']); ?></small>
                </div>
                <div>
                    <strong>Médecin :</strong> <?php echo htmlspecialchars($consultation['med_nom'] . ' ' . $consultation['med_prenom']); ?><br>
                    <small>Date : <?php echo $consultation['date_consultation']; ?></small>
                </div>
                <div>
                    <strong>N° Consultation :</strong> <?php echo htmlspecialchars($consultation['identifiant_consultation']); ?>
                </div>
            </div>
            <!-- Tableau des examens -->
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th style="width:40%;">Examen</th>
                            <th style="width:15%;">Statut</th>
                            <th style="width:45%;">Résultat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($examens as $e): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($e['libelle']); ?></strong></td>
                            <td><?php echo $e['statut']; ?></td>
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
            <!-- Signature du laborantin -->
            <div class="signature">
                <div>
                    <span class="lab">Laborantin :</span>
                    <?php 
                    // On cherche le laborantin qui a saisi au moins un résultat parmi les examens sélectionnés
                    $labo = '';
                    foreach ($examens as $e) {
                        if (!empty($e['lab_nom']) && !empty($e['lab_prenom'])) {
                            $labo = $e['lab_nom'] . ' ' . $e['lab_prenom'];
                            break;
                        }
                    }
                    if ($labo) {
                        echo htmlspecialchars($labo);
                    } else {
                        echo '<em>Non renseigné</em>';
                    }
                    ?>
                </div>
            </div>
            <!-- Pied de page -->
            <div class="footer">
                <span>Imprimé le <?php echo date('d/m/Y H:i'); ?></span>
                <span><?php echo APP_NAME; ?></span>
            </div>
        </div>
    </div>
</body>
</html>