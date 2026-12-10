<?php

// Désactiver la mise en cache navigateur
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
$required_role = 'medecin';
require_once __DIR__ . '/../../config/db.php';

$patient_id = filter_input(INPUT_GET, 'patient_id', FILTER_VALIDATE_INT);
if (!$patient_id) {
    header('Location: index.php?module=medecin&action=recherche');
    exit;
}

// Paramètre readonly pour afficher la consultation en lecture seule
$readonly = isset($_GET['readonly']) && $_GET['readonly'] == '1';

// =========================================================================
// 1. Déterminer l'ID de la consultation à afficher.
//    Si readonly est true, on prend la consultation spécifiée par consultation_id (si fourni)
//    Sinon, on prend la dernière consultation active (en_attente ou en_cours).
// =========================================================================
$consultation_id = filter_input(INPUT_GET, 'consultation_id', FILTER_VALIDATE_INT);

if ($readonly && $consultation_id) {
    // En mode lecture seule, on peut afficher n'importe quelle consultation (même terminée)
    $stmt = $pdo->prepare("SELECT id, service FROM consultations WHERE id = ?");
    $stmt->execute([$consultation_id]);
    $active = $stmt->fetch();
    if (!$active) {
        $_SESSION['flash'] = [
            'type'    => 'danger',
            'message' => "Consultation introuvable."
        ];
        header('Location: index.php?module=medecin&action=recherche');
        exit;
    }
    // Vérifier que le service correspond (si le médecin a un service)
    $stmt = $pdo->prepare("SELECT service FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $medecinService = $stmt->fetchColumn();
    if ($medecinService && $active['service'] !== $medecinService) {
        $_SESSION['flash'] = [
            'type'    => 'danger',
            'message' => "Cette consultation n'est pas de votre service."
        ];
        header('Location: index.php?module=medecin&action=recherche');
        exit;
    }
    $consultation_id = $active['id'];
} else {
    // Mode normal : on cherche la dernière consultation active
    $stmt = $pdo->prepare("SELECT id, service FROM consultations
                           WHERE patient_id = ?
                             AND statut NOT IN ('termine', 'annule')
                           ORDER BY id DESC
                           LIMIT 1");
    $stmt->execute([$patient_id]);
    $active = $stmt->fetch();

    if (!$active) {
        // Aucune consultation active → redirection vers recherche
        $_SESSION['flash'] = [
            'type'    => 'info',
            'message' => "Aucune consultation active (en attente ou en cours) pour ce patient."
        ];
        header('Location: index.php?module=medecin&action=recherche');
        exit;
    }

    $consultation_id = (int) $active['id'];
    $service_cons = $active['service'];

    // Vérifier que le service correspond au médecin (si le médecin a un service)
    $stmt = $pdo->prepare("SELECT service FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $medecinService = $stmt->fetchColumn();
    if ($medecinService && $service_cons !== $medecinService) {
        $_SESSION['flash'] = [
            'type'    => 'danger',
            'message' => "Cette consultation n'est pas de votre service."
        ];
        header('Location: index.php?module=medecin&action=recherche');
        exit;
    }
}

// =========================================================================
// 2. Charger les informations de la consultation ET du patient
// =========================================================================
$stmt = $pdo->prepare("SELECT c.*,
                              p.nom, p.prenom, p.postnom, p.sexe,
                              p.date_naissance, p.type_patient, p.identifiant_unique,
                              u.nom AS medecin_nom, u.prenom AS medecin_prenom
                       FROM consultations c
                       JOIN patients p ON c.patient_id = p.id
                       LEFT JOIN users u ON c.user_medecin_id = u.id
                       WHERE c.id = ?");
$stmt->execute([$consultation_id]);
$cons = $stmt->fetch();

if (!$cons) {
    header('Location: index.php?module=medecin&action=recherche');
    exit;
}

// 3. En mode non-readonly, vérifier que le statut est bien autorisé (en_attente ou en_cours)
if (!$readonly && !in_array($cons['statut'], ['en_attente', 'en_cours'])) {
    // Si le statut est terminé ou annulé, on passe automatiquement en lecture seule
    $readonly = true;
    // On ne redirige pas, on continue l'affichage en lecture seule
}

// =========================================================================
// 4. Initialisation des variables clés
// =========================================================================
$identifiant_consultation = $cons['identifiant_consultation'];

// Token CSRF (uniquement si pas readonly)
if (!$readonly && empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// =========================================================================
// TRAITEMENT POST : enregistrement des constantes / diagnostics / statut
// (uniquement si pas readonly)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$readonly) {
    // Vérification CSRF
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        error_log("CSRF mismatch pour consultation_id=$consultation_id");
        die('Session expirée ou tentative de falsification. Rechargez la page.');
    }

    // Vérification que le consultation_id soumis correspond bien à l'ID actif
    $postConsultId = filter_input(INPUT_POST, 'consultation_id', FILTER_VALIDATE_INT);
    if ($postConsultId !== $consultation_id) {
        $_SESSION['flash'] = [
            'type'    => 'danger',
            'message' => 'Incohérence détectée : la consultation a changé. Veuillez rafraîchir la page.'
        ];
        header("Location: index.php?module=medecin&action=consultation&patient_id=$patient_id");
        exit;
    }

    // Récupération des constantes
    $ta     = $_POST['tension_arterielle'] ?? null;
    $pouls  = $_POST['pouls'] ?? null;
    $fc     = $_POST['frequence_cardiaque'] ?? null;
    $temp   = $_POST['temperature'] ?? null;
    $taille = $_POST['taille'] ?? null;
    $poids  = $_POST['poids'] ?? null;

    // Insertion ou mise à jour des constantes vitales
    $stmt = $pdo->prepare("SELECT id FROM constantes_vitales WHERE consultation_id = ?");
    $stmt->execute([$consultation_id]);
    if ($stmt->fetch()) {
        $stmt = $pdo->prepare("UPDATE constantes_vitales
                               SET tension_arterielle = ?, pouls = ?, frequence_cardiaque = ?,
                                   temperature = ?, taille = ?, poids = ?
                               WHERE consultation_id = ?");
        $stmt->execute([$ta, $pouls, $fc, $temp, $taille, $poids, $consultation_id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO constantes_vitales
                               (consultation_id, tension_arterielle, pouls, frequence_cardiaque,
                                temperature, taille, poids)
                               VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$consultation_id, $ta, $pouls, $fc, $temp, $taille, $poids]);
    }

    // Gestion des diagnostics
    $hasDiagnostic = false;
    if (!empty($_POST['intitule']) && is_array($_POST['intitule'])) {
        // Supprimer les anciens diagnostics de cette consultation
        $pdo->prepare("DELETE FROM diagnostics WHERE consultation_id = ?")->execute([$consultation_id]);

        foreach ($_POST['intitule'] as $i => $intitule) {
            $contenu = $_POST['contenu'][$i] ?? '';
            if (trim($intitule) !== '' && trim($contenu) !== '') {
                $hasDiagnostic = true;
                $stmt = $pdo->prepare("INSERT INTO diagnostics (consultation_id, intitule, contenu) VALUES (?, ?, ?)");
                $stmt->execute([$consultation_id, $intitule, $contenu]);
            }
        }
    }

    // Détermination du nouveau statut
    $stmt = $pdo->prepare("SELECT statut FROM consultations WHERE id = ?");
    $stmt->execute([$consultation_id]);
    $current_statut = $stmt->fetchColumn();

    $new_statut = $current_statut;

    if ($hasDiagnostic) {
        if ($current_statut === 'en_attente') {
            $new_statut = 'en_cours';
        } elseif ($current_statut === 'en_cours') {
            $choix = $_POST['statut_choix'] ?? 'en_cours';
            if ($choix === 'terminer') {
                $new_statut = 'termine';
            } elseif ($choix === 'annuler') {
                $new_statut = 'annule';
            } // sinon reste en_cours
        }
    }

    // Mise à jour du statut et du médecin traitant
    $stmt = $pdo->prepare("UPDATE consultations
                           SET statut = ?, user_medecin_id = ?, updated_at = NOW()
                           WHERE id = ?");
    $stmt->execute([$new_statut, $_SESSION['user_id'], $consultation_id]);
    $affected = $stmt->rowCount();

    if ($affected === 0 && $current_statut !== $new_statut) {
        error_log("ERREUR CRITIQUE : échec mise à jour statut consultation $consultation_id. Ancien: $current_statut, Nouveau: $new_statut");
        $_SESSION['flash'] = [
            'type'    => 'danger',
            'message' => "Erreur technique : le statut n'a pas pu être modifié. Veuillez réessayer."
        ];
        header("Location: index.php?module=medecin&action=consultation&patient_id=$patient_id");
        exit;
    }

    // Journalisation
    if ($current_statut !== $new_statut) {
        logAction($pdo, $_SESSION['user_id'], "Changement de statut consultation",
                  "ID: $consultation_id, Ancien: $current_statut, Nouveau: $new_statut");
    } else {
        logAction($pdo, $_SESSION['user_id'], "Mise à jour consultation (constantes/diagnostics)",
                  "ID: $consultation_id, Statut: $new_statut");
    }

    $message = "Consultation enregistrée avec succès.";
    if ($current_statut !== $new_statut) {
        $message .= " Nouveau statut : " . ucfirst($new_statut);
    }
    $_SESSION['flash'] = ['type' => 'success', 'message' => $message];

    // Régénération du token CSRF après un POST réussi
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    // Redirection : si le nouveau statut est 'termine' ou 'annule', on redirige en lecture seule
    if ($new_statut === 'termine' || $new_statut === 'annule') {
        header("Location: index.php?module=medecin&action=consultation&patient_id=$patient_id&consultation_id=$consultation_id&readonly=1&updated=1");
    } else {
        header("Location: index.php?module=medecin&action=consultation&patient_id=$patient_id&updated=1");
    }
    exit;
}

// =========================================================================
// CHARGEMENT DES DONNÉES POUR L'AFFICHAGE
// =========================================================================
$stmt = $pdo->prepare("SELECT * FROM constantes_vitales WHERE consultation_id = ?");
$stmt->execute([$consultation_id]);
$constantes = $stmt->fetch();   // false si aucune constante

$stmt = $pdo->prepare("SELECT * FROM diagnostics WHERE consultation_id = ? ORDER BY id");
$stmt->execute([$consultation_id]);
$diagnostics = $stmt->fetchAll();

// Calcul de l'âge
$age = '';
if (!empty($cons['date_naissance'])) {
    $dateNaissance = new DateTime($cons['date_naissance']);
    $aujourdhui    = new DateTime();
    $age = $dateNaissance->diff($aujourdhui)->y . ' Ans';
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>
<style>
    .consultation-wrapper { max-width:900px; margin:20px auto; padding:20px; background:#fff; border:1px solid #e2e8f0; border-radius:8px; box-shadow:0 4px 12px rgba(0,0,0,0.05); }
    .consultation-header { text-align:center; border-bottom:2px solid #2c3e50; padding-bottom:12px; margin-bottom:20px; }
    .consultation-header h1 { font-size:22pt; font-weight:700; text-transform:uppercase; color:#2c3e50; margin:0; }
    .consultation-header .subtitle { font-size:14pt; font-weight:400; color:#333; margin:4px 0 0; }
    .patient-card { display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px 20px; border:1px solid #d2d6dc; padding:15px; border-radius:6px; background:#f8fafc; margin-bottom:20px; }
    .patient-card .field { font-weight:600; color:#2c3e50; }
    .constantes-grid { display:grid; grid-template-columns:repeat(3, 1fr); gap:0; border:2px solid #2c3e50; border-radius:6px; overflow:hidden; margin-bottom:20px; }
    .constantes-cell { display:flex; align-items:center; padding:8px 12px; border:1px solid #2c3e50; background:#f0f6fb; min-height:50px; }
    .constantes-cell label { font-weight:700; color:#2c3e50; margin-right:8px; white-space:nowrap; }
    .constantes-cell input { flex:1; border:2px solid #3182ce; border-radius:4px; padding:4px 8px; background:#fff; }
    .diagnostic-row { display:flex; gap:8px; margin-bottom:8px; background:#f0f6fb; padding:6px; border-radius:4px; border:1px solid #3182ce; align-items:stretch; }
    .diagnostic-row input { flex:1; border:2px solid #3182ce; border-radius:4px; padding:6px 10px; background:#fff; }
    .diagnostic-row textarea { flex:2; border:2px solid #3182ce; border-radius:4px; padding:6px 10px; background:#fff; min-height:38px; resize:vertical; }
    .diagnostic-row .btn-remove { background:#e53e3e; color:#fff; border:none; border-radius:4px; width:36px; font-size:18px; cursor:pointer; flex-shrink:0; }
    .actions-bottom { display:flex; flex-wrap:wrap; gap:10px; margin-top:25px; padding-top:15px; border-top:1px solid #e2e8f0; justify-content:center; }
    .actions-bottom .btn { min-width:140px; }
    @media print { .no-print { display:none !important; } }
    .readonly-notice { background:#fff3cd; border:1px solid #ffeeba; padding:10px; border-radius:4px; margin-bottom:15px; text-align:center; font-weight:600; }
</style>
<div class="container">
    <div class="consultation-wrapper">
        <div class="consultation-header">
            <h1>HOPITAL MILITAIRE REGIONAL DE KIKWIT</h1>
            <div class="subtitle">Fiche de consultation N° : <?php echo htmlspecialchars($identifiant_consultation); ?></div>
        </div>
        <div style="display:flex; justify-content:space-between; margin-bottom:15px; font-weight:600;">
            <span>Statut actuel : <?php echo htmlspecialchars($cons['statut']); ?></span>
            <span>Date : <?php echo htmlspecialchars($cons['date_consultation']); ?></span>
        </div>

        <?php if ($readonly): ?>
            <div class="readonly-notice"><i class="fas fa-eye"></i> Consultation en lecture seule – Aucune modification possible.</div>
        <?php endif; ?>

        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>"><?php echo htmlspecialchars($flash['message']); ?></div>
        <?php endif; ?>

        <div class="patient-card">
            <div><span class="field">Nom :</span> <?php echo htmlspecialchars($cons['nom']); ?></div>
            <div><span class="field">Prénom :</span> <?php echo htmlspecialchars($cons['prenom']); ?></div>
            <div><span class="field">Postnom :</span> <?php echo htmlspecialchars($cons['postnom']); ?></div>
            <div><span class="field">Sexe :</span> <?php echo htmlspecialchars($cons['sexe']); ?></div>
            <div><span class="field">Âge :</span> <?php echo htmlspecialchars($age); ?></div>
            <div><span class="field">Type :</span> <?php echo htmlspecialchars($cons['type_patient']); ?></div>
        </div>

        <?php if ($readonly): ?>
            <!-- Affichage des constantes et diagnostics en lecture seule -->
            <div style="font-size:14pt; font-weight:700; margin-bottom:10px;">Constantes Vitales</div>
            <div class="constantes-grid" style="background:#f9f9f9;">
                <div class="constantes-cell"><label>TA :</label> <span><?php echo htmlspecialchars($constantes['tension_arterielle'] ?? '—'); ?></span></div>
                <div class="constantes-cell"><label>Pouls :</label> <span><?php echo htmlspecialchars($constantes['pouls'] ?? '—'); ?></span></div>
                <div class="constantes-cell"><label>FC :</label> <span><?php echo htmlspecialchars($constantes['frequence_cardiaque'] ?? '—'); ?></span></div>
                <div class="constantes-cell"><label>T° :</label> <span><?php echo htmlspecialchars($constantes['temperature'] ?? '—'); ?></span></div>
                <div class="constantes-cell"><label>Taille :</label> <span><?php echo htmlspecialchars($constantes['taille'] ?? '—'); ?></span></div>
                <div class="constantes-cell"><label>Poids :</label> <span><?php echo htmlspecialchars($constantes['poids'] ?? '—'); ?></span></div>
            </div>

            <div style="font-size:14pt; font-weight:700; margin-bottom:10px; margin-top:20px;">Diagnostics</div>
            <?php if (!empty($diagnostics)): ?>
                <?php foreach ($diagnostics as $d): ?>
                    <div class="diagnostic-row" style="background:#f9f9f9; border:1px solid #ddd;">
                        <div style="flex:1; padding:6px 10px; font-weight:bold;"><?php echo htmlspecialchars($d['intitule']); ?></div>
                        <div style="flex:2; padding:6px 10px;"><?php echo nl2br(htmlspecialchars($d['contenu'])); ?></div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>Aucun diagnostic enregistré.</p>
            <?php endif; ?>

            <div class="actions-bottom no-print" style="margin-top:20px;">
                <a href="index.php?module=medecin&action=recherche" class="btn btn-secondary">Retour recherche</a>
                <a href="index.php?module=medecin&action=historique&patient_id=<?php echo $patient_id; ?>" class="btn btn-info">Historique</a>
            </div>

        <?php else: ?>
            <!-- Mode édition (normal) -->
            <form method="post" id="consultationForm">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="consultation_id" value="<?php echo $consultation_id; ?>">

                <div style="font-size:14pt; font-weight:700; margin-bottom:10px;">Constantes Vitales</div>
                <div class="constantes-grid">
                    <div class="constantes-cell"><label>TA :</label><input type="text" name="tension_arterielle" value="<?php echo htmlspecialchars($constantes['tension_arterielle'] ?? ''); ?>"></div>
                    <div class="constantes-cell"><label>Pouls :</label><input type="number" name="pouls" value="<?php echo htmlspecialchars($constantes['pouls'] ?? ''); ?>"></div>
                    <div class="constantes-cell"><label>FC :</label><input type="number" name="frequence_cardiaque" value="<?php echo htmlspecialchars($constantes['frequence_cardiaque'] ?? ''); ?>"></div>
                    <div class="constantes-cell"><label>T° :</label><input type="number" step="0.1" name="temperature" value="<?php echo htmlspecialchars($constantes['temperature'] ?? ''); ?>"></div>
                    <div class="constantes-cell"><label>Taille :</label><input type="number" name="taille" value="<?php echo htmlspecialchars($constantes['taille'] ?? ''); ?>"></div>
                    <div class="constantes-cell"><label>Poids :</label><input type="number" step="0.1" name="poids" value="<?php echo htmlspecialchars($constantes['poids'] ?? ''); ?>"></div>
                </div>

                <div style="font-size:14pt; font-weight:700; margin-bottom:10px;">Diagnostics</div>
                <div id="diagnosticsContainer">
                    <?php if (!empty($diagnostics)): foreach ($diagnostics as $d): ?>
                    <div class="diagnostic-row">
                        <input type="text" name="intitule[]" placeholder="Intitulé" value="<?php echo htmlspecialchars($d['intitule']); ?>" required>
                        <textarea name="contenu[]" placeholder="Contenu du diagnostic" required><?php echo htmlspecialchars($d['contenu']); ?></textarea>
                        <button type="button" onclick="removeRow(this)" class="btn-remove">✕</button>
                    </div>
                    <?php endforeach; else: ?>
                    <div class="diagnostic-row">
                        <input type="text" name="intitule[]" placeholder="Intitulé" required>
                        <textarea name="contenu[]" placeholder="Contenu du diagnostic" required></textarea>
                        <button type="button" onclick="removeRow(this)" class="btn-remove">✕</button>
                    </div>
                    <?php endif; ?>
                </div>
                <button type="button" onclick="addDiagnosticRow()" class="btn btn-sm btn-success" style="margin-top:6px;">➕ Ajouter un diagnostic</button>

                <!-- Choix du statut visible uniquement si la consultation est "en_cours" -->
                <div class="form-group no-print" style="margin-top:20px;">
                    <?php if ($cons['statut'] === 'en_cours'): ?>
                        <label for="statut_choix" style="font-weight:700;">Modifier le statut :</label>
                        <select name="statut_choix" id="statut_choix" style="padding:8px 12px; border-radius:4px; border:1px solid #d2d6dc; width:200px;">
                            <option value="en_cours" selected>En cours</option>
                            <option value="terminer">Terminer</option>
                            <option value="annuler">Annuler</option>
                        </select>
                    <?php else: ?>
                        <span style="font-style:italic; color:#718096;">L'enregistrement des diagnostics fera passer la consultation en cours.</span>
                    <?php endif; ?>
                </div>

                <div class="actions-bottom no-print">
                    <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
                    <a href="index.php?module=medecin&action=prescription_examens&consultation_id=<?php echo $consultation_id; ?>" class="btn btn-info">Prescrire examens</a>
                    <a href="index.php?module=medecin&action=ordonnance&consultation_id=<?php echo $consultation_id; ?>" class="btn btn-success">Prescrire ordonnance</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>