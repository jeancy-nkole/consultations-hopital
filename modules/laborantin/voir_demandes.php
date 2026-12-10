<?php

// Inclusion du fichier d'authentification (vérifie que l'utilisateur est connecté et a le rôle 'laborantin')
require_once __DIR__ . '/../../includes/auth.php';
// Définition du rôle requis (laborantin)
$required_role = 'laborantin';
// Inclusion de la connexion à la base de données (objet $pdo)
require_once __DIR__ . '/../../config/db.php';

// Récupération de l'ID de la consultation depuis l'URL
$consultation_id = $_GET['consultation_id'] ?? 0;
if (!$consultation_id) {
    header('Location: index.php?module=laborantin&action=demandes');
    exit;
}

// Récupération des informations de la consultation et du patient
$stmt = $pdo->prepare("SELECT c.id as consultation_id, c.identifiant_consultation, c.date_consultation,
                              p.id as patient_id, p.nom, p.prenom, p.identifiant_unique,
                              u.id as medecin_id, u.nom as med_nom, u.prenom as med_prenom
                       FROM consultations c
                       JOIN patients p ON c.patient_id = p.id
                       LEFT JOIN users u ON c.user_medecin_id = u.id
                       WHERE c.id = ?");
$stmt->execute([$consultation_id]);
$info = $stmt->fetch();
if (!$info) {
    header('Location: index.php?module=laborantin&action=demandes');
    exit;
}

// Récupération des examens prescrits avec leurs résultats éventuels
$stmt = $pdo->prepare("SELECT e.id, e.libelle, e.type_examen, e.statut,
                              r.valeur, r.unite, r.reference, r.commentaire, r.date_resultat
                       FROM examens_prescrits e
                       LEFT JOIN resultats_examens r ON e.id = r.examen_id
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
    /* Styles CSS pour la page de détail des demandes */
    .info-panel { background: #f8fafc; border-radius: 8px; padding: 15px; margin-bottom: 25px; border-left: 4px solid #3182ce; }
    .examen-row { display: flex; align-items: center; padding: 10px; border-bottom: 1px solid #e2e8f0; }
    .examen-row:last-child { border-bottom: none; }
    .examen-row .checkbox { margin-right: 15px; }
    .examen-row .libelle { flex: 2; font-weight: 500; }
    .examen-row .type { flex: 1; color: #718096; }
    .examen-row .statut { flex: 1; }
    .examen-row .resultat { flex: 2; font-size: 0.9rem; background: #f7fafc; padding: 5px 10px; border-radius: 4px; }
    .examen-row .actions { flex: 0.5; text-align: right; }
    .statut-badge { display: inline-block; padding: 2px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
    .statut-badge.en_attente { background: #fefcbf; color: #975a16; }
    .statut-badge.en_cours { background: #bee3f8; color: #2a4365; }
    .statut-badge.realise { background: #c6f6d5; color: #22543d; }
    .actions-bottom { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 20px; padding-top: 15px; border-top: 1px solid #e2e8f0; }
    .btn-group { display: flex; gap: 10px; flex-wrap: wrap; }
    .select-all { margin-bottom: 10px; }
    .btn-saisir { background: #3182ce; color: white; }
    .btn-saisir:hover { background: #2b6cb0; }
    #printFrame { width: 0; height: 0; border: 0; }
    @media print { .no-print { display: none !important; } }
</style>
<div class="container" style="max-width: 950px;">
    <div class="page-header">
        <h2><i class="fas fa-list"></i> Détail des demandes</h2>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?php echo $flash['type']; ?>"><?php echo htmlspecialchars($flash['message']); ?></div>
    <?php endif; ?>

    <!-- Informations de la consultation -->
    <div class="info-panel">
        <strong>Consultation :</strong> <?php echo htmlspecialchars($info['identifiant_consultation']); ?> (<?php echo $info['date_consultation']; ?>)<br>
        <strong>Patient :</strong> <?php echo htmlspecialchars($info['nom'] . ' ' . $info['prenom']); ?> (<?php echo $info['identifiant_unique']; ?>)<br>
        <strong>Médecin :</strong> <?php echo htmlspecialchars($info['med_nom'] . ' ' . $info['med_prenom']); ?>
    </div>

    <?php if (empty($examens)): ?>
        <div class="alert alert-info">Aucun examen pour cette consultation.</div>
    <?php else: ?>
        <!-- Formulaire avec cible = iframe pour l'impression -->
        <form method="post" action="index.php?module=laborantin&action=imprimer_demandes_selectionnees" target="printFrame">
            <input type="hidden" name="consultation_id" value="<?php echo $consultation_id; ?>">
            <div class="select-all no-print">
                <label><input type="checkbox" id="selectAll" onclick="toggleAll(this)"> Tout sélectionner</label>
            </div>
            <div style="background: white; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.06); overflow: hidden;">
                <!-- En-tête du tableau -->
                <div style="display: flex; font-weight: 600; background: #f7fafc; padding: 10px; border-bottom: 2px solid #e2e8f0;">
                    <div style="flex: 0 0 40px;" class="no-print"></div>
                    <div style="flex: 2;">Examen</div>
                    <div style="flex: 1;">Type</div>
                    <div style="flex: 1;">Statut</div>
                    <div style="flex: 2;">Résultat / Action</div>
                </div>
                <?php foreach ($examens as $e): ?>
                    <div class="examen-row">
                        <div class="checkbox no-print">
                            <input type="checkbox" name="examen_ids[]" value="<?php echo $e['id']; ?>">
                        </div>
                        <div class="libelle"><?php echo htmlspecialchars($e['libelle']); ?></div>
                        <div class="type"><?php echo $e['type_examen']; ?></div>
                        <div class="statut">
                            <span class="statut-badge <?php echo $e['statut']; ?>"><?php echo $e['statut']; ?></span>
                        </div>
                        <div class="resultat">
                            <?php if ($e['statut'] === 'realise' && !empty($e['valeur'])): ?>
                                <strong>Valeur :</strong> <?php echo htmlspecialchars($e['valeur']); ?> <?php echo htmlspecialchars($e['unite'] ?? ''); ?>
                                <?php if (!empty($e['reference'])): ?><br><strong>Réf :</strong> <?php echo htmlspecialchars($e['reference']); ?><?php endif; ?>
                                <?php if (!empty($e['commentaire'])): ?><br><strong>Commentaire :</strong> <?php echo nl2br(htmlspecialchars($e['commentaire'])); ?><?php endif; ?>
                            <?php elseif ($e['statut'] === 'en_cours' || $e['statut'] === 'en_attente'): ?>
                                <a href="index.php?module=laborantin&action=saisie_resultats&examen_id=<?php echo $e['id']; ?>" class="btn btn-sm btn-saisir no-print">Saisir</a>
                                <span class="no-print" style="display:none;">En attente</span>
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
                    <a href="index.php?module=laborantin&action=demandes" class="btn btn-secondary">Retour</a>
                </div>
            </div>
        </form>
        <!-- Iframe cachée pour l'impression -->
        <iframe id="printFrame" name="printFrame"></iframe>
    <?php endif; ?>
</div>
<script>
// Fonction pour sélectionner/désélectionner toutes les cases
function toggleAll(source) {
    document.querySelectorAll('input[name="examen_ids[]"]').forEach(cb => cb.checked = source.checked);
}
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>