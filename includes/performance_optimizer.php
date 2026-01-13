<?php
/**
 * OPTIMISATION PHP COMPLÈTE - Support GMC
 * Performance & Security Enhancements
 * Version: 2.0 - 12 Janvier 2026
 */

// ========================================
// 1. OPTIMISATION DU CHARGEMENT DES FICHIERS
// ========================================

// Autochargement optimisé des classes
spl_autoload_register(function ($className) {
    static $classMap = null;

    if ($classMap === null) {
        $classMap = [
            'Database' => __DIR__ . '/../config/database.php',
            'Session' => __DIR__ . '/session.php',
            'Security' => __DIR__ . '/security_rate_limit.php',
            // Ajouter d'autres classes selon besoin
        ];
    }

    if (isset($classMap[$className]) && file_exists($classMap[$className])) {
        require_once $classMap[$className];
    }
});

// ========================================
// 2. CACHE INTELLIGENT DES DONNÉES
// ========================================

class DataCache {
    private static $cache = [];
    private static $ttl = 300; // 5 minutes par défaut

    public static function get($key) {
        if (isset(self::$cache[$key])) {
            $data = self::$cache[$key];
            if (time() - $data['timestamp'] < self::$ttl) {
                return $data['value'];
            } else {
                unset(self::$cache[$key]);
            }
        }
        return null;
    }

    public static function set($key, $value, $ttl = null) {
        self::$cache[$key] = [
            'value' => $value,
            'timestamp' => time(),
            'ttl' => $ttl ?? self::$ttl
        ];
    }

    public static function clear($key = null) {
        if ($key === null) {
            self::$cache = [];
        } else {
            unset(self::$cache[$key]);
        }
    }
}

// ========================================
// 3. OPTIMISATION DES REQUÊTES DATABASE
// ========================================

class OptimizedDatabase {
    private $link;
    private $preparedStatements = [];

    public function __construct($link) {
        $this->link = $link;
        $this->prepareCommonQueries();
    }

    private function prepareCommonQueries() {
        // Préparer les requêtes fréquentes
        $this->preparedStatements['user_by_id'] = mysqli_prepare($this->link,
            "SELECT id, username, email, role FROM users WHERE id = ?");

        $this->preparedStatements['tickets_by_user'] = mysqli_prepare($this->link,
            "SELECT id, title, status, created_at FROM tickets WHERE created_by_id = ? ORDER BY created_at DESC LIMIT ?");

        $this->preparedStatements['recent_comments'] = mysqli_prepare($this->link,
            "SELECT c.*, u.username FROM comments c JOIN users u ON c.user_id = u.id WHERE c.ticket_id = ? ORDER BY c.created_at DESC LIMIT ?");
    }

    public function getUserById($userId) {
        $stmt = $this->preparedStatements['user_by_id'];
        mysqli_stmt_bind_param($stmt, "i", $userId);
        mysqli_stmt_execute($stmt);
        return mysqli_stmt_get_result($stmt)->fetch_assoc();
    }

    public function getTicketsByUser($userId, $limit = 10) {
        $stmt = $this->preparedStatements['tickets_by_user'];
        mysqli_stmt_bind_param($stmt, "ii", $userId, $limit);
        mysqli_stmt_execute($stmt);
        return mysqli_stmt_get_result($stmt);
    }
}

// ========================================
// 4. COMPRESSION ET OPTIMISATION DES ASSETS
// ========================================

class AssetOptimizer {
    public static function compressCSS($css) {
        // Supprimer commentaires, espaces inutiles
        $css = preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $css);
        $css = str_replace(["\r\n", "\r", "\n", "\t"], '', $css);
        $css = preg_replace('/\s+/', ' ', $css);
        return $css;
    }

    public static function compressJS($js) {
        // Version simplifiée - utiliser un compresseur JS réel en production
        $js = preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $js);
        $js = str_replace(["\r\n", "\r", "\n", "\t"], '', $js);
        return $js;
    }
}

// ========================================
// 5. GESTION OPTIMISÉE DES SESSIONS
// ========================================

class SessionOptimizer {
    public static function init() {
        if (session_status() === PHP_SESSION_NONE) {
            // Configuration optimisée des sessions
            ini_set('session.gc_probability', 1);
            ini_set('session.gc_divisor', 100);
            ini_set('session.gc_maxlifetime', 1440); // 24 minutes

            session_set_cookie_params([
                'lifetime' => 86400, // 24h
                'path' => '/',
                'secure' => isset($_SERVER['HTTPS']),
                'httponly' => true,
                'samesite' => 'Lax'
            ]);

            session_start();
        }
    }

