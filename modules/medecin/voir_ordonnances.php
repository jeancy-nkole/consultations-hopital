<?php
// Inclusion du fichier d'authentification (vérifie l'utilisateur et le rôle)
require_once __DIR__ . '/../../includes/auth.php';
// Définition du rôle requis (médecin)
$required_role = 'medecin';
// Inclusion de la connexion à la base de données (objet $pdo)
require_once __DIR__ . '/../../config/db.php';
// Inclusion des fonctions utilitaires (logAction)
require_once __DIR__ . '/../../includes/functions.php';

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
<?php include __DIR__ . '/../../includes/header.php'; ?>
<style>
    /* Styles CSS pour la page de visualisation des ordonnances */
    .ordonnance-card { background:#fff; border-radius:8px; box-shadow:0 2px 6px rgba(0,0,0,0.06); padding:20px; margin-bottom:20px; border-left:5px solid #38a169; }
    .ordonnance-card h4 { margin:0 0 8px; color:#2c3e50; }
    .ordonnance-card table { width:100%; border-collapse:collapse; margin-top:10px; }
    .ordonnance-card th, .ordonnance-card td { padding:8px 10px; border:1px solid #e2e8f0; text-align:left; }
    .ordonnance-card th { background:#f7fafc; }
    .no-print { display: inline; }
    #printFrame { width:0; height:0; border:0; }
    @media print { .no-print { display:none !important; } .ordonnance-card { border:1px solid #000; box-shadow:none; } }
</style>
<div class="container" style="max-width:800px;">
    <div class="page-header">
        <h2><i class="fas fa-prescription-bottle"></i> Ordonnances</h2>
    </div>
    <!-- En-tête avec patient et consultation -->
    <div style="background:#fff; padding:15px; border-radius:8px; box-shadow:0 2px 6px rgba(0,0,0,0.06); margin-bottom:20px;">
        <strong>Patient :</strong> <?php echo htmlspecialchars($info['nom'] . ' ' . $info['prenom']); ?> (<?php echo $info['identifiant_unique']; ?>)<br>
        <strong>Consultation :</strong> <?php echo $info['identifiant_consultation']; ?> du <?php echo $info['date_consultation']; ?>
    </div>
    <?php if (empty($grouped)): ?>
        <div class="alert alert-info">Aucune ordonnance pour cette consultation.</div>
    <?php else: ?>
        <!-- Affichage de chaque ordonnance -->
        <?php foreach ($grouped as $num => $ord): ?>
            <div class="ordonnance-card">
                <h4>Ordonnance N° <?php echo htmlspecialchars($ord['numero']); ?></h4>
                <div style="font-size:0.9rem; color:#718096;">
                    Date : <?php echo $ord['date']; ?>
                    <?php if (!empty($ord['instructions'])): ?>
                        <br><strong>Instructions :</strong> <?php echo htmlspecialchars($ord['instructions']); ?>
                    <?php endif; ?>
                </div>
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
        <?php endforeach; ?>
    <?php endif; ?>
    <div class="no-print" style="margin-top:20px;">
        <!-- Formulaire pour imprimer toutes les ordonnances via iframe -->
        <form method="post" action="<?php echo BASE_URL; ?>print/ordonnances_consultation.php" target="printFrame">
            <input type="hidden" name="consultation_id" value="<?php echo $consultation_id; ?>">
            <button type="submit" class="btn btn-primary" onclick="setTimeout(function(){ document.getElementById('printFrame').contentWindow.print(); }, 500);">🖨️ Imprimer</button>
            <a href="index.php?module=medecin&action=historique&patient_id=<?php echo $info['patient_id']; ?>" class="btn btn-secondary">Retour</a>
        </form>
        <iframe id="printFrame" name="printFrame"></iframe>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>