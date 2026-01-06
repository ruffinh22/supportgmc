<?php
// Fichier de configuration central de l'application.

// --- DÉFINITION DES CHEMINS ET URLS ---

// 1. Protocole (http ou https)
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";

// 2. Hôte (ex: localhost, www.mondomaine.com)
$host = $_SERVER['HTTP_HOST'];

// 3. Chemin de base relatif (ex: /public)
// Utilisé pour les ressources internes (CSS, JS, images).
// En mode développement, utiliser un chemin simple
if (!empty($_SERVER['DOCUMENT_ROOT'])) {
    $base_path = str_replace($_SERVER['DOCUMENT_ROOT'], '', str_replace('\\', '/', dirname(__DIR__)));
    $base_url = rtrim($base_path, '/') . '/public';
} else {
    // Mode développement - utiliser un chemin simple
    $base_url = '/';
}

// 4. URL absolue complète (ex: https://www.mondomaine.com/ticketdigitalpalladium/public)
// Essentielle pour les liens dans les e-mails ou les redirections absolues.
$absolute_base_url = $protocol . $host . $base_url;
