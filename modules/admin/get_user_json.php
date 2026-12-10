<?php
// Définition du rôle requis (admin)
$required_role = 'admin';
// Inclusion du fichier d'authentification (vérifie que l'utilisateur est connecté et a le rôle 'admin')
require_once __DIR__ . '/../../includes/auth.php';
// Inclusion de la connexion à la base de données (objet $pdo)
require_once __DIR__ . '/../../config/db.php';

// En-tête JSON
header('Content-Type: application/json');

// Récupération de l'ID depuis l'URL
$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    echo json_encode(['error' => 'ID manquant']);
    exit;
}

// Requête pour récupérer les informations de l'utilisateur
$stmt = $pdo->prepare("SELECT id, username, role, nom, postnom, prenom, email, telephone, actif FROM users WHERE id = ? AND deleted_at IS NULL");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    echo json_encode(['error' => 'Utilisateur introuvable']);
    exit;
}

// Renvoi des données en JSON
echo json_encode($user);