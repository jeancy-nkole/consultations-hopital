<?php

// Détection automatique de BASE_URL
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
// Enlève le dernier dossier si on est dans un sous-dossier
$base = rtrim($protocol.$host.$scriptDir, '/').'/';
// Si l'app est à la racine www/, on force /
if (defined('FORCE_BASE_URL')) {
    $base = FORCE_BASE_URL;
}
define('BASE_URL', $base);

define('DB_HOST', 'localhost');
define('DB_NAME', 'hosto_BD');
define('DB_USER', 'root');
define('DB_PASS', '');
define('APP_NAME', 'Hôpital Militaire de Kikwit');
define('APP_VERSION', '1.0');
define('APP_ENV', 'production'); // ou dev
date_default_timezone_set('Africa/Kinshasa');
