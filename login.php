<?php
// Démarrage de la session
session_start();
// Inclusion de la connexion à la base de données (objet $pdo)
require_once __DIR__ . '/config/db.php';
// Inclusion des fonctions utilitaires (logAction)
require_once __DIR__ . '/includes/functions.php';

// Si l'utilisateur est déjà connecté, redirection vers le tableau de bord
if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'index.php?action=dashboard');
    exit;
}

$error = '';
// Traitement du formulaire de connexion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération des identifiants
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if (empty($username) || empty($password)) {
        $error = 'Veuillez saisir vos identifiants.';
        logAction($pdo, null, "Tentative de connexion échouée", "Champs vides pour username: $username");
    } else {
        // Recherche de l'utilisateur dans la base (actif et non supprimé)
        $stmt = $pdo->prepare("SELECT id, username, password_hash, role FROM users WHERE username = ? AND actif = 1 AND deleted_at IS NULL");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        // Vérification du mot de passe
        if ($user && password_verify($password, $user['password_hash'])) {
            // Authentification réussie
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            logAction($pdo, $user['id'], "Connexion réussie", "Username: $username");
            header('Location: ' . BASE_URL . 'index.php?action=dashboard');
            exit;
        } else {
            $error = 'Identifiants incorrects.';
            logAction($pdo, null, "Tentative de connexion échouée", "Username: $username");
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion – <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="<?php echo BASE_URL; ?>js/main.js" defer></script>
    <script src="<?php echo BASE_URL; ?>js/modules.js" defer></script>
    <style>
        /* Styles spécifiques à la page de login */
        .login-split {
            display: flex;
            min-height: 100vh;
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
            align-items: center;
            justify-content: center;
            position: relative;
            z-index: 1;
        }

        .login-left, .login-right {
            flex: 1;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        /* Mode clair */
        .login-left {
            background: linear-gradient(135deg, #e8f0fe, #f4f6f9);
            backdrop-filter: blur(4px);
            border-radius: var(--radius) 0 0 var(--radius);
            color: var(--text-dark);
            text-align: center;
            border-right: 1px solid rgba(0,0,0,0.08);
            box-shadow: inset 0 0 30px rgba(57, 73, 171, 0.05);
        }

        .login-left h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 15px;
            color: var(--primary);
        }

        .login-left p {
            font-size: 1.1rem;
            line-height: 1.6;
            color: var(--text-muted);
            margin-bottom: 30px;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }

        .login-left .icons {
            display: flex;
            justify-content: center;
            gap: 30px;
            font-size: 4rem;
            color: var(--primary-light);
            margin-top: 20px;
        }

        .login-left .icons i {
            transition: transform 0.3s ease;
        }

        .login-left .icons i:hover {
            transform: scale(1.1);
        }

        .login-left .security-badge {
            margin-top: 30px;
            font-size: 0.9rem;
            color: var(--text-muted);
        }

        /* Partie droite (formulaire) */
        .login-right {
            background: var(--white);
            border-radius: 0 var(--radius) var(--radius) 0;
            box-shadow: 0 10px 40px rgba(0,0,0,0.08);
            max-width: 420px;
            width: 100%;
            margin: 0 auto;
        }

        .login-right .login-card {
            padding: 0;
            box-shadow: none;
            background: transparent;
        }

        .login-brand {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-brand i {
            font-size: 3rem;
            color: var(--primary);
        }

        .login-brand h1 {
            color: var(--primary);
            margin: 10px 0 5px;
        }

        .login-brand p {
            color: var(--text-muted);
        }

        /* Bouton flottant de thème */
        .theme-toggle-float {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 9999;
            background: var(--primary);
            color: #fff;
            border: none;
            border-radius: 50px;
            padding: 10px 16px;
            font-size: 1.2rem;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .theme-toggle-float:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 20px rgba(0,0,0,0.25);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .login-split {
                flex-direction: column;
                padding: 10px;
            }
            .login-left {
                border-radius: var(--radius) var(--radius) 0 0;
                border-right: none;
                border-bottom: 1px solid rgba(0,0,0,0.08);
                padding: 30px 20px;
            }
            .login-right {
                border-radius: 0 0 var(--radius) var(--radius);
                max-width: 100%;
            }
            .login-left .icons {
                font-size: 3rem;
                gap: 20px;
            }
            .login-left h1 {
                font-size: 2rem;
            }
            .theme-toggle-float {
                top: 10px;
                left: 10px;
                padding: 8px 14px;
                font-size: 1rem;
            }
        }

        /* Adaptation au thème sombre */
        [data-theme="dark"] .login-left {
            background: rgba(0,0,0,0.3);
            border-right-color: rgba(255,255,255,0.1);
            box-shadow: inset 0 0 30px rgba(0,0,0,0.3);
        }
        [data-theme="dark"] .login-left h1 {
            color: var(--primary-light);
        }
        [data-theme="dark"] .login-left p {
            color: var(--dark-muted);
        }
        [data-theme="dark"] .login-right {
            background: var(--dark-surface);
        }
        [data-theme="dark"] .login-brand h1 {
            color: var(--primary-light);
        }
    </style>
</head>
<body class="login-page">
    <!-- Bouton flottant de bascule de thème -->
    <button id="themeToggleFloat" class="theme-toggle-float" aria-label="Basculer le thème">
        <i class="fas fa-moon"></i>
        <span style="font-size:0.8rem; font-weight:600;">Thème</span>
    </button>

    <div class="login-split">
        <!-- Partie gauche : contenu visuel -->
        <div class="login-left">
            <h1><?php echo APP_NAME; ?></h1>
            <p>
                Bienvenue sur l'application des consultations médicales<br>
                Un système intégré de gestion des soins, conçu pour offrir une prise en charge rapide, sécurisée et moderne à nos patients.
            </p>
            <div class="icons">
                <i class="fas fa-hospital-symbol"></i>
                <i class="fas fa-heartbeat"></i>
                <i class="fas fa-user-md"></i>
                <i class="fas fa-shield-alt"></i>
            </div>
            <div class="security-badge">
                <i class="fas fa-lock" style="margin-right:8px;"></i> Corps de Santé Militaire
            </div>
        </div>

        <!-- Partie droite : formulaire de connexion -->
        <div class="login-right">
            <div class="login-card">
                <div class="login-brand">
                    <i class="fas fa-hospital-symbol"></i>
                    <h1><?php echo APP_NAME; ?></h1>
                    <p>Corps de Santé Militaire – RDC</p>
                </div>
                <form method="post" class="login-form">
                    <div class="form-group">
                        <label for="username">Nom d'utilisateur</label>
                        <input type="text" id="username" name="username" required autofocus placeholder="Entrez votre identifiant">
                    </div>
                    <div class="form-group">
                        <label for="password">Mot de passe</label>
                        <input type="password" id="password" name="password" required placeholder="Entrez votre mot de passe">
                    </div>
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Gestion du thème pour cette page
        document.addEventListener('DOMContentLoaded', function() {
            const themeToggle = document.getElementById('themeToggleFloat');
            if (themeToggle) {
                const currentTheme = localStorage.getItem('theme') || 'light';
                document.documentElement.setAttribute('data-theme', currentTheme);
                updateThemeIconFloat(currentTheme);
                themeToggle.addEventListener('click', () => {
                    const newTheme = document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
                    document.documentElement.setAttribute('data-theme', newTheme);
                    localStorage.setItem('theme', newTheme);
                    updateThemeIconFloat(newTheme);
                });
            }
        });

        function updateThemeIconFloat(theme) {
            const icon = document.querySelector('#themeToggleFloat i');
            if (icon) {
                icon.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
            }
        }
    </script>
</body>
</html>