<?php
// Vérification de l'état de la session et démarrage si nécessaire
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Inclusion de la connexion à la base de données (objet $pdo)
require_once __DIR__ . '/../../config/db.php';

// Si l'utilisateur n'est pas connecté, on renvoie un tableau vide
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['notifications' => []]);
    exit;
}
// Récupération des notifications non lues pour l'utilisateur connecté
$stmt = $pdo->prepare("SELECT id, message, created_at FROM notifications WHERE user_id = ? AND lu = 0 ORDER BY created_at DESC LIMIT 20");
$stmt->execute([$_SESSION['user_id']]);
$notifs = $stmt->fetchAll();
// Renvoi en JSON
echo json_encode(['notifications' => $notifs]);