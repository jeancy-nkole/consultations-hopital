<?php

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");

$required_role = 'infirmier';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';
$services = include __DIR__ . '/../../config/services.php';

$patient_id = (int)($_GET['patient_id'] ?? 0);
if (!$patient_id) {
    header('Location: index.php?module=infirmier&action=accueil');
    exit;
}

// Charger patient
$stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ? AND deleted_at IS NULL");
$stmt->execute([$patient_id]);
$patient = $stmt->fetch();
if (!$patient) {
    $_SESSION['flash'] = ['type'=>'danger','message'=>"Patient introuvable."];
    header('Location: index.php?module=infirmier&action=accueil');
    exit;
}

// Vérifier consultation active (robuste ORDER BY id DESC)
$stmt = $pdo->prepare("SELECT id, identifiant_consultation, motif, statut, date_consultation, service 
                       FROM consultations 
                       WHERE patient_id = ? AND statut IN ('en_attente','en_cours')
                       ORDER BY id DESC LIMIT 1");
$stmt->execute([$patient_id]);
$active = $stmt->fetch();

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die('Attaque CSRF détectée');
    }

    $motif = trim($_POST['motif'] ?? '');
    $service = trim($_POST['service'] ?? '');
    if (empty($motif)) {
        $errors[] = "Le motif est obligatoire.";
    }
    if (empty($service)) {
        $errors[] = "Le service est obligatoire.";
    }

    // Double-check anti-race: re-vérifier qu'il n'y a pas eu création entre-temps
    $stmtCheck = $pdo->prepare("SELECT id FROM consultations WHERE patient_id = ? AND statut IN ('en_attente','en_cours') LIMIT 1");
    $stmtCheck->execute([$patient_id]);
    if ($stmtCheck->fetch()) {
        $errors[] = "Une consultation active existe déjà pour ce patient. Impossible d'en créer une nouvelle.";
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $year = date('Y');
            // Verrouiller table consultations pour génération ID unique sans doublon
            $stmtMax = $pdo->query("SELECT MAX(identifiant_consultation) as max_id FROM consultations WHERE identifiant_consultation LIKE 'C-$year-%' FOR UPDATE");
            $row = $stmtMax->fetch();
            $num = $row['max_id'] ? intval(substr($row['max_id'], -5)) + 1 : 1;
            $identifiant_cons = sprintf('C-%04d-%05d', $year, $num);

            $ins = $pdo->prepare("INSERT INTO consultations (patient_id, identifiant_consultation, user_infirmier_id, motif, date_consultation, statut, service, created_at, updated_at) VALUES (?, ?, ?, ?, ?, 'en_attente', ?, NOW(), NOW())");
            $ins->execute([$patient_id, $identifiant_cons, $_SESSION['user_id'], $motif, date('Y-m-d'), $service]);

            $newId = $pdo->lastInsertId();

            logAction($pdo, $_SESSION['user_id'], "Création pré-fiche", "Consultation ID: $newId, Patient ID: $patient_id, Motif: $motif, Service: $service");

            $pdo->commit();

            $_SESSION['flash'] = ['type'=>'success','message'=>"Pré-fiche $identifiant_cons créée avec succès."];
            header("Location: index.php?module=infirmier&action=pre_fiche&patient_id=$patient_id");
            exit;

        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = "Erreur technique: ".$e->getMessage();
        }
    }
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$token = $_SESSION['csrf_token'];

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>
<div class="container" style="max-width:800px; margin:20px auto;">
    <div class="page-header">
        <h2><i class="fas fa-clipboard"></i> Pré-fiche – <?php echo htmlspecialchars($patient['nom'].' '.$patient['prenom']); ?></h2>
        <p>ID Patient: <?php echo htmlspecialchars($patient['identifiant_unique']); ?> | Type: <?php echo htmlspecialchars($patient['type_patient']); ?></p>
    </div>

    <?php if ($flash): ?><div class="alert alert-<?php echo $flash['type']; ?>"><?php echo htmlspecialchars($flash['message']); ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><?php foreach($errors as $e) echo htmlspecialchars($e)."<br>"; ?></div><?php endif; ?>

    <?php if ($active): ?>
        <div class="card" style="padding:20px; border-left:4px solid #f6ad55;">
            <h3 style="color:#c05621;">Consultation active existante</h3>
            <p><strong>N°:</strong> <?php echo htmlspecialchars($active['identifiant_consultation']); ?> (ID <?php echo $active['id']; ?>)</p>
            <p><strong>Statut:</strong> <span class="badge badge-warning"><?php echo htmlspecialchars($active['statut']); ?></span></p>
            <p><strong>Service:</strong> <?php echo htmlspecialchars($active['service'] ?? '—'); ?></p>
            <p><strong>Date:</strong> <?php echo htmlspecialchars($active['date_consultation']); ?></p>
            <p><strong>Motif:</strong> <?php echo htmlspecialchars($active['motif']); ?></p>
            <div style="margin-top:15px;">
                <a href="index.php?module=infirmier&action=accueil" class="btn btn-secondary">Retour accueil</a>

                <!-- Formulaire d'impression via iframe cachée -->
                <form action="<?php echo BASE_URL; ?>print/pre_fiche.php" method="get" target="printFrame" id="printForm" style="display:inline;">
                    <input type="hidden" name="patient_id" value="<?php echo $patient_id; ?>">
                    <button type="submit" class="btn btn-primary" onclick="setTimeout(function(){ document.getElementById('printFrame').contentWindow.print(); }, 500);">Imprimer pré-fiche</button>
                </form>
                <iframe id="printFrame" name="printFrame" style="width:0; height:0; border:0;"></iframe>
            </div>
            <p style="margin-top:15px; font-style:italic; color:#718096;">Vous ne pouvez pas créer une nouvelle pré-fiche tant que la consultation active n'est pas terminée ou annulée par le médecin.</p>
        </div>
    <?php else: ?>
        <div class="card" style="padding:20px;">
            <h3>Nouvelle pré-fiche</h3>
            <p>Aucune consultation active pour ce patient. Vous pouvez créer une nouvelle consultation.</p>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?php echo $token; ?>">
                <div class="form-group">
                    <label for="motif" style="font-weight:700;">Motif de consultation *</label>
                    <textarea id="motif" name="motif" rows="4" required style="width:100%; padding:10px; border:1px solid #d2d6dc; border-radius:6px;"><?php echo htmlspecialchars($_POST['motif'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label for="service" style="font-weight:700;">Service demandé *</label>
                    <select id="service" name="service" required>
                        <option value="">Choisir le service</option>
                        <?php foreach ($services as $s): ?>
                            <option value="<?php echo $s; ?>"><?php echo $s; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="display:flex; gap:10px; margin-top:15px;">
                    <button type="submit" class="btn btn-success">Créer la pré-fiche (statut en_attente)</button>
                    <a href="index.php?module=infirmier&action=accueil" class="btn btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- Historique récent -->
    <?php
    $stmt = $pdo->prepare("SELECT id, identifiant_consultation, date_consultation, statut, service FROM consultations WHERE patient_id = ? ORDER BY id DESC LIMIT 5");
    $stmt->execute([$patient_id]);
    $hist = $stmt->fetchAll();
    ?>
    <?php if ($hist): ?>
    <div class="card" style="margin-top:30px; padding:15px;">
        <h4>Dernières consultations</h4>
        <table class="table">
            <thead><tr><th>N°</th><th>Date</th><th>Service</th><th>Statut</th></tr></thead>
            <tbody>
                <?php foreach($hist as $h): ?>
                <tr><td><?php echo htmlspecialchars($h['identifiant_consultation']); ?></td><td><?php echo $h['date_consultation']; ?></td><td><?php echo htmlspecialchars($h['service'] ?? '—'); ?></td><td><?php echo $h['statut']; ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>