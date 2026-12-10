<?php
require_once __DIR__ . '/../../includes/auth.php';
$required_role = 'admin';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';
$services = include __DIR__ . '/../../config/services.php';

// Traitement des actions POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die('Attaque CSRF détectée');
    }
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';
    $service = trim($_POST['service'] ?? '');
    $nom = trim($_POST['nom'] ?? '');
    $postnom = trim($_POST['postnom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $errors = [];

    if (empty($username)) $errors[] = "Nom d'utilisateur obligatoire.";
    if (empty($nom) || empty($postnom) || empty($prenom)) $errors[] = "Nom, postnom et prénom obligatoires.";
    if (!in_array($role, ['infirmier','medecin','laborantin','admin'])) $errors[] = "Rôle invalide.";
    if ($role === 'medecin' && empty($service)) $errors[] = "Le service est obligatoire pour un médecin.";
    if ($action === 'add' && empty($password)) $errors[] = "Mot de passe obligatoire pour un nouvel utilisateur.";
    if (!empty($username)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ? AND deleted_at IS NULL");
        $stmt->execute([$username, $id]);
        if ($stmt->fetch()) $errors[] = "Ce nom d'utilisateur est déjà utilisé.";
    }
    if (empty($errors)) {
        if ($action === 'add') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role, service, nom, postnom, prenom, email, telephone, actif) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([$username, $hash, $role, $service, $nom, $postnom, $prenom, $email, $telephone]);
            $newId = $pdo->lastInsertId();
            logAction($pdo, $_SESSION['user_id'], "Ajout utilisateur", "ID: $newId, Username: $username, Rôle: $role, Service: $service");
        } elseif ($action === 'edit' && $id > 0) {
            if (!empty($password)) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET username = ?, password_hash = ?, role = ?, service = ?, nom = ?, postnom = ?, prenom = ?, email = ?, telephone = ? WHERE id = ?");
                $stmt->execute([$username, $hash, $role, $service, $nom, $postnom, $prenom, $email, $telephone, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET username = ?, role = ?, service = ?, nom = ?, postnom = ?, prenom = ?, email = ?, telephone = ? WHERE id = ?");
                $stmt->execute([$username, $role, $service, $nom, $postnom, $prenom, $email, $telephone, $id]);
            }
            logAction($pdo, $_SESSION['user_id'], "Modification utilisateur", "ID: $id, Username: $username, Rôle: $role, Service: $service");
        }
        $_SESSION['flash'] = ['type' => 'success', 'message' => "Utilisateur $username enregistré."];
        header('Location: index.php?module=admin&action=users');
        exit;
    } else {
        $_SESSION['flash'] = ['type' => 'danger', 'message' => implode('<br>', $errors)];
        header('Location: index.php?module=admin&action=users');
        exit;
    }
}

// Traitement des actions GET avec le paramètre 'op'
if (isset($_GET['op']) && isset($_GET['id'])) {
    $op = $_GET['op'];
    $id = (int)$_GET['id'];
    if ($id === $_SESSION['user_id']) {
        $_SESSION['flash'] = ['type'=>'danger','message'=>"Impossible de se modifier soi-même."];
        header('Location: index.php?module=admin&action=users');
        exit;
    }
    switch($op) {
        case 'desactiver':
            $pdo->prepare("UPDATE users SET actif = 0 WHERE id = ?")->execute([$id]);
            logAction($pdo, $_SESSION['user_id'], "Désactivation utilisateur", "ID: $id");
            break;
        case 'activer':
            $pdo->prepare("UPDATE users SET actif = 1 WHERE id = ?")->execute([$id]);
            logAction($pdo, $_SESSION['user_id'], "Activation utilisateur", "ID: $id");
            break;
        case 'supprimer':
            $pdo->prepare("UPDATE users SET deleted_at = NOW(), actif = 0 WHERE id = ?")->execute([$id]);
            logAction($pdo, $_SESSION['user_id'], "Suppression logique utilisateur", "ID: $id");
            break;
    }
    $_SESSION['flash'] = ['type' => 'success', 'message' => "Action effectuée sur l'utilisateur $id."];
    header('Location: index.php?module=admin&action=users');
    exit;
}