    public static function regenerateId() {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}

// ========================================
// 6. MONITORING DES PERFORMANCES
// ========================================

class PerformanceMonitor {
    private static $startTime;
    private static $queries = [];
    private static $memoryStart;

    public static function start() {
        self::$startTime = microtime(true);
        self::$memoryStart = memory_get_usage();
    }

    public static function logQuery($query, $time) {
        self::$queries[] = [
            'query' => substr($query, 0, 100) . '...',
            'time' => $time,
            'timestamp' => microtime(true)
        ];
    }

    public static function getStats() {
        $endTime = microtime(true);
        $endMemory = memory_get_usage();

        return [
            'execution_time' => round(($endTime - self::$startTime) * 1000, 2) . 'ms',
            'memory_used' => round(($endMemory - self::$memoryStart) / 1024 / 1024, 2) . 'MB',
            'query_count' => count(self::$queries),
            'slow_queries' => array_filter(self::$queries, function($q) {
                return $q['time'] > 0.1; // Requêtes > 100ms
            })
        ];
    }
}

// ========================================
// 7. OPTIMISATION DES IMAGES (Lazy Loading)
// ========================================

class ImageOptimizer {
    public static function getLazyImage($src, $alt, $class = '') {
        return '<img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgdmlld0JveD0iMCAwIDEwMCAxMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiBmaWxsPSIjRjNGNEY2Ii8+Cjwvc3ZnPgo=" data-src="' . htmlspecialchars($src) . '" alt="' . htmlspecialchars($alt) . '" class="' . htmlspecialchars($class) . ' lazy" loading="lazy">';
    }
}

// ========================================
// 8. CACHE DE NAVIGATION
// ========================================

class NavigationCache {
    private static $navCache = [];

    public static function getNavigation($userRole) {
        $cacheKey = 'nav_' . $userRole;

        if (!isset(self::$navCache[$cacheKey])) {
            self::$navCache[$cacheKey] = self::buildNavigation($userRole);
        }

        return self::$navCache[$cacheKey];
    }

    private static function buildNavigation($userRole) {
        // Construire la navigation selon le rôle
        $nav = [];

        switch ($userRole) {
            case 'admin':
                $nav = ['dashboard', 'users', 'tickets', 'reports'];
                break;
            case 'client':
                $nav = ['dashboard', 'tickets', 'specifications'];
                break;
            default:
                $nav = ['dashboard', 'tickets'];
        }

        return $nav;
    }
}

// ========================================
// 9. OPTIMISATION DES EMAILS (File d'attente)
// ========================================

class EmailQueue {
    private static $queue = [];

    public static function addToQueue($to, $subject, $body, $priority = 'normal') {
        self::$queue[] = [
            'to' => $to,
            'subject' => $subject,
            'body' => $body,
            'priority' => $priority,
            'timestamp' => time()
        ];
    }

    public static function processQueue() {
        // Traiter les emails par lots pour éviter la surcharge
        $batchSize = 5;

        foreach (array_slice(self::$queue, 0, $batchSize) as $email) {
            // Envoyer l'email
            sendNotificationEmail($email['to'], $email['subject'], $email['body']);
        }

        // Retirer les emails traités
        array_splice(self::$queue, 0, $batchSize);
    }
}

// ========================================
// 10. CONFIGURATION OPTIMISÉE PHP.INI
// ========================================

/*
RECOMMANDATIONS pour php.ini :

[PHP]
max_execution_time = 30
max_input_time = 60
memory_limit = 256M
post_max_size = 20M
upload_max_filesize = 10M
max_file_uploads = 20

[opcache]
opcache.enable=1
opcache.memory_consumption=256
opcache.max_accelerated_files=7963
opcache.revalidate_freq=0
opcache.fast_shutdown=1

[session]
session.gc_probability=1
session.gc_divisor=100
session.gc_maxlifetime=1440

[realpath_cache]
realpath_cache_size=4096K
realpath_cache_ttl=120
*/

// ========================================
// INITIALISATION
// ========================================

// Démarrer le monitoring des performances
PerformanceMonitor::start();

// Initialiser la session optimisée
SessionOptimizer::init();

// Fonction d'aide pour mesurer les performances des requêtes
function measureQuery($query, $callback) {
    $start = microtime(true);
    $result = $callback();
    $time = microtime(true) - $start;

    PerformanceMonitor::logQuery($query, $time);

    return $result;
}

?>