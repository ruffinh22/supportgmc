<?php
/**
 * MONITORING DES PERFORMANCES - Support GMC
 * Script de surveillance et métriques
 * Version: 1.0 - 12 Janvier 2026
 */

class PerformanceMetrics {
    private $db;
    private $metrics = [];

    public function __construct($db) {
        $this->db = $db;
        $this->initDatabase();
    }

    private function initDatabase() {
        $sql = "CREATE TABLE IF NOT EXISTS performance_metrics (
            id INT AUTO_INCREMENT PRIMARY KEY,
            metric_name VARCHAR(100) NOT NULL,
            metric_value DECIMAL(10,4) NOT NULL,
            metric_unit VARCHAR(20) NOT NULL,
            timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            page_url VARCHAR(255),
            user_ip VARCHAR(45),
            INDEX idx_metric_name (metric_name),
            INDEX idx_timestamp (timestamp)
        )";

        mysqli_query($this->db, $sql);
    }

    public function recordMetric($name, $value, $unit = 'ms', $pageUrl = null) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $url = $pageUrl ?? $_SERVER['REQUEST_URI'] ?? 'unknown';

        $stmt = mysqli_prepare($this->db,
            "INSERT INTO performance_metrics (metric_name, metric_value, metric_unit, page_url, user_ip)
             VALUES (?, ?, ?, ?, ?)");

        mysqli_stmt_bind_param($stmt, "sdsss", $name, $value, $unit, $url, $ip);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    public function getMetrics($metricName = null, $hours = 24) {
        $where = "";
        $params = [];
        $types = "";

        if ($metricName) {
            $where = "WHERE metric_name = ?";
            $params[] = $metricName;
            $types .= "s";
        }

        $sql = "SELECT metric_name, AVG(metric_value) as avg_value,
                       MIN(metric_value) as min_value, MAX(metric_value) as max_value,
                       COUNT(*) as count, metric_unit
                FROM performance_metrics
                $where
                AND timestamp >= DATE_SUB(NOW(), INTERVAL ? HOUR)
                GROUP BY metric_name, metric_unit
                ORDER BY metric_name";

        $params[] = $hours;
        $types .= "i";

        $stmt = mysqli_prepare($this->db, $sql);
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $metrics = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $metrics[] = $row;
        }

        return $metrics;
    }

    public function getPageLoadTimes($hours = 24) {
        $sql = "SELECT page_url, AVG(metric_value) as avg_load_time,
                       COUNT(*) as requests
                FROM performance_metrics
                WHERE metric_name = 'page_load_time'
                AND timestamp >= DATE_SUB(NOW(), INTERVAL ? HOUR)
                GROUP BY page_url
                ORDER BY avg_load_time DESC";

        $stmt = mysqli_prepare($this->db, $sql);
        mysqli_stmt_bind_param($stmt, "i", $hours);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $pages = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $pages[] = $row;
        }

        return $pages;
    }

    public function getSlowQueries($threshold = 100, $hours = 24) {
        $sql = "SELECT * FROM performance_metrics
                WHERE metric_name = 'query_execution_time'
                AND metric_value > ?
                AND timestamp >= DATE_SUB(NOW(), INTERVAL ? HOUR)
                ORDER BY metric_value DESC
                LIMIT 50";

        $stmt = mysqli_prepare($this->db, $sql);
        mysqli_stmt_bind_param($stmt, "di", $threshold, $hours);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $queries = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $queries[] = $row;
        }

        return $queries;
    }

    public function generateReport($hours = 24) {
        $report = [
            'period' => $hours . ' hours',
            'generated_at' => date('Y-m-d H:i:s'),
            'metrics' => $this->getMetrics(null, $hours),
            'page_performance' => $this->getPageLoadTimes($hours),
            'slow_queries' => $this->getSlowQueries(100, $hours),
            'recommendations' => $this->generateRecommendations()
        ];

        return $report;
    }

    private function generateRecommendations() {
        $recommendations = [];

        // Analyser les métriques pour générer des recommandations
        $pageMetrics = $this->getPageLoadTimes(24);

        foreach ($pageMetrics as $page) {
            if ($page['avg_load_time'] > 2000) { // Plus de 2 secondes
                $recommendations[] = "Page {$page['page_url']} est lente ({$page['avg_load_time']}ms). Considérez l'optimisation.";
            }
        }

        $slowQueries = $this->getSlowQueries(500, 24);
        if (count($slowQueries) > 0) {
            $recommendations[] = count($slowQueries) . " requêtes lentes détectées. Vérifiez les indexes.";
        }

        return $recommendations;
    }

    public function cleanupOldData($days = 30) {
        $sql = "DELETE FROM performance_metrics WHERE timestamp < DATE_SUB(NOW(), INTERVAL ? DAY)";
        $stmt = mysqli_prepare($this->db, $sql);
        mysqli_stmt_bind_param($stmt, "i", $days);
        mysqli_stmt_execute($stmt);
        return mysqli_stmt_affected_rows($stmt);
    }
}