// Récupération des utilisateurs
$stmt = $pdo->query("SELECT id, username, role, service, nom, postnom, prenom, email, telephone, actif, created_at FROM users WHERE deleted_at IS NULL ORDER BY created_at DESC");
$users = $stmt->fetchAll();
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>
<?php include __DIR__ . '/../../includes/header.php'; ?>
<div class="container">
    <div class="page-header"><h2><i class="fas fa-users-cog"></i> Gestion des utilisateurs</h2></div>
    <?php if ($flash): ?><div class="alert alert-<?php echo $flash['type']; ?>"><?php echo $flash['message']; ?></div><?php endif; ?>
    <button id="btnAddUser" class="btn btn-success" onclick="toggleForm('add')"><i class="fas fa-plus"></i> Ajouter</button>
    <div id="userForm" style="display:none; margin-top:20px; background:var(--white); padding:20px; border-radius:var(--radius); box-shadow:var(--shadow);">
        <h3 id="formTitle">Ajouter un utilisateur</h3>
        <form method="post" id="userFormElement">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="id" id="formId" value="0">
            <div class="form-row">
                <div class="form-group"><label>Nom d'utilisateur *</label><input type="text" id="username" name="username" required></div>
                <div class="form-group"><label>Mot de passe</label><input type="password" id="password" name="password" placeholder="Laisser vide pour ne pas changer"></div>
                <div class="form-group"><label>Rôle *</label><select id="role" name="role" required>
                    <option value="infirmier">Infirmier</option>
                    <option value="medecin">Médecin</option>
                    <option value="laborantin">Laborantin</option>
                    <option value="admin">Admin</option>
                </select></div>
            </div>
            <!-- Champ service (affiché seulement pour le rôle médecin) -->
            <div id="serviceField" style="display:none;" class="form-group">
                <label>Service *</label>
                <select name="service" id="service">
                    <option value="">Choisir</option>
                    <?php foreach ($services as $s): ?>
                        <option value="<?php echo $s; ?>"><?php echo $s; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Nom *</label><input type="text" id="nom" name="nom" required></div>
                <div class="form-group"><label>Postnom *</label><input type="text" id="postnom" name="postnom" required></div>
                <div class="form-group"><label>Prénom *</label><input type="text" id="prenom" name="prenom" required></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Email</label><input type="email" id="email" name="email"></div>
                <div class="form-group"><label>Téléphone</label><input type="text" id="telephone" name="telephone"></div>
            </div>
            <div class="actions"><button type="submit" class="btn btn-primary" id="formSubmitBtn">Enregistrer</button> <button type="button" class="btn btn-secondary" onclick="hideForm()">Annuler</button></div>
        </form>
    </div>
    <div class="table-wrapper" style="margin-top:20px;">
        <table class="table">
            <thead><tr><th>ID</th><th>Username</th><th>Rôle</th><th>Service</th><th>Nom complet</th><th>Email</th><th>Actif</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if ($users): foreach($users as $u): ?>
                <tr>
                    <td><?php echo $u['id']; ?></td>
                    <td><?php echo htmlspecialchars($u['username']); ?></td>
                    <td><?php echo ucfirst($u['role']); ?></td>
                    <td><?php echo htmlspecialchars($u['service'] ?? '—'); ?></td>
                    <td><?php echo htmlspecialchars($u['nom'].' '.$u['postnom'].' '.$u['prenom']); ?></td>
                    <td><?php echo htmlspecialchars($u['email'] ?? '—'); ?></td>
                    <td><?php if ($u['actif']) echo '<span class="badge badge-success">Actif</span>'; else echo '<span class="badge badge-danger">Inactif</span>'; ?></td>
                    <td>
                        <button class="btn btn-sm btn-info" onclick="editUser(<?php echo $u['id']; ?>)">✏️</button>
                        <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                            <a href="index.php?module=admin&action=users&op=<?php echo $u['actif']?'desactiver':'activer'; ?>&id=<?php echo $u['id']; ?>" class="btn btn-sm <?php echo $u['actif']?'btn-warning':'btn-success'; ?>" onclick="return confirm('Confirmer ?')"><?php echo $u['actif']?'🚫':'✅'; ?></a>
                            <a href="index.php?module=admin&action=users&op=supprimer&id=<?php echo $u['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer logiquement ?')">🗑️</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; else: ?><tr><td colspan="8" style="text-align:center;padding:20px;">Aucun utilisateur.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
function toggleForm(mode) {
    const form = document.getElementById('userForm'); form.style.display = 'block';
    document.getElementById('formTitle').textContent = mode === 'add' ? 'Ajouter' : 'Modifier';
    document.getElementById('formAction').value = mode;
    document.getElementById('formSubmitBtn').textContent = mode === 'add' ? 'Ajouter' : 'Modifier';
    document.getElementById('password').required = (mode === 'add');
    document.getElementById('password').placeholder = mode === 'add' ? 'Mot de passe (obligatoire)' : 'Laisser vide pour conserver';
    if(mode==='add') document.getElementById('userFormElement').reset();
    // Gérer l'affichage du service en fonction du rôle
    toggleServiceField();
}
function hideForm() { document.getElementById('userForm').style.display = 'none'; }
function editUser(id) {
    fetch('index.php?module=admin&action=get_user_json&id='+id).then(r=>r.json()).then(data=>{
        if(data.error) return alert('Erreur');
        document.getElementById('formId').value = data.id;
        document.getElementById('username').value = data.username;
        document.getElementById('role').value = data.role;
        document.getElementById('service').value = data.service || '';
        document.getElementById('nom').value = data.nom;
        document.getElementById('postnom').value = data.postnom;
        document.getElementById('prenom').value = data.prenom;
        document.getElementById('email').value = data.email||'';
        document.getElementById('telephone').value = data.telephone||'';
        document.getElementById('password').value = '';
        toggleForm('edit');
        // Forcer l'affichage du service si le rôle est medecin
        if(data.role === 'medecin') {
            document.getElementById('serviceField').style.display = 'block';
        } else {
            document.getElementById('serviceField').style.display = 'none';
        }
    }).catch(()=>alert('Erreur réseau'));
}

// Gestion dynamique du champ service
document.getElementById('role').addEventListener('change', toggleServiceField);
function toggleServiceField() {
    var role = document.getElementById('role').value;
    var serviceField = document.getElementById('serviceField');
    var serviceSelect = document.getElementById('service');
    if (role === 'medecin') {
        serviceField.style.display = 'block';
        serviceSelect.setAttribute('required', 'required');
    } else {
        serviceField.style.display = 'none';
        serviceSelect.removeAttribute('required');
    }
}
// Initialisation au chargement
document.addEventListener('DOMContentLoaded', function() {
    toggleServiceField();
});
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>