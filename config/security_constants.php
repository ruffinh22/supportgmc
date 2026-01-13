<?php
/**
 * CONSTANTES DE SÉCURITÉ - Support GMC
 * Configuration centralisée des paramètres de sécurité
 * Version: 1.0 - 12 Janvier 2026
 */

// ========================================
// PROTECTION CSRF
// ========================================

/**
 * Nom du token CSRF dans les formulaires
 */
define('CSRF_TOKEN_NAME', '_csrf_token');

/**
 * Durée de validité du token CSRF (en secondes)
 * Par défaut: 1 heure
 */
define('CSRF_TOKEN_TIMEOUT', 3600);

/**
 * Générer un token CSRF pour une session
 */
if (!function_exists('generateCSRFToken')) {
    function generateCSRFToken() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['csrf_token_time'] = time();
        }

        return $_SESSION['csrf_token'];
    }
}

/**
 * Valider un token CSRF
 */
if (!function_exists('validateCSRFToken')) {
    function validateCSRFToken($token) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Vérifier si le token existe
        if (empty($_SESSION['csrf_token'])) {
            return false;
        }

        // Vérifier si le token correspond
        if ($token !== $_SESSION['csrf_token']) {
            return false;
        }

        // Vérifier la validité temporelle
        if (isset($_SESSION['csrf_token_time'])) {
            if (time() - $_SESSION['csrf_token_time'] > CSRF_TOKEN_TIMEOUT) {
                unset($_SESSION['csrf_token']);
                unset($_SESSION['csrf_token_time']);
                return false;
            }
        }

        return true;
    }
}

/**
 * Obtenir le token CSRF actuel
 */
if (!function_exists('getCSRFToken')) {
    function getCSRFToken() {
        return generateCSRFToken();
    }
}

// ========================================
// CONFIGURATION RATE LIMITING
// ========================================

/**
 * Délai minimum entre les requêtes (en secondes)
 */
define('RATE_LIMIT_DELAY', 1);

/**
 * Nombre maximum de requêtes par IP et par minute
 */
define('RATE_LIMIT_REQUESTS_PER_MINUTE', 60);

/**
 * Nombre maximum de tentatives de connexion échouées
 */
define('MAX_LOGIN_ATTEMPTS', 5);

/**
 * Durée du blocage après dépassement des tentatives (en secondes)
 * Par défaut: 15 minutes
 */
define('LOGIN_ATTEMPT_LOCKOUT_TIME', 900);

/**
 * Durée de réinitialisation des tentatives de connexion (en secondes)
 * Par défaut: 1 heure
 */
define('LOGIN_ATTEMPT_RESET_TIME', 3600);

// ========================================
// CONFIGURATION DES SESSIONS
// ========================================

/**
 * Durée de vie de la session (en secondes)
 * Par défaut: 24 heures
 */
define('SESSION_TIMEOUT', 86400);

/**
 * Durée d'inactivité avant invalidation de la session (en secondes)
 * Par défaut: 30 minutes
 */
define('SESSION_IDLE_TIMEOUT', 1800);

/**
 * Utiliser des cookies sécurisés (HTTPS)
 */
define('SESSION_SECURE_COOKIE', isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on');

/**
 * Permettre l'accès au cookie via JavaScript
 */
define('SESSION_HTTP_ONLY', true);

// ========================================
// CONFIGURATION DE SÉCURITÉ GÉNÉRALE
// ========================================

/**
 * Mode de sécurité renforcée
 */
define('SECURITY_MODE', 'strict');

/**
 * Hachage des mots de passe avec bcrypt
 */
define('PASSWORD_HASH_ALGO', PASSWORD_BCRYPT);

/**
 * Coût du hachage bcrypt (4-31, recommandé: 10-12)
 */
define('PASSWORD_HASH_COST', 12);

/**
 * Autoriser les connexions de plusieurs sessions simultanées par utilisateur
 */
define('ALLOW_MULTIPLE_SESSIONS', false);

/**
 * Autoriser la mémorisation (Remember Me)
 */
define('ALLOW_REMEMBER_ME', true);

/**
 * Durée de validité du token Remember Me (en jours)
 */
define('REMEMBER_ME_DURATION', 30);

// ========================================
// FONCTION D'INITIALISATION DE SÉCURITÉ
// ========================================

if (!function_exists('initializeSecurityHeaders')) {
    function initializeSecurityHeaders() {
        // Protection XSS
        header('X-XSS-Protection: 1; mode=block');

        // Protection contre le clickjacking
        header('X-Frame-Options: DENY');

        // Type de contenu
        header('X-Content-Type-Options: nosniff');

        // Politique de sécurité du contenu (CSP)
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://code.jquery.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; img-src 'self' data: https:; font-src 'self' data: https://cdnjs.cloudflare.com;");

        // Politique de référent
        header('Referrer-Policy: strict-origin-when-cross-origin');

        // Permissions
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    }
}

// ========================================
// FONCTION DE VALIDATION D'ENTRÉE
// ========================================

if (!function_exists('sanitizeInput')) {
    function sanitizeInput($input, $type = 'string') {
        $input = trim($input);

        switch ($type) {
            case 'email':
                return filter_var($input, FILTER_VALIDATE_EMAIL) ? $input : '';

            case 'url':
                return filter_var($input, FILTER_VALIDATE_URL) ? $input : '';

            case 'int':
                return filter_var($input, FILTER_VALIDATE_INT) !== false ? (int)$input : 0;

            case 'float':
                return filter_var($input, FILTER_VALIDATE_FLOAT) !== false ? (float)$input : 0.0;

            case 'string':
            default:
                return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
        }
    }
}

// ========================================
// FONCTION D'ÉCHAPPEMENT HTML
// ========================================

if (!function_exists('escapeHTML')) {
    function escapeHTML($text) {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

?>
