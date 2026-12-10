<?php
if (!isset($_SESSION['role'])) return;
$role = $_SESSION['role'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?></title>
    <link rel="shortcut icon" href="images/icone1.ico" type="image/x-icon">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>css/style.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>css/font-awesome/css/all.min.css">
    <script src="<?php echo BASE_URL; ?>js/main.js" defer></script>
    <script src="<?php echo BASE_URL; ?>js/modules.js" defer></script>
    <script>
        // Appliquer immédiatement le thème pour éviter le flash
        (function() {
            const theme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
</head>
<body>
    <header class="header">
        <div class="header-container">
            <div class="brand">
                <i class="fas fa-hospital-symbol"></i>
                <span><?php echo APP_NAME; ?></span>
                <span class="badge badge-role"><?php echo ucfirst($role); ?></span>
            </div>
            <nav class="nav-menu">
                <a href="<?php echo BASE_URL; ?>index.php?action=dashboard"><i class="fas fa-th-large"></i> Tableau de bord</a>
                <?php if ($role === 'infirmier'): ?>
                    <a href="<?php echo BASE_URL; ?>index.php?module=infirmier&action=accueil"><i class="fas fa-user-plus"></i> Accueil</a>
                    <a href="<?php echo BASE_URL; ?>index.php?module=infirmier&action=liste_patients"><i class="fas fa-list"></i> Pré‑fiches</a>
                <?php endif; ?>
                <?php if ($role === 'medecin'): ?>
                    <a href="<?php echo BASE_URL; ?>index.php?module=medecin&action=recherche"><i class="fas fa-search"></i> Recherche</a>
                    <a href="<?php echo BASE_URL; ?>index.php?module=medecin&action=historique"><i class="fas fa-history"></i> Historique</a>
                <?php endif; ?>
                <?php if ($role === 'laborantin'): ?>
                    <a href="<?php echo BASE_URL; ?>index.php?module=laborantin&action=demandes"><i class="fas fa-flask"></i> Demandes</a>
                <?php endif; ?>
                <?php if ($role === 'admin'): ?>
                    <a href="<?php echo BASE_URL; ?>index.php?module=admin&action=users"><i class="fas fa-users"></i> Utilisateurs</a>
                    <a href="<?php echo BASE_URL; ?>index.php?module=admin&action=logs"><i class="fas fa-file-alt"></i> Logs</a>
                <?php endif; ?>
                <div class="nav-right">
                    <!-- Notifications -->
                    <div class="notif-container">
                        <a href="#" id="notifToggle" class="notif-toggle">
                            <i class="fas fa-bell"></i>
                        </a>
                        <span id="notif-badge" class="badge badge-danger">0</span>
                        <div id="notifDropdown" class="notif-dropdown">
                            <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #e2e8f0; padding-bottom:8px;">
                                <strong>Notifications</strong>
                                <a href="<?php echo BASE_URL; ?>index.php?module=notifications&action=marquer_lues" style="font-size:0.8rem; color:var(--primary);">Tout marquer lu</a>
                            </div>
                            <div id="notifList"></div>
                        </div>
                    </div>
                    <!-- Bouton de bascule de thème -->
                    <button id="themeToggle" class="theme-toggle" aria-label="Basculer le thème">
                        <i class="fas fa-moon"></i>
                    </button>
                    <a href="<?php echo BASE_URL; ?>index.php?action=logout" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
                </div>
            </nav>
        </div>
    </header>
    <main>