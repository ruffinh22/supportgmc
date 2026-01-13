<?php
/**
 * Router pour le serveur PHP intégré (développement)
 * Permet d'accéder aux pages sans l'extension .php
 * Ex: http://localhost:8000/admin_audit_logs → admin_audit_logs.php
 */

$requested_file = $_SERVER['REQUEST_URI'];

// Enlever la query string
$requested_file = explode('?', $requested_file)[0];

// Si c'est une requête pour un fichier statique, le servir
if (is_file(__DIR__ . $requested_file)) {
    return false; // Le serveur PHP servira le fichier statique
}

// Si c'est une requête pour un dossier, aller au fichier index
if (is_dir(__DIR__ . $requested_file)) {
    // Rediriger vers index.php du dossier
    $_REQUEST['_route'] = $requested_file;
    include __DIR__ . '/index.php';
    return;
}

// Essayer de trouver le fichier .php correspondant
$php_file = __DIR__ . $requested_file . '.php';

if (is_file($php_file)) {
    // Router la requête vers le fichier PHP
    $_SERVER['REQUEST_URI'] = $requested_file;
    $_SERVER['SCRIPT_NAME'] = $requested_file;
    $_SERVER['PHP_SELF'] = $requested_file;
    include $php_file;
    return;
}

// Sinon, servir index.php (dashboard)
include __DIR__ . '/index.php';
