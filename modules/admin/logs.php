<?php
// Inclusion du fichier d'authentification (vérifie que l'utilisateur est connecté et a le rôle 'admin')
require_once __DIR__ . '/../../includes/auth.php';
// Définition du rôle requis (admin)
$required_role = 'admin';
// Inclusion de la connexion à la base de données (objet $pdo)
require_once __DIR__ . '/../../config/db.php';
// Récupération des 100 derniers logs avec les informations de l'utilisateur
$stmt = $pdo->query("SELECT l.*, u.username, u.nom, u.prenom FROM logs l LEFT JOIN users u ON l.user_id = u.id ORDER BY l.created_at DESC LIMIT 100");
$logs = $stmt->fetchAll();
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>
<div class="container">
    <div class="page-header"><h2><i class="fas fa-file-alt"></i> Logs système</h2></div>
    <div class="table-wrapper">
        <table class="table">
            <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Détails</th><th>IP</th></tr></thead>
            <tbody>
                <?php foreach($logs as $log): ?>
                <tr>
                    <td><?php echo $log['created_at']; ?></td>
                    <td><?php echo htmlspecialchars($log['username'] ?? 'Inconnu'); ?></td>
                    <td><?php echo htmlspecialchars($log['action']); ?></td>
                    <td><?php echo htmlspecialchars($log['details']); ?></td>
                    <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>