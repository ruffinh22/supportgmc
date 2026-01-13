<?php
/**
 * RATE LIMITING - Support GMC
 * Protection contre les attaques par déni de service
 * Version: 1.0 - 12 Janvier 2026
 */

class RateLimiter {
    private $db;
    private $ip;
    private $tableName = 'rate_limiting';

    public function __construct($db, $ip = null) {
        $this->db = $db;
        $this->ip = $ip ?? $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $this->createTable();
    }

    /**
     * Créer la table de rate limiting si elle n'existe pas
     */
    private function createTable() {
        $sql = "CREATE TABLE IF NOT EXISTS {$this->tableName} (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ip_address VARCHAR(45) NOT NULL,
            endpoint VARCHAR(255) NOT NULL,
            request_count INT DEFAULT 1,
            first_request TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_request TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            is_blocked BOOLEAN DEFAULT FALSE,
            blocked_until TIMESTAMP NULL,
            UNIQUE KEY unique_ip_endpoint (ip_address, endpoint),
            INDEX idx_ip_address (ip_address),
            INDEX idx_blocked_until (blocked_until)
        )";

        mysqli_query($this->db, $sql);
    }

    /**
     * Vérifier si une IP est limitée
     */
    public function isRateLimited($endpoint = null, $limit = RATE_LIMIT_REQUESTS_PER_MINUTE) {
        $endpoint = $endpoint ?? $_SERVER['REQUEST_URI'] ?? '/';

        // Nettoyer les anciennes entrées
        $this->cleanupOldEntries();

        // Récupérer les informations de l'IP
        $stmt = mysqli_prepare($this->db,
            "SELECT request_count, is_blocked, blocked_until FROM {$this->tableName}
             WHERE ip_address = ? AND endpoint = ?");

        mysqli_stmt_bind_param($stmt, "ss", $this->ip, $endpoint);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);

        if ($row) {
            // Vérifier si l'IP est bloquée
            if ($row['is_blocked'] && $row['blocked_until'] && time() < strtotime($row['blocked_until'])) {
                return true;
            }

            // Réinitialiser le blocage si expiré
            if ($row['is_blocked'] && $row['blocked_until'] && time() >= strtotime($row['blocked_until'])) {
                $this->unblockIP($endpoint);
                return false;
            }

            // Vérifier le nombre de requêtes
            if ($row['request_count'] >= $limit) {
                $this->blockIP($endpoint);
                return true;
            }
        }

        return false;
    }

    /**
     * Incrémenter le compteur de requêtes pour une IP
     */
    public function recordRequest($endpoint = null) {
        $endpoint = $endpoint ?? $_SERVER['REQUEST_URI'] ?? '/';

        $stmt = mysqli_prepare($this->db,
            "INSERT INTO {$this->tableName} (ip_address, endpoint, request_count)
             VALUES (?, ?, 1)
             ON DUPLICATE KEY UPDATE
             request_count = request_count + 1,
             last_request = CURRENT_TIMESTAMP");

        mysqli_stmt_bind_param($stmt, "ss", $this->ip, $endpoint);
        mysqli_stmt_execute($stmt);
    }

    /**
     * Bloquer une IP
     */
    private function blockIP($endpoint = null, $duration = 3600) {
        $endpoint = $endpoint ?? $_SERVER['REQUEST_URI'] ?? '/';
        $blockedUntil = date('Y-m-d H:i:s', time() + $duration);

        $stmt = mysqli_prepare($this->db,
            "UPDATE {$this->tableName}
             SET is_blocked = TRUE, blocked_until = ?
             WHERE ip_address = ? AND endpoint = ?");

        mysqli_stmt_bind_param($stmt, "sss", $blockedUntil, $this->ip, $endpoint);
        mysqli_stmt_execute($stmt);
    }

    /**
     * Débloquer une IP
     */
    private function unblockIP($endpoint = null) {
        $endpoint = $endpoint ?? $_SERVER['REQUEST_URI'] ?? '/';

        $stmt = mysqli_prepare($this->db,
            "UPDATE {$this->tableName}
             SET is_blocked = FALSE, blocked_until = NULL
             WHERE ip_address = ? AND endpoint = ?");

        mysqli_stmt_bind_param($stmt, "ss", $this->ip, $endpoint);
        mysqli_stmt_execute($stmt);
    }

    /**
     * Réinitialiser le compteur pour une IP
     */
    public function resetCounter($endpoint = null) {
        $endpoint = $endpoint ?? $_SERVER['REQUEST_URI'] ?? '/';

        $stmt = mysqli_prepare($this->db,
            "DELETE FROM {$this->tableName}
             WHERE ip_address = ? AND endpoint = ?");

        mysqli_stmt_bind_param($stmt, "ss", $this->ip, $endpoint);
        mysqli_stmt_execute($stmt);
    }

    /**
     * Nettoyer les anciennes entrées
     */
    private function cleanupOldEntries($ageInSeconds = 3600) {
        $sql = "DELETE FROM {$this->tableName}
                WHERE last_request < DATE_SUB(NOW(), INTERVAL ? SECOND)
                AND is_blocked = FALSE";

        $stmt = mysqli_prepare($this->db, $sql);
        mysqli_stmt_bind_param($stmt, "i", $ageInSeconds);
        mysqli_stmt_execute($stmt);
    }

    /**
     * Obtenir les statistiques de rate limiting
     */
    public function getStatistics($ip = null) {
        $ip = $ip ?? $this->ip;

        $stmt = mysqli_prepare($this->db,
            "SELECT endpoint, request_count, is_blocked, blocked_until
             FROM {$this->tableName}
             WHERE ip_address = ?
             ORDER BY last_request DESC");

        mysqli_stmt_bind_param($stmt, "s", $ip);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $stats = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $stats[] = $row;
        }

        return $stats;
    }

    /**
     * Obtenir les IPs bloquées
     */
    public function getBlockedIPs() {
        $sql = "SELECT DISTINCT ip_address, endpoint, blocked_until
                FROM {$this->tableName}
                WHERE is_blocked = TRUE AND blocked_until > NOW()
                ORDER BY blocked_until DESC";

        $result = mysqli_query($this->db, $sql);

        $blocked = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $blocked[] = $row;
        }

        return $blocked;
    }
}

// ========================================
// MIDDLEWARE DE RATE LIMITING
// ========================================

class RateLimitMiddleware {
    private $limiter;
    private $enabled = true;

    public function __construct($db) {
        $this->limiter = new RateLimiter($db);
    }

    /**
     * Vérifier et enregistrer une requête
     */
    public function checkRequest($limit = RATE_LIMIT_REQUESTS_PER_MINUTE) {
        if (!$this->enabled) {
            return true;
        }

        // Vérifier si la requête est limitée
        if ($this->limiter->isRateLimited(null, $limit)) {
            http_response_code(429); // Too Many Requests
            die(json_encode([
                'error' => 'Trop de requêtes. Veuillez réessayer plus tard.',
                'retry_after' => 60
            ]));
        }

        // Enregistrer la requête
        $this->limiter->recordRequest();

        return true;
    }

    /**
     * Désactiver le rate limiting (pour les tests)
     */
    public function disable() {
        $this->enabled = false;
    }

    /**
     * Activer le rate limiting
     */
    public function enable() {
        $this->enabled = true;
    }
}

?>
