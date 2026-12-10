<?php
require_once __DIR__ . '/../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

// Vérification RBAC si $required_role défini avant inclusion
if (isset($required_role)) {
    $user_role = $_SESSION['role'] ?? '';
    // admin est super-utilisateur, peut tout faire
    if ($user_role !== $required_role && $user_role !== 'admin') {
        http_response_code(403);
        die("<h1>403 Accès refusé</h1><p>Rôle requis: <strong>$required_role</strong>. Votre rôle: <strong>$user_role</strong></p><a href='".BASE_URL."index.php?action=dashboard'>Retour</a>");
    }
}

// Régénération périodique de l'ID de session (sécurité fixation)
if (!isset($_SESSION['last_regeneration'])) {
    $_SESSION['last_regeneration'] = time();
} elseif (time() - $_SESSION['last_regeneration'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}
