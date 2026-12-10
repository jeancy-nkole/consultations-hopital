<?php

require_once __DIR__ . '/../../includes/auth.php';
$required_role = 'medecin';
require_once __DIR__ . '/../../config/db.php';

// Récupérer le service du médecin connecté
$stmt = $pdo->prepare("SELECT service FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$medecinService = $stmt->fetchColumn();

// Filtres éventuels
$search = $_GET['search'] ?? '';
$date_debut = $_GET['date_debut'] ?? '';
$date_fin = $_GET['date_fin'] ?? '';

// Construction de la requête pour récupérer les résultats avec les informations nécessaires
$sql = "SELECT r.id as resultat_id, r.valeur, r.unite, r.reference, r.commentaire, r.date_resultat,
               e.id as examen_id, e.libelle, e.type_examen,
               c.id as consultation_id, c.identifiant_consultation, c.date_consultation,
               p.id as patient_id, p.identifiant_unique, p.nom, p.prenom, p.postnom,
               u.nom as med_nom, u.prenom as med_prenom,
               lab.nom as lab_nom, lab.prenom as lab_prenom
        FROM resultats_examens r
        JOIN examens_prescrits e ON r.examen_id = e.id
        JOIN consultations c ON e.consultation_id = c.id
        JOIN patients p ON c.patient_id = p.id
        LEFT JOIN users u ON c.user_medecin_id = u.id
        LEFT JOIN users lab ON r.user_laborantin_id = lab.id
        WHERE 1=1";

$params = [];

if ($medecinService) {
    $sql .= " AND c.service = ?";
    $params[] = $medecinService;
}

if (!empty($search)) {
    $sql .= " AND (p.nom LIKE ? OR p.prenom LIKE ? OR p.identifiant_unique LIKE ?)";
    $term = "%$search%";
    $params = array_merge($params, [$term, $term, $term]);
}

if (!empty($date_debut)) {
    $sql .= " AND DATE(r.date_resultat) >= ?";
    $params[] = $date_debut;
}

if (!empty($date_fin)) {
    $sql .= " AND DATE(r.date_resultat) <= ?";
    $params[] = $date_fin;
}

$sql .= " ORDER BY c.date_consultation DESC, c.id DESC, r.date_resultat DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Regroupement par consultation
$consultations = [];
foreach ($rows as $row) {
    $cid = $row['consultation_id'];
    if (!isset($consultations[$cid])) {
        $consultations[$cid] = [
            'consultation_id' => $cid,
            'identifiant_consultation' => $row['identifiant_consultation'],
            'date_consultation' => $row['date_consultation'],
            'patient_id' => $row['patient_id'],
            'identifiant_unique' => $row['identifiant_unique'],
            'nom' => $row['nom'],
            'prenom' => $row['prenom'],
            'postnom' => $row['postnom'],
            'med_nom' => $row['med_nom'],
            'med_prenom' => $row['med_prenom'],
            'examens' => []
        ];
    }
    $consultations[$cid]['examens'][] = [
        'libelle' => $row['libelle'],
        'valeur' => $row['valeur'],
        'unite' => $row['unite'],
        'reference' => $row['reference'],
        'commentaire' => $row['commentaire'],
        'date_resultat' => $row['date_resultat'],
        'lab_nom' => $row['lab_nom'],
        'lab_prenom' => $row['lab_prenom']
    ];
}

// Gestion flash
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>
<style>
    .resultats-wrapper { max-width: 1200px; margin: 20px auto; }
    .filter-bar { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 20px; align-items: center; }
    .filter-bar input, .filter-bar select { padding: 8px 12px; border: 1px solid #d2d6dc; border-radius: 4px; }
    
    .consultation-card {
        background: #ffffff;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        padding: 20px 25px;
        margin-bottom: 25px;
        border-left: 6px solid var(--primary);
        transition: all 0.3s ease;
    }
    .consultation-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 30px rgba(0,0,0,0.12);
    }
    
    .consultation-card .patient-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        margin-bottom: 12px;
        padding-bottom: 10px;
        border-bottom: 2px solid #e2e8f0;
    }
    .consultation-card .patient-name {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--primary-dark);
    }
    .consultation-card .patient-id {
        font-size: 0.9rem;
        color: var(--text-muted);
        font-weight: 400;
    }
    .consultation-card .consultation-meta {
        font-size: 0.9rem;
        color: var(--text-muted);
        margin-top: 4px;
    }
    .consultation-card .consultation-meta strong {
        color: var(--text-dark);
    }
    .consultation-card .consultation-date {
        background: var(--bg);
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.85rem;
        color: var(--text-muted);
    }

    .examen-item {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        padding: 12px 0;
        border-bottom: 1px solid #edf2f7;
    }
    .examen-item:last-child {
        border-bottom: none;
    }
    .examen-item .libelle {
        flex: 2;
        min-width: 180px;
        font-weight: 600;
        color: var(--text-dark);
    }
    .examen-item .valeur {
        flex: 1;
        min-width: 120px;
    }
    .examen-item .valeur strong {
        color: var(--primary);
    }
    .examen-item .reference {
        flex: 1;
        min-width: 120px;
        color: var(--text-muted);
    }
    .examen-item .laborantin {
        flex: 1;
        min-width: 150px;
        color: var(--text-muted);
        font-size: 0.9rem;
    }
    .examen-item .commentaire {
        width: 100%;
        font-style: italic;
        color: #555;
        background: #f7fafc;
        padding: 8px 12px;
        border-radius: 6px;
        margin-top: 4px;
        border-left: 3px solid var(--accent);
    }

    @media print {
        .no-print { display: none !important; }
        .consultation-card { border: 1px solid #000; box-shadow: none; }
        .consultation-card .patient-header { border-bottom: 1px solid #000; }
        .examen-item { border-bottom: 1px solid #ddd; }
    }
</style>
<div class="container resultats-wrapper">
    <div class="page-header">
        <h2><i class="fas fa-flask"></i> Résultats d'examens</h2>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?php echo $flash['type']; ?>"><?php echo htmlspecialchars($flash['message']); ?></div>
    <?php endif; ?>

    <div class="filter-bar no-print">
        <form method="get" style="display: flex; flex-wrap: wrap; gap: 10px; width: 100%;">
            <input type="text" name="search" placeholder="Patient (nom, prénom, ID)" value="<?php echo htmlspecialchars($search); ?>" style="flex: 1; min-width: 200px;">
            <input type="date" name="date_debut" title="Date min" value="<?php echo htmlspecialchars($date_debut); ?>" placeholder="Date début">
            <input type="date" name="date_fin" title="Date max" value="<?php echo htmlspecialchars($date_fin); ?>" placeholder="Date fin">
            <button type="submit" class="btn btn-primary">Filtrer</button>
            <a href="index.php?module=medecin&action=resultats" class="btn btn-secondary">Réinitialiser</a>
        </form>
    </div>

    <?php if (empty($consultations)): ?>
        <div class="alert alert-info">Aucun résultat d'examen trouvé.</div>
    <?php else: ?>
        <div class="consultations-list">
            <?php foreach ($consultations as $cid => $c): ?>
                <div class="consultation-card">
                    <div class="patient-header">
                        <div>
                            <span class="patient-name">
                                <?php echo htmlspecialchars($c['nom'] . ' ' . $c['prenom']); ?>
                                <span class="patient-id">(<?php echo htmlspecialchars($c['identifiant_unique']); ?>)</span>
                            </span>
                            <div class="consultation-meta">
                                <strong>N° consultation :</strong> <?php echo htmlspecialchars($c['identifiant_consultation']); ?>
                                <?php if ($c['med_nom']): ?>
                                    | <strong>Médecin :</strong> <?php echo htmlspecialchars($c['med_nom'] . ' ' . $c['med_prenom']); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <span class="consultation-date"><?php echo $c['date_consultation']; ?></span>
                    </div>

                    <?php if (!empty($c['examens'])): ?>
                        <div class="examens-list">
                            <?php foreach ($c['examens'] as $e): ?>
                                <div class="examen-item">
                                    <span class="libelle"><?php echo htmlspecialchars($e['libelle']); ?></span>
                                    <span class="valeur"><strong>Valeur :</strong> <?php echo htmlspecialchars($e['valeur']); ?> <?php echo htmlspecialchars($e['unite'] ?? ''); ?></span>
                                    <?php if (!empty($e['reference'])): ?>
                                        <span class="reference">Réf : <?php echo htmlspecialchars($e['reference']); ?></span>
                                    <?php endif; ?>
                                    <span class="laborantin">Laborantin : <?php echo htmlspecialchars($e['lab_nom'] . ' ' . $e['lab_prenom']); ?></span>
                                    <?php if (!empty($e['commentaire'])): ?>
                                        <div class="commentaire"><?php echo nl2br(htmlspecialchars($e['commentaire'])); ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="color: #a0aec0;">Aucun examen avec résultat pour cette consultation.</p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>