<?php
// Vérification de l'état de la session et démarrage si nécessaire
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Inclusion de la connexion à la base de données (objet $pdo)
require_once __DIR__ . '/../../config/db.php';

// Si l'utilisateur n'est pas connecté, on renvoie 0
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['count' => 0]);
    exit;
}
// Comptage des notifications non lues
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND lu = 0");
$stmt->execute([$_SESSION['user_id']]);
// Renvoi du nombre en JSON
echo json_encode(['count' => $stmt->fetchColumn()]);