<?php
// Routeur frontal

// Démarrage de la session
session_start();
// Inclusion de la configuration globale (constantes, BASE_URL, etc.)
require_once __DIR__ . '/config/config.php';

// Récupération de l'action et du module depuis l'URL
$action = $_GET['action'] ?? 'dashboard';
$module = $_GET['module'] ?? '';

// Vérification de l'authentification (sauf pour login et initialConfig)
if (!isset($_SESSION['user_id']) && !in_array($action, ['login', 'initialConfig'])) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

// Routage pour le module notifications (fichiers dans modules/notifications/)
if ($module === 'notifications') {
    $file = __DIR__ . "/modules/notifications/$action.php";
    if (file_exists($file)) {
        require_once $file;
        exit;
    } else {
        http_response_code(404);
        echo 'Action introuvable.';
        exit;
    }
}

// Routage standard
switch ($action) {
    case 'login':
        require_once __DIR__ . '/login.php';
        break;
    case 'logout':
        require_once __DIR__ . '/logout.php';
        break;
    case 'dashboard':
        require_once __DIR__ . '/dashboard.php';
        break;
    case 'initialConfig':
        require_once __DIR__ . '/initialConfig.php';
        break;
    default:
        // Modules : fichier = modules/$module/$action.php
        $file = __DIR__ . "/modules/$module/$action.php";
        if (file_exists($file)) {
            require_once $file;
        } else {
            http_response_code(404);
            echo 'Page introuvable.';
        }
        break;
}