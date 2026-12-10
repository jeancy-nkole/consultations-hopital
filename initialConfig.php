<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php'; // <-- AJOUT

// Vérifier si un admin existe déjà
$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND deleted_at IS NULL");
if ($stmt->fetchColumn() > 0) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$message = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $nom = trim($_POST['nom'] ?? '');
    $postnom = trim($_POST['postnom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');

    if (empty($username) || empty($password) || empty($nom) || empty($postnom) || empty($prenom)) {
        $error = 'Tous les champs obligatoires doivent être remplis.';
    } elseif ($password !== $confirm) {
        $error = 'Les mots de passe ne correspondent pas.';
    } elseif (strlen($password) < 6) {
        $error = 'Le mot de passe doit contenir au moins 6 caractères.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND deleted_at IS NULL");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $error = 'Ce nom d\'utilisateur est déjà utilisé.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role, nom, postnom, prenom, email, telephone, actif) VALUES (?, ?, 'admin', ?, ?, ?, ?, ?, 1)");
            $stmt->execute([$username, $hash, $nom, $postnom, $prenom, $email, $telephone]);
            // Récupérer l'ID du nouvel admin
            $adminId = $pdo->lastInsertId();
            logAction($pdo, $adminId, "Configuration initiale", "Premier administrateur créé: $username"); // <-- AJOUT
            $message = 'Administrateur créé avec succès. Redirection vers la connexion...';
            header('refresh:3;url=login.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuration initiale – <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>css/style.css">
</head>
<body>
    <div class="container" style="max-width:600px; margin-top:50px;">
        <div class="card" style="border-left:5px solid var(--primary);">
            <h2 style="text-align:center;">Configuration initiale</h2>
            <p style="text-align:center; color:var(--text-muted);">Création du premier administrateur</p>
            <?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <?php if (!$message): ?>
            <form method="post">
                <div class="form-group"><label>Nom d'utilisateur *</label><input type="text" name="username" required></div>
                <div class="form-group"><label>Mot de passe * (min 6)</label><input type="password" name="password" required></div>
                <div class="form-group"><label>Confirmer le mot de passe *</label><input type="password" name="confirm_password" required></div>
                <div class="form-row">
                    <div class="form-group"><label>Nom *</label><input type="text" name="nom" required></div>
                    <div class="form-group"><label>Postnom *</label><input type="text" name="postnom" required></div>
                    <div class="form-group"><label>Prénom *</label><input type="text" name="prenom" required></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Email</label><input type="email" name="email"></div>
                    <div class="form-group"><label>Téléphone</label><input type="text" name="telephone"></div>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Créer l'administrateur</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>