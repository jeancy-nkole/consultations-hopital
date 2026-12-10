<?php
require_once __DIR__ . '/../../includes/auth.php';
$required_role = 'infirmier';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';
$services = include __DIR__ . '/../../config/services.php';

$errors = [];
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Attaque CSRF détectée');
    }
    $type_patient = $_POST['type_patient'] ?? 'NAD';
    $nom = trim($_POST['nom'] ?? '');
    $postnom = trim($_POST['postnom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $date_naissance = $_POST['date_naissance'] ?? '';
    $sexe = $_POST['sexe'] ?? 'M';
    $adresse_avenue = trim($_POST['adresse_avenue'] ?? '');
    $adresse_quartier = trim($_POST['adresse_quartier'] ?? '');
    $adresse_commune = trim($_POST['adresse_commune'] ?? '');
    $telephone_patient = trim($_POST['telephone_patient'] ?? '');
    $nom_proche = trim($_POST['nom_proche'] ?? '');
    $telephone_proche = trim($_POST['telephone_proche'] ?? '');
    $motif = trim($_POST['motif'] ?? '');
    $service = trim($_POST['service'] ?? '');
    $unite = $type_patient === 'AD' ? trim($_POST['unite'] ?? '') : null;
    $grade = $type_patient === 'AD' ? trim($_POST['grade'] ?? '') : null;
    $matricule = $type_patient === 'AD' ? trim($_POST['matricule'] ?? '') : null;
    $lieu_naissance = $type_patient === 'AD' ? trim($_POST['lieu_naissance'] ?? '') : null;

    if (empty($nom) || empty($postnom) || empty($prenom) || empty($date_naissance) || empty($motif) || empty($service)) {
        $errors[] = 'Nom, postnom, prénom, date de naissance, motif et service sont obligatoires.';
    }
    if ($type_patient === 'AD' && (empty($unite) || empty($grade) || empty($matricule))) {
        $errors[] = 'Pour un militaire, unité, grade et matricule obligatoires.';
    }
    if (empty($errors)) {
        // Génération ID patient
        $year = date('Y');
        $stmt = $pdo->query("SELECT MAX(identifiant_unique) as max_id FROM patients WHERE identifiant_unique LIKE 'F-$year-%'");
        $row = $stmt->fetch();
        $num = $row['max_id'] ? intval(substr($row['max_id'], -5)) + 1 : 1;
        $identifiant = sprintf('F-%04d-%05d', $year, $num);
        // Insertion patient
        $stmt = $pdo->prepare("INSERT INTO patients (identifiant_unique, type_patient, nom, postnom, prenom, date_naissance, sexe, adresse_avenue, adresse_quartier, adresse_commune, telephone_patient, nom_proche, telephone_proche, unite, grade, matricule, lieu_naissance) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$identifiant, $type_patient, $nom, $postnom, $prenom, $date_naissance, $sexe, $adresse_avenue, $adresse_quartier, $adresse_commune, $telephone_patient, $nom_proche, $telephone_proche, $unite, $grade, $matricule, $lieu_naissance]);
        $patient_id = $pdo->lastInsertId();
        // Génération ID consultation
        $stmt = $pdo->query("SELECT MAX(identifiant_consultation) as max_id FROM consultations WHERE identifiant_consultation LIKE 'C-$year-%'");
        $row = $stmt->fetch();
        $numCons = $row['max_id'] ? intval(substr($row['max_id'], -5)) + 1 : 1;
        $identifiant_cons = sprintf('C-%04d-%05d', $year, $numCons);
        // Insertion consultation avec service
        $stmt = $pdo->prepare("INSERT INTO consultations (patient_id, identifiant_consultation, user_infirmier_id, motif, date_consultation, statut, service) VALUES (?, ?, ?, ?, ?, 'en_attente', ?)");
        $stmt->execute([$patient_id, $identifiant_cons, $_SESSION['user_id'], $motif, date('Y-m-d'), $service]);
        
        logAction($pdo, $_SESSION['user_id'], "Création patient", "ID: $identifiant, Nom: $nom $prenom, Consultation: $identifiant_cons, Service: $service");
        
        $success = "Patient créé avec succès. Identifiant : $identifiant. Redirection vers la pré‑fiche...";
        header("refresh:2;url=index.php?module=infirmier&action=pre_fiche&patient_id=$patient_id");
        exit;
    }
}
// Générer un token CSRF
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>
<div class="container">
    <div class="page-header"><h2><i class="fas fa-user-plus"></i> Nouveau patient</h2></div>
    <?php if ($errors): ?><div class="alert alert-danger"><?php foreach($errors as $e) echo htmlspecialchars($e).'<br>'; ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
    <div class="card" style="max-width:800px;margin:0 auto;">
        <form method="post" id="patientForm">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <div class="form-group"><label>Type de patient</label>
                <select id="type_patient" name="type_patient" onchange="toggleADFields()">
                    <option value="NAD">NAD (Civil)</option>
                    <option value="AD">AD (Militaire)</option>
                </select>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Nom *</label><input type="text" id="nom" name="nom" required></div>
                <div class="form-group"><label>Postnom *</label><input type="text" id="postnom" name="postnom" required></div>
                <div class="form-group"><label>Prénom *</label><input type="text" id="prenom" name="prenom" required></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Téléphone</label><input type="text" id="telephone_patient" name="telephone_patient"></div>
                <div class="form-group"><label>Date de naissance *</label><input type="date" id="date_naissance" name="date_naissance" required></div>
                <div class="form-group"><label>Sexe</label><select id="sexe" name="sexe"><option value="M">Masculin</option><option value="F">Féminin</option></select></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Avenue</label><input type="text" id="adresse_avenue" name="adresse_avenue"></div>
                <div class="form-group"><label>Quartier</label><input type="text" id="adresse_quartier" name="adresse_quartier"></div>
                <div class="form-group"><label>Commune</label><input type="text" id="adresse_commune" name="adresse_commune"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Nom du proche</label><input type="text" id="nom_proche" name="nom_proche"></div>
                <div class="form-group"><label>Téléphone proche</label><input type="text" id="telephone_proche" name="telephone_proche"></div>
            </div>
            <div class="form-group"><label>Motif de la consultation *</label><textarea id="motif" name="motif" rows="2" required></textarea></div>
            <!-- Service demandé -->
            <div class="form-group">
                <label for="service">Service médical demandé *</label>
                <select id="service" name="service" required>
                    <option value="">Choisir le service</option>
                    <?php foreach ($services as $s): ?>
                        <option value="<?php echo $s; ?>"><?php echo $s; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div id="adFields" style="display:none;">
                <h3 style="margin-top:10px;">Informations militaires</h3>
                <div class="form-row">
                    <div class="form-group"><label>Unité</label><input type="text" id="unite" name="unite"></div>
                    <div class="form-group"><label>Grade</label><input type="text" id="grade" name="grade"></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Matricule</label><input type="text" id="matricule" name="matricule"></div>
                    <div class="form-group"><label>Lieu de naissance</label><input type="text" id="lieu_naissance" name="lieu_naissance"></div>
                </div>
            </div>
            <button type="submit" class="btn btn-success btn-block">Enregistrer le patient</button>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>