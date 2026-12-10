<?php

// Définition du rôle requis pour accéder à cette page (médecin)
$required_role = 'medecin';
// Inclusion du fichier d'authentification (vérifie l'utilisateur et le rôle)
require_once __DIR__ . '/../../includes/auth.php';
// Inclusion de la connexion à la base de données (objet $pdo)
require_once __DIR__ . '/../../config/db.php';
// Inclusion des fonctions utilitaires (logAction)
require_once __DIR__ . '/../../includes/functions.php';

// Récupération de l'ID de la consultation depuis l'URL
$consultation_id = (int)($_GET['consultation_id'] ?? 0);
// Si l'ID n'est pas valide, redirection vers la recherche
if (!$consultation_id) {
    header('Location: index.php?module=medecin&action=recherche');
    exit;
}

// Requête pour récupérer les informations de la consultation, du patient, et des constantes
// On évite les collisions en aliasant les colonnes
$stmt = $pdo->prepare("SELECT 
                        c.id AS consultation_id,
                        c.identifiant_consultation,
                        c.statut AS consultation_statut,
                        c.date_consultation,
                        c.patient_id,
                        p.id AS patient_id_real,
                        p.nom, p.prenom, p.postnom, p.date_naissance, p.sexe, p.identifiant_unique,
                        cv.tension_arterielle, cv.pouls, cv.frequence_cardiaque, cv.temperature, cv.taille, cv.poids
                       FROM consultations c 
                       JOIN patients p ON c.patient_id = p.id 
                       LEFT JOIN constantes_vitales cv ON c.id = cv.consultation_id 
                       WHERE c.id = ?");
$stmt->execute([$consultation_id]);
$data = $stmt->fetch();

// Si la consultation n'existe pas, redirection
if (!$data) {
    header('Location: index.php?module=medecin&action=recherche');
    exit;
}

// Gestion de la soumission du formulaire
$hasExterne = false; // variable pour indiquer si des examens externes ont été prescrits
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérification du token CSRF
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die('Attaque CSRF détectée');
    }
    // Récupération des examens cochés et du type d'examen
    $examens = $_POST['examens'] ?? [];
    $type_examen = $_POST['type_examen'] ?? 'interne';
    // Si au moins un examen est sélectionné
    if (!empty($examens) && is_array($examens)) {
        // Début d'une transaction pour garantir l'atomicité
        $pdo->beginTransaction();
        // Préparation de la requête d'insertion des examens prescrits
        $stmtIns = $pdo->prepare("INSERT INTO examens_prescrits (consultation_id, user_medecin_id, libelle, type_examen, statut) VALUES (?, ?, ?, ?, 'en_attente')");
        // Parcours de la liste des examens sélectionnés
        foreach ($examens as $libelle) {
            $libelle = trim($libelle);
            if ($libelle === '') continue;
            $stmtIns->execute([$consultation_id, $_SESSION['user_id'], $libelle, $type_examen]);
        }
        // Validation de la transaction
        $pdo->commit();

        // Notification au laborantin uniquement si les examens sont internes
        if ($type_examen === 'interne') {
            // Récupération d'un laborantin actif
            $stmtLab = $pdo->query("SELECT id FROM users WHERE role = 'laborantin' AND actif = 1 LIMIT 1");
            if ($labo = $stmtLab->fetch()) {
                // Insertion d'une notification pour le laborantin
                $stmtNot = $pdo->prepare("INSERT INTO notifications (user_id, type_notification, message) VALUES (?, 'nouvelle_demande', ?)");
                $stmtNot->execute([$labo['id'], "Nouvelle demande d'examen pour consultation $consultation_id"]);
            }
        } else {
            // Si examens externes, on marque qu'il y en a
            $hasExterne = true;
        }
        
        // Journalisation de la prescription
        logAction($pdo, $_SESSION['user_id'], "Prescription examens", "Consultation ID: $consultation_id, Examens: " . implode(', ', $examens));
        
        // Message flash de succès
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Demande enregistrée avec succès.'];
        // Redirection vers la même page pour rafraîchir
        header("Location: index.php?module=medecin&action=prescription_examens&consultation_id=$consultation_id");
        exit;
    }
}

// Génération du token CSRF si non défini
if (!isset($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Récupération des examens déjà prescrits pour cette consultation
$stmt = $pdo->prepare("SELECT * FROM examens_prescrits WHERE consultation_id = ? ORDER BY id");
$stmt->execute([$consultation_id]);
$examens_prescrits = $stmt->fetchAll();

// Vérifier s'il existe des examens externes parmi ceux déjà prescrits
$hasExternePrescrit = false;
foreach ($examens_prescrits as $e) {
    if ($e['type_examen'] === 'externe') {
        $hasExternePrescrit = true;
        break;
    }
}

// Récupération d'un éventuel message flash
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>
<style>
    /* Styles CSS pour la page de prescription d'examens */
    .examens-wrapper { max-width:900px; margin:20px auto; }
    .section-box { background:#fff; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,0.08); padding:20px; margin-bottom:25px; }
    .section-box h4 { color:#2c3e50; border-bottom:2px solid #e2e8f0; padding-bottom:8px; margin-bottom:15px; }
    .checkbox-group { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
    .checkbox-group label { display:flex; align-items:center; gap:8px; font-weight:400; }
    .info-patient { display:flex; flex-wrap:wrap; gap:15px; background:#f8fafc; padding:15px; border-radius:6px; margin-bottom:20px; }
    .info-patient .field { font-weight:600; }
    .constantes-mini { display:flex; flex-wrap:wrap; gap:15px; background:#f0f6fb; padding:10px 15px; border-radius:6px; margin-bottom:20px; }
    .examens-table { width:100%; border-collapse:collapse; margin-top:15px; }
    .examens-table th, .examens-table td { padding:10px 12px; border:1px solid #e2e8f0; text-align:left; }
    .examens-table th { background:#f7fafc; }
    .btn-print-externe { background:#f6ad55; color:white; }
    .btn-print-externe:hover { background:#ed8936; }
    #printFrameExterne { width:0; height:0; border:0; }
</style>
<div class="container examens-wrapper">
    <div class="page-header">
        <h2><i class="fas fa-microscope"></i> Demande d'examens – <?php echo htmlspecialchars($data['identifiant_consultation']); ?></h2>
    </div>
    
    <!-- Affichage d'un message flash si présent -->
    <?php if ($flash): ?>
        <div class="alert alert-<?php echo htmlspecialchars($flash['type']); ?>"><?php echo htmlspecialchars($flash['message']); ?></div>
    <?php endif; ?>

    <!-- Si des examens externes sont déjà prescrits, afficher un bouton pour les imprimer -->
    <?php if ($hasExternePrescrit): ?>
        <div class="alert alert-info" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap;">
            <span><i class="fas fa-print"></i> Des examens externes ont été prescrits. Vous pouvez les imprimer.</span>
            <!-- Formulaire avec iframe pour impression automatique -->
            <form action="<?php echo BASE_URL; ?>print/examens_externes.php" method="post" target="printFrameExterne" style="display:inline;">
                <input type="hidden" name="consultation_id" value="<?php echo $consultation_id; ?>">
                <button type="submit" class="btn btn-print-externe btn-sm" onclick="setTimeout(function(){ document.getElementById('printFrameExterne').contentWindow.print(); }, 500);">🖨️ Imprimer les examens externes</button>
            </form>
            <iframe id="printFrameExterne" name="printFrameExterne"></iframe>
        </div>
    <?php endif; ?>

    <div class="section-box">
        <h4>1. Identification du Patient et Constantes</h4>
        <!-- Affichage des informations du patient -->
        <div class="info-patient">
            <span><span class="field">Nom & Prénom :</span> <?php echo htmlspecialchars($data['nom'] . ' ' . $data['prenom']); ?></span>
            <span><span class="field">Âge / Sexe :</span> <?php echo (new DateTime($data['date_naissance']))->diff(new DateTime())->y; ?> ans / <?php echo $data['sexe']; ?></span>
            <span><span class="field">Statut consultation:</span> <?php echo htmlspecialchars($data['consultation_statut']); ?></span>
        </div>
        <!-- Affichage des constantes vitales miniatures -->
        <div class="constantes-mini">
            <span><span class="field">TA :</span> <?php echo htmlspecialchars($data['tension_arterielle'] ?? '—'); ?> mmHg</span>
            <span><span class="field">FC / Pouls :</span> <?php echo htmlspecialchars($data['frequence_cardiaque'] ?? '—'); ?> / <?php echo htmlspecialchars($data['pouls'] ?? '—'); ?></span>
            <span><span class="field">Poids / T° :</span> <?php echo htmlspecialchars($data['poids'] ?? '—'); ?> kg / <?php echo htmlspecialchars($data['temperature'] ?? '—'); ?> °C</span>
        </div>
    </div>
    <!-- Formulaire de sélection des examens -->
    <form method="post">
        <!-- Token CSRF -->
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        
        <div class="section-box">
            <h4>2. Bilan Infectieux et Parasitaire</h4>
            <div class="checkbox-group">
                <label><input type="checkbox" name="examens[]" value="Goutte épaisse et Frottis sanguin (GEFS)"> Goutte épaisse et Frottis sanguin (GEFS)</label>
                <label><input type="checkbox" name="examens[]" value="Test de Diagnostic Rapide (TDR) Malaria"> Test de Diagnostic Rapide (TDR) Malaria</label>
                <label><input type="checkbox" name="examens[]" value="Sérodiagnostic de Widal et Félix"> Sérodiagnostic de Widal et Félix</label>
                <label><input type="checkbox" name="examens[]" value="Hémoculture"> Hémoculture</label>
            </div>
        </div>
        <div class="section-box">
            <h4>3. Bilan Urinaire</h4>
            <div class="checkbox-group">
                <label><input type="checkbox" name="examens[]" value="ECBU avec Antibiogramme"> ECBU avec Antibiogramme</label>
                <label><input type="checkbox" name="examens[]" value="Bandelette urinaire (BU)"> Bandelette urinaire (BU)</label>
            </div>
        </div>
        <div class="section-box">
            <h4>4. Bilan Inflammatoire</h4>
            <div class="checkbox-group">
                <label><input type="checkbox" name="examens[]" value="NFS (Numération Formule Sanguine)"> NFS</label>
                <label><input type="checkbox" name="examens[]" value="Vitesse de Sédimentation (VS)"> VS</label>
                <label><input type="checkbox" name="examens[]" value="Protéine C-Réactive (CRP)"> CRP</label>
                <label><input type="checkbox" name="examens[]" value="Glycémie à jeun"> Glycémie à jeun</label>
                <label><input type="checkbox" name="examens[]" value="Créatininémie"> Créatininémie</label>
            </div>
        </div>
        <div class="section-box">
            <h4>5. Type et Validation</h4>
            <div class="form-group">
                <label>Type d'examen :</label>
                <select name="type_examen">
                    <option value="interne">Interne (laboratoire)</option>
                    <option value="externe">Externe (à imprimer)</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Enregistrer la demande</button>
            <a href="index.php?module=medecin&action=consultation&consultation_id=<?php echo $consultation_id; ?>" class="btn btn-secondary">Retour consultation</a>
        </div>
    </form>

    <!-- Liste des examens déjà prescrits -->
    <?php if (!empty($examens_prescrits)): ?>
        <div class="section-box">
            <h4>Examens déjà prescrits (<?php echo count($examens_prescrits); ?>)</h4>
            <table class="examens-table"><thead><tr><th>Libellé</th><th>Type</th><th>Statut</th></tr></thead>
                <tbody>
                    <?php foreach ($examens_prescrits as $e): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($e['libelle']); ?></td>
                        <td><?php echo $e['type_examen']; ?></td>
                        <td>
                            <!-- Badge de statut avec couleur adaptée -->
                            <span class="badge badge-<?php echo $e['statut']==='realise'?'success':($e['statut']==='en_cours'?'info':'warning'); ?>">
                                <?php echo $e['statut']; ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>