// ========================================
// FONCTIONS UTILITAIRES DE MONITORING
// ========================================

function startPerformanceTimer() {
    return microtime(true);
}

function endPerformanceTimer($startTime, $name = 'operation') {
    $duration = (microtime(true) - $startTime) * 1000; // Convertir en millisecondes
    return round($duration, 2);
}

function recordPageLoadTime($db, $loadTime, $pageUrl = null) {
    $monitor = new PerformanceMetrics($db);
    $monitor->recordMetric('page_load_time', $loadTime, 'ms', $pageUrl);
}

function recordQueryTime($db, $queryTime, $query = null) {
    $monitor = new PerformanceMetrics($db);
    $monitor->recordMetric('query_execution_time', $queryTime, 'ms', $query);
}

function recordMemoryUsage($db) {
    $memory = memory_get_peak_usage(true) / 1024 / 1024; // MB
    $monitor = new PerformanceMetrics($db);
    $monitor->recordMetric('memory_peak_usage', $memory, 'MB');
}

// ========================================
// DASHBOARD DE MONITORING
// ========================================

function displayPerformanceDashboard($db) {
    $monitor = new PerformanceMetrics($db);
    $report = $monitor->generateReport(24);

    echo "<div class='performance-dashboard'>";
    echo "<h2>Dashboard de Performance - Support GMC</h2>";
    echo "<p>Période: {$report['period']} | Généré le: {$report['generated_at']}</p>";

    // Métriques générales
    echo "<h3>Métriques Générales</h3>";
    echo "<table class='table table-striped'>";
    echo "<thead><tr><th>Métrique</th><th>Moyenne</th><th>Min</th><th>Max</th><th>Échantillons</th></tr></thead>";
    echo "<tbody>";
    foreach ($report['metrics'] as $metric) {
        echo "<tr>";
        echo "<td>{$metric['metric_name']} ({$metric['metric_unit']})</td>";
        echo "<td>" . number_format($metric['avg_value'], 2) . "</td>";
        echo "<td>" . number_format($metric['min_value'], 2) . "</td>";
        echo "<td>" . number_format($metric['max_value'], 2) . "</td>";
        echo "<td>{$metric['count']}</td>";
        echo "</tr>";
    }
    echo "</tbody></table>";

    // Performance des pages
    echo "<h3>Performance des Pages</h3>";
    echo "<table class='table table-striped'>";
    echo "<thead><tr><th>Page</th><th>Temps de chargement moyen</th><th>Requêtes</th></tr></thead>";
    echo "<tbody>";
    foreach ($report['page_performance'] as $page) {
        $status = $page['avg_load_time'] > 2000 ? 'danger' : ($page['avg_load_time'] > 1000 ? 'warning' : 'success');
        echo "<tr class='table-{$status}'>";
        echo "<td>{$page['page_url']}</td>";
        echo "<td>" . number_format($page['avg_load_time'], 2) . "ms</td>";
        echo "<td>{$page['requests']}</td>";
        echo "</tr>";
    }
    echo "</tbody></table>";

    // Recommandations
    if (!empty($report['recommendations'])) {
        echo "<h3>Recommandations d'Optimisation</h3>";
        echo "<ul class='list-group'>";
        foreach ($report['recommendations'] as $rec) {
            echo "<li class='list-group-item list-group-item-warning'>{$rec}</li>";
        }
        echo "</ul>";
    }

    echo "</div>";
}

// ========================================
// EXEMPLE D'UTILISATION
// ========================================

/*
// Dans votre code PHP principal :

// Démarrer le timer de performance
$startTime = startPerformanceTimer();

// ... votre code ...

// Enregistrer le temps de chargement de la page
$loadTime = endPerformanceTimer($startTime, 'page_load');
recordPageLoadTime($db, $loadTime, $_SERVER['REQUEST_URI']);

// Pour les requêtes database lentes
$queryStart = startPerformanceTimer();
// ... exécution de la requête ...
$queryTime = endPerformanceTimer($queryStart);
recordQueryTime($db, $queryTime, $query);

// Afficher le dashboard (dans une page admin)
displayPerformanceDashboard($db);
*/

?>