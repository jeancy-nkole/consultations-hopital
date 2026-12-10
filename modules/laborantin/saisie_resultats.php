<?php

// Inclusion du fichier d'authentification (vérifie que l'utilisateur est connecté et a le rôle 'laborantin')
require_once __DIR__ . '/../../includes/auth.php';
// Définition du rôle requis (laborantin)
$required_role = 'laborantin';
// Inclusion de la connexion à la base de données (objet $pdo)
require_once __DIR__ . '/../../config/db.php';
// Inclusion des fonctions utilitaires (logAction)
require_once __DIR__ . '/../../includes/functions.php';
// functions.php déjà inclus

// Récupération de l'ID de l'examen depuis l'URL
$examen_id = $_GET['examen_id'] ?? 0;
// Si aucun ID n'est fourni, redirection vers la liste des demandes
if (!$examen_id) {
    header('Location: index.php?module=laborantin&action=demandes');
    exit;
}

// Récupération des informations de l'examen, du patient et de la consultation
$stmt = $pdo->prepare("SELECT e.*, c.patient_id, p.nom, p.prenom, p.identifiant_unique, p.date_naissance, p.sexe, 
                              c.identifiant_consultation, c.date_consultation, c.id as consultation_id
                       FROM examens_prescrits e
                       JOIN consultations c ON e.consultation_id = c.id
                       JOIN patients p ON c.patient_id = p.id
                       WHERE e.id = ?");
$stmt->execute([$examen_id]);
$examen = $stmt->fetch();
// Si l'examen n'existe pas ou est déjà réalisé, redirection avec un message
if (!$examen || $examen['statut'] === 'realise') {
    $_SESSION['flash'] = ['type' => 'warning', 'message' => "Cet examen a déjà été réalisé."];
    header('Location: index.php?module=laborantin&action=voir_demandes&consultation_id=' . $examen['consultation_id']);
    exit;
}

// Traitement du formulaire de saisie
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérification du token CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Attaque CSRF détectée');
    }
    // Récupération des champs du formulaire
    $valeur = trim($_POST['valeur'] ?? '');
    $unite = trim($_POST['unite'] ?? '');
    $reference = trim($_POST['reference'] ?? '');
    $commentaire = trim($_POST['commentaire'] ?? '');
    // Validation : la valeur est obligatoire
    if (empty($valeur)) {
        $error = "La valeur du résultat est obligatoire.";
    } else {
        // Insertion du résultat dans la table resultats_examens
        $stmt = $pdo->prepare("INSERT INTO resultats_examens (examen_id, user_laborantin_id, valeur, unite, reference, commentaire) 
                               VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$examen_id, $_SESSION['user_id'], $valeur, $unite, $reference, $commentaire]);
        // Mise à jour du statut de l'examen à 'realise'
        $pdo->prepare("UPDATE examens_prescrits SET statut = 'realise' WHERE id = ?")->execute([$examen_id]);
        
        // Notification au médecin traitant
        $stmt = $pdo->prepare("SELECT user_medecin_id FROM consultations WHERE id = ?");
        $stmt->execute([$examen['consultation_id']]);
        $med_id = $stmt->fetchColumn();
        if ($med_id) {
            $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type_notification, message) VALUES (?, 'nouveau_resultat', ?)");
            $stmt->execute([$med_id, "Résultats disponibles pour l'examen : " . $examen['libelle']]);
        }
        
        // Journalisation de l'action
        logAction($pdo, $_SESSION['user_id'], "Saisie résultat examen", "Examen ID: $examen_id, Libellé: {$examen['libelle']}, Valeur: $valeur");
        
        // Message flash de succès
        $_SESSION['flash'] = ['type' => 'success', 'message' => "Résultat enregistré avec succès."];
        
        // Redirection vers la page de détail de la consultation
        header('Location: index.php?module=laborantin&action=voir_demandes&consultation_id=' . $examen['consultation_id']);
        exit;
    }
}

// Génération du token CSRF pour le formulaire
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Calcul de l'âge du patient
$age = (new DateTime($examen['date_naissance']))->diff(new DateTime())->y;
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>
<style>
    /* Styles CSS pour la page de saisie des résultats */
    .saisie-wrapper { max-width: 700px; margin: 20px auto; }
    .info-panel { background: #f8fafc; border-radius: 8px; padding: 20px; margin-bottom: 25px; border-left: 4px solid #3182ce; }
    .info-panel .row { display: flex; flex-wrap: wrap; gap: 20px; }
    .info-panel .row > div { flex: 1; min-width: 150px; }
    .info-panel strong { color: #2c3e50; }
    .form-card { background: #fff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); padding: 25px; }
    .form-card h3 { margin-top: 0; border-bottom: 2px solid #e2e8f0; padding-bottom: 10px; margin-bottom: 20px; color: #2c3e50; }
    .btn-group { display: flex; gap: 10px; margin-top: 25px; }
    @media print { .no-print { display: none !important; } }
</style>
<div class="container saisie-wrapper">
    <div class="page-header">
        <h2><i class="fas fa-edit"></i> Saisie des résultats</h2>
    </div>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- Informations du patient et de l'examen -->
    <div class="info-panel">
        <div class="row">
            <div>
                <strong>Patient :</strong> <?php echo htmlspecialchars($examen['nom'] . ' ' . $examen['prenom']); ?><br>
                <strong>ID :</strong> <?php echo htmlspecialchars($examen['identifiant_unique']); ?>
            </div>
            <div>
                <strong>Âge / Sexe :</strong> <?php echo $age; ?> ans / <?php echo $examen['sexe']; ?><br>
                <strong>N° consultation :</strong> <?php echo htmlspecialchars($examen['identifiant_consultation']); ?>
            </div>
            <div>
                <strong>Examen :</strong> <?php echo htmlspecialchars($examen['libelle']); ?><br>
                <strong>Type :</strong> <?php echo $examen['type_examen']; ?>
            </div>
        </div>
    </div>

    <!-- Formulaire de saisie -->
    <div class="form-card">
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <div class="form-group">
                <label for="valeur">Valeur du résultat *</label>
                <input type="text" id="valeur" name="valeur" required placeholder="Ex: 12.5, Positif, Négatif...">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="unite">Unité</label>
                    <input type="text" id="unite" name="unite" placeholder="Ex: mg/dL, UI/L, ...">
                </div>
                <div class="form-group">
                    <label for="reference">Référence / Norme</label>
                    <input type="text" id="reference" name="reference" placeholder="Ex: 0-10, < 100, ...">
                </div>
            </div>
            <div class="form-group">
                <label for="commentaire">Commentaire</label>
                <textarea id="commentaire" name="commentaire" rows="3" placeholder="Observations, interprétation..."></textarea>
            </div>
            <div class="btn-group no-print">
                <button type="submit" class="btn btn-primary">Enregistrer le résultat</button>
                <a href="index.php?module=laborantin&action=voir_demandes&consultation_id=<?php echo $examen['consultation_id']; ?>" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>