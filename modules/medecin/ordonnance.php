<?php
// Inclusion du fichier d'authentification (vérifie que l'utilisateur est connecté et a le rôle 'medecin')
require_once __DIR__ . '/../../includes/auth.php';
// Définition du rôle requis (médecin)
$required_role = 'medecin';
// Inclusion de la connexion à la base de données (objet $pdo)
require_once __DIR__ . '/../../config/db.php';
// Inclusion des fonctions utilitaires (logAction)
require_once __DIR__ . '/../../includes/functions.php';
// functions.php déjà inclus

// Récupération de l'ID de la consultation depuis l'URL
$consultation_id = $_GET['consultation_id'] ?? 0;
// Si l'ID n'est pas valide, redirection vers la recherche
if (!$consultation_id) {
    header('Location: index.php?module=medecin&action=recherche');
    exit;
}
// Traitement du formulaire d'ordonnance
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérification du token CSRF pour sécuriser le formulaire
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Attaque CSRF détectée');
    }
    // Récupération des données du formulaire
    $medicaments = $_POST['medicament'] ?? [];
    $posologies = $_POST['posologie'] ?? [];
    $durees = $_POST['duree'] ?? [];
    $voies = $_POST['voie_administration'] ?? [];
    $qsps = $_POST['qsp'] ?? [];
    $instructions = trim($_POST['instructions'] ?? '');
    // Si au moins un médicament est saisi
    if (!empty($medicaments)) {
        // Génération d'un nouveau numéro d'ordonnance pour l'année en cours
        $year = date('Y');
        // Récupération du dernier numéro d'ordonnance existant pour l'année
        $stmt = $pdo->query("SELECT MAX(numero_ordonnance) as max_num FROM ordonnances WHERE numero_ordonnance LIKE 'ORD-$year-%'");
        $row = $stmt->fetch();
        // Calcul du prochain numéro séquentiel
        $num = $row['max_num'] ? intval(substr($row['max_num'], -5)) + 1 : 1;
        // Formatage du numéro d'ordonnance : ORD-2026-00001
        $numero = sprintf('ORD-%04d-%05d', $year, $num);
        // Insertion de chaque ligne de médicament dans la base
        foreach ($medicaments as $i => $med) {
            if (!empty($med)) {
                $stmt = $pdo->prepare("INSERT INTO ordonnances (numero_ordonnance, consultation_id, user_medecin_id, date_ordonnance, instructions, medicament, posologie, duree, voie_administration, qsp, ligne_num) 
                                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$numero, $consultation_id, $_SESSION['user_id'], date('Y-m-d'), $instructions, $med, $posologies[$i] ?? '', $durees[$i] ?? '', $voies[$i] ?? 'orale', $qsps[$i] ?? '', $i + 1]);
            }
        }
        // Journalisation de la prescription
        logAction($pdo, $_SESSION['user_id'], "Prescription ordonnance", "Numéro: $numero, Consultation ID: $consultation_id");
        // Redirection vers la même page pour afficher l'ordonnance créée
        header("Location: index.php?module=medecin&action=ordonnance&consultation_id=$consultation_id");
        exit;
    }
}
// Génération d'un token CSRF pour le formulaire
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
// Récupération des ordonnances déjà existantes pour cette consultation
$stmt = $pdo->prepare("SELECT * FROM ordonnances WHERE consultation_id = ? ORDER BY numero_ordonnance, ligne_num");
$stmt->execute([$consultation_id]);
$ordonnances = $stmt->fetchAll();
// Regroupement des ordonnances par numéro pour l'affichage
$grouped = [];
foreach ($ordonnances as $o) {
    $num = $o['numero_ordonnance'];
    if (!isset($grouped[$num])) {
        $grouped[$num] = ['numero' => $num, 'date' => $o['date_ordonnance'], 'instructions' => $o['instructions'], 'lignes' => []];
    }
    $grouped[$num]['lignes'][] = ['medicament' => $o['medicament'], 'posologie' => $o['posologie'], 'duree' => $o['duree'], 'voie' => $o['voie_administration'], 'qsp' => $o['qsp']];
}
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>
<style>
    /* Styles CSS pour la page d'ordonnance */
    .ordonnance-wrapper { max-width:1000px; margin:20px auto; }
    .card-form { background:#fff; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,0.1); padding:25px; margin-bottom:30px; }
    .card-form h3 { color:#2c3e50; border-bottom:2px solid #e2e8f0; padding-bottom:10px; margin-bottom:20px; }
    .medicament-row { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:8px; align-items:center; background:#f8fafc; padding:8px; border-radius:6px; border:1px solid #e2e8f0; }
    .medicament-row input, .medicament-row select { flex:1; min-width:80px; padding:8px; border:1px solid #d2d6dc; border-radius:4px; }
    .medicament-row .btn-remove { background:#e53e3e; color:#fff; border:none; border-radius:4px; width:32px; height:32px; font-size:16px; cursor:pointer; flex-shrink:0; }
    .ordonnance-card { background:#fff; border-radius:8px; box-shadow:0 2px 6px rgba(0,0,0,0.08); padding:20px; margin-bottom:20px; border-left:5px solid #3182ce; }
    .ordonnance-card h4 { margin:0 0 10px; color:#2c3e50; }
    .ordonnance-card .meta { font-size:0.9rem; color:#718096; margin-bottom:10px; }
    .ordonnance-card table { width:100%; border-collapse:collapse; margin-top:10px; }
    .ordonnance-card th, .ordonnance-card td { padding:8px 12px; border:1px solid #e2e8f0; text-align:left; }
    .ordonnance-card th { background:#f7fafc; font-weight:600; }
    .actions-bot { display:flex; gap:10px; margin-top:20px; flex-wrap:wrap; }
    @media print { .no-print { display:none !important; } .ordonnance-card { border:1px solid #000; box-shadow:none; } }
</style>
<div class="container ordonnance-wrapper">
    <div class="page-header">
        <h2><i class="fas fa-prescription-bottle"></i> Prescription médicamenteuse</h2>
    </div>
    <!-- Formulaire de nouvelle ordonnance -->
    <div class="card-form">
        <h3>Nouvelle ordonnance</h3>
        <form method="post" id="ordonnanceForm">
            <!-- Token CSRF -->
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <div class="form-group">
                <label for="instructions">Instructions générales</label>
                <textarea id="instructions" name="instructions" rows="2" class="form-control" placeholder="Exemple : À prendre après les repas..."></textarea>
            </div>
            <div id="medicamentsContainer">
                <!-- Une ligne par défaut -->
                <div class="medicament-row">
                    <input type="text" name="medicament[]" placeholder="Médicament" required>
                    <input type="text" name="posologie[]" placeholder="Posologie" required>
                    <input type="text" name="duree[]" placeholder="Durée" required>
                    <input type="text" name="voie_administration[]" placeholder="Voie" value="orale">
                    <input type="text" name="qsp[]" placeholder="QSP">
                    <button type="button" onclick="removeRow(this)" class="btn-remove">✕</button>
                </div>
            </div>
            <!-- Bouton pour ajouter une ligne de médicament -->
            <button type="button" onclick="addMedicamentRow()" class="btn btn-sm btn-success" style="margin-top:10px;">➕ Ajouter un médicament</button>
            <button type="submit" class="btn btn-primary" style="margin-left:10px;">Enregistrer l'ordonnance</button>
        </form>
    </div>
    <?php if (!empty($grouped)): ?>
        <!-- Affichage des ordonnances déjà prescrites -->
        <h3 style="margin-top:30px; border-bottom:2px solid #e2e8f0; padding-bottom:10px;">Ordonnances déjà prescrites</h3>
        <?php foreach ($grouped as $num => $ord): ?>
            <div class="ordonnance-card">
                <h4>Ordonnance N° <?php echo htmlspecialchars($ord['numero']); ?></h4>
                <div class="meta">
                    <span>Date : <?php echo $ord['date']; ?></span>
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
                <div style="margin-top:15px;">
                    <!-- Bouton pour imprimer une ordonnance spécifique -->
                    <button class="btn btn-sm btn-secondary" onclick="imprimerOrdonnance('<?php echo $ord['numero']; ?>')">🖨️ Imprimer cette ordonnance</button>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
    <!-- Lien de retour vers la consultation -->
    <a href="index.php?module=medecin&action=consultation&consultation_id=<?php echo $consultation_id; ?>" class="btn btn-secondary" style="margin-top:20px;">Retour à la consultation</a>
</div>
<script>
// Fonction pour imprimer une ordonnance en utilisant un iframe caché
function imprimerOrdonnance(numero) {
    const frame = document.getElementById('printFrame');
    if (!frame) {
        const f = document.createElement('iframe');
        f.id = 'printFrame';
        f.style.width = '0';
        f.style.height = '0';
        f.style.border = '0';
        document.body.appendChild(f);
    }
    const frameEl = document.getElementById('printFrame');
    frameEl.src = '<?php echo BASE_URL; ?>print/ordonnance.php?numero=' + numero;
    frameEl.onload = function() {
        setTimeout(() => {
            frameEl.contentWindow.focus();
            frameEl.contentWindow.print();
        }, 300);
    };
}
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>