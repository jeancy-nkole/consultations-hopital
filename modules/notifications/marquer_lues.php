<?php
// Vérification de l'état de la session et démarrage si nécessaire
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Inclusion de la connexion à la base de données (objet $pdo)
require_once __DIR__ . '/../../config/db.php';

// Si l'utilisateur n'est pas connecté, redirection vers la page de login
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}
// Marquage de toutes les notifications de l'utilisateur comme lues
$pdo->prepare("UPDATE notifications SET lu = 1 WHERE user_id = ?")->execute([$_SESSION['user_id']]);
// Redirection vers la page précédente ou le tableau de bord
header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? BASE_URL . 'index.php?action=dashboard'));
exit;