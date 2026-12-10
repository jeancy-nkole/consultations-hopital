<?php

require_once __DIR__ . '/../../includes/auth.php';
$required_role = 'medecin';
require_once __DIR__ . '/../../config/db.php';

$consultation_id = $_GET['consultation_id'] ?? 0;
if (!$consultation_id) {
    header('Location: index.php?module=medecin&action=recherche');
    exit;
}

// Récupérer le service du médecin
$stmt = $pdo->prepare("SELECT service FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$medecinService = $stmt->fetchColumn();

// Récupération des informations de la consultation et du patient
$stmt = $pdo->prepare("SELECT c.id as consultation_id, c.date_consultation, c.identifiant_consultation, c.service,
                              p.id as patient_id, p.nom, p.prenom, p.identifiant_unique
                       FROM consultations c
                       JOIN patients p ON c.patient_id = p.id
                       WHERE c.id = ?");
$stmt->execute([$consultation_id]);
$info = $stmt->fetch();
if (!$info || ($medecinService && $info['service'] !== $medecinService)) {
    $_SESSION['flash'] = ['type' => 'danger', 'message' => "Vous n'êtes pas autorisé à voir les résultats de cette consultation."];
    header('Location: index.php?module=medecin&action=recherche');
    exit;
}

// Récupération des examens avec leurs résultats et le laborantin
$stmt = $pdo->prepare("SELECT e.id as examen_id, e.libelle, e.type_examen, e.statut,
                              r.valeur, r.unite, r.reference, r.commentaire, r.date_resultat,
                              lab.nom as lab_nom, lab.prenom as lab_prenom
                       FROM examens_prescrits e
                       LEFT JOIN resultats_examens r ON e.id = r.examen_id
                       LEFT JOIN users lab ON r.user_laborantin_id = lab.id
                       WHERE e.consultation_id = ?
                       ORDER BY FIELD(e.statut, 'en_attente', 'en_cours', 'realise'), e.id");
$stmt->execute([$consultation_id]);
$examens = $stmt->fetchAll();

// Gestion des messages flash
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>
<style>
    .info-panel { background: #f8fafc; border-radius: 8px; padding: 15px; margin-bottom: 25px; border-left: 4px solid #3182ce; }
    .examen-row { display: flex; align-items: center; padding: 10px; border-bottom: 1px solid #e2e8f0; }
    .examen-row:last-child { border-bottom: none; }
    .examen-row .checkbox { margin-right: 15px; }
    .examen-row .libelle { flex: 2; font-weight: 500; }
    .examen-row .statut { flex: 1; }
    .examen-row .resultat { flex: 3; font-size: 0.9rem; background: #f7fafc; padding: 5px 10px; border-radius: 4px; }
    .statut-badge { display: inline-block; padding: 2px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
    .statut-badge.en_attente { background: #fefcbf; color: #975a16; }
    .statut-badge.en_cours { background: #bee3f8; color: #2a4365; }
    .statut-badge.realise { background: #c6f6d5; color: #22543d; }
    .actions-bottom { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 20px; padding-top: 15px; border-top: 1px solid #e2e8f0; }
    .btn-group { display: flex; gap: 10px; flex-wrap: wrap; }
    .select-all { margin-bottom: 10px; }
    #printFrame { width: 0; height: 0; border: 0; }
    @media print { .no-print { display: none !important; } }
</style>
<div class="container" style="max-width: 950px;">
    <div class="page-header">
        <h2><i class="fas fa-flask"></i> Résultats d'examens</h2>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?php echo $flash['type']; ?>"><?php echo htmlspecialchars($flash['message']); ?></div>
    <?php endif; ?>

    <div class="info-panel">
        <strong>Patient :</strong> <?php echo htmlspecialchars($info['nom'] . ' ' . $info['prenom']); ?> (<?php echo $info['identifiant_unique']; ?>)<br>
        <strong>Consultation :</strong> <?php echo $info['identifiant_consultation']; ?> du <?php echo $info['date_consultation']; ?>
    </div>

    <?php if (empty($examens)): ?>
        <div class="alert alert-info">Aucun résultat disponible pour cette consultation.</div>
    <?php else: ?>
        <form method="post" action="index.php?module=medecin&action=imprimer_resultats_selectionnes" target="printFrame">
            <input type="hidden" name="consultation_id" value="<?php echo $consultation_id; ?>">
            <div class="select-all no-print">
                <label><input type="checkbox" id="selectAll" onclick="toggleAll(this)"> Tout sélectionner</label>
            </div>
            <div style="background: white; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.06); overflow: hidden;">
                <div style="display: flex; font-weight: 600; background: #f7fafc; padding: 10px; border-bottom: 2px solid #e2e8f0;">
                    <div style="flex: 0 0 40px;" class="no-print"></div>
                    <div style="flex: 2;">Examen</div>
                    <div style="flex: 1;">Statut</div>
                    <div style="flex: 3;">Résultat</div>
                </div>
                <?php foreach ($examens as $e): ?>
                    <div class="examen-row">
                        <div class="checkbox no-print">
                            <input type="checkbox" name="examen_ids[]" value="<?php echo $e['examen_id']; ?>">
                        </div>
                        <div class="libelle"><?php echo htmlspecialchars($e['libelle']); ?></div>
                        <div class="statut">
                            <span class="statut-badge <?php echo $e['statut']; ?>"><?php echo $e['statut']; ?></span>
                        </div>
                        <div class="resultat">
                            <?php if ($e['statut'] === 'realise' && !empty($e['valeur'])): ?>
                                <strong>Valeur :</strong> <?php echo htmlspecialchars($e['valeur']); ?> <?php echo htmlspecialchars($e['unite'] ?? ''); ?>
                                <?php if (!empty($e['reference'])): ?><br><strong>Réf :</strong> <?php echo htmlspecialchars($e['reference']); ?><?php endif; ?>
                                <?php if (!empty($e['commentaire'])): ?><br><strong>Commentaire :</strong> <?php echo nl2br(htmlspecialchars($e['commentaire'])); ?><?php endif; ?>
                                <?php if (!empty($e['lab_nom'])): ?><br><small>Laborantin : <?php echo htmlspecialchars($e['lab_nom'] . ' ' . $e['lab_prenom']); ?></small><?php endif; ?>
                                <br><small>Résultat du <?php echo $e['date_resultat']; ?></small>
                            <?php else: ?>
                                <span style="color: #a0aec0;">Non encore réalisé</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="actions-bottom no-print">
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary" onclick="setTimeout(function(){ document.getElementById('printFrame').contentWindow.print(); }, 500);">🖨️ Imprimer les sélectionnés</button>
                    <a href="index.php?module=medecin&action=historique&patient_id=<?php echo $info['patient_id']; ?>" class="btn btn-secondary">Retour</a>
                </div>
            </div>
        </form>
        <!-- Iframe cachée pour l'impression -->
        <iframe id="printFrame" name="printFrame"></iframe>
    <?php endif; ?>
</div>
<script>
function toggleAll(source) {
    document.querySelectorAll('input[name="examen_ids[]"]').forEach(cb => cb.checked = source.checked);
}
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>