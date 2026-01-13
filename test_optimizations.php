<?php
/**
 * TESTS DE VALIDATION DES OPTIMISATIONS
 * Support GMC - Vérification post-déploiement
 * Version: 1.0 - 12 Janvier 2026
 */

class OptimizationValidator {
    private $results = [];
    private $db;

    public function __construct($db = null) {
        $this->db = $db;
    }

    public function runAllTests() {
        $this->results = [];

        echo "🧪 TESTS DE VALIDATION DES OPTIMISATIONS - Support GMC\n";
        echo "==================================================\n\n";

        $this->testDatabaseConnection();
        $this->testDatabaseOptimizations();
        $this->testPHPOptimizations();
        $this->testFilePermissions();
        $this->testSecurityFeatures();
        $this->testPerformanceFeatures();

        $this->displayResults();
    }

    private function testDatabaseConnection() {
        echo "🔍 Test de connexion à la base de données...\n";

        try {
            if ($this->db) {
                $result = mysqli_query($this->db, "SELECT 1");
                if ($result) {
                    $this->addResult('database_connection', true, 'Connexion DB réussie');
                } else {
                    $this->addResult('database_connection', false, 'Échec de la requête de test');
                }
            } else {
                $this->addResult('database_connection', false, 'Connexion DB non disponible');
            }
        } catch (Exception $e) {
            $this->addResult('database_connection', false, 'Erreur: ' . $e->getMessage());
        }
    }

    private function testDatabaseOptimizations() {
        echo "🔍 Test des optimisations de base de données...\n";

        if (!$this->db) {
            $this->addResult('db_optimizations', false, 'Base de données non disponible');
            return;
        }

        // Test des indexes
        $indexTest = mysqli_query($this->db, "SHOW INDEX FROM users WHERE Key_name = 'idx_users_email'");
        if (mysqli_num_rows($indexTest) > 0) {
            $this->addResult('db_indexes', true, 'Indexes présents');
        } else {
            $this->addResult('db_indexes', false, 'Indexes manquants');
        }

        // Test des variables d'optimisation
        $varsTest = mysqli_query($this->db, "SHOW VARIABLES LIKE 'innodb_buffer_pool_size'");
        if ($varsTest && mysqli_num_rows($varsTest) > 0) {
            $this->addResult('db_variables', true, 'Variables d\'optimisation configurées');
        } else {
            $this->addResult('db_variables', false, 'Variables d\'optimisation manquantes');
        }

        // Test de la table de métriques de performance
        $metricsTest = mysqli_query($this->db, "SHOW TABLES LIKE 'performance_metrics'");
        if (mysqli_num_rows($metricsTest) > 0) {
            $this->addResult('performance_metrics_table', true, 'Table de métriques créée');
        } else {
            $this->addResult('performance_metrics_table', false, 'Table de métriques manquante');
        }
    }

    private function testPHPOptimizations() {
        echo "🔍 Test des optimisations PHP...\n";

        // Test OPcache
        if (function_exists('opcache_get_status')) {
            $opcacheStatus = opcache_get_status();
            if ($opcacheStatus && $opcacheStatus['opcache_enabled']) {
                $this->addResult('opcache_enabled', true, 'OPcache activé');
            } else {
                $this->addResult('opcache_enabled', false, 'OPcache désactivé');
            }
        } else {
            $this->addResult('opcache_enabled', false, 'OPcache non disponible');
        }

        // Test des classes d'optimisation
        if (class_exists('DataCache')) {
            $this->addResult('optimization_classes', true, 'Classes d\'optimisation chargées');
        } else {
            $this->addResult('optimization_classes', false, 'Classes d\'optimisation manquantes');
        }

        // Test de la mémoire
        $memoryLimit = ini_get('memory_limit');
        // Ignorer les limites non définies (-1) et traiter 'unlimited'
        if ($memoryLimit === '-1' || $memoryLimit === 'unlimited') {
            $this->addResult('memory_limit', true, 'Limite mémoire illimitée (optimal)');
        } elseif ($this->convertToBytes($memoryLimit) >= 256 * 1024 * 1024) {
            $this->addResult('memory_limit', true, 'Limite mémoire suffisante: ' . $memoryLimit);
        } else {
            $this->addResult('memory_limit', false, 'Limite mémoire insuffisante: ' . $memoryLimit);
        }
    }

    private function testFilePermissions() {
        echo "🔍 Test des permissions de fichiers...\n";

        $criticalFiles = [
            'config/database.php' => 'readable',
            'includes/performance_optimizer.php' => 'readable',
            'scripts/advanced_db_optimization.sql' => 'readable'
        ];

        foreach ($criticalFiles as $file => $required) {
            if (file_exists($file)) {
                if ($required === 'readable' && is_readable($file)) {
                    $this->addResult("file_{$file}", true, "Fichier accessible: $file");
                } elseif ($required === 'writable' && is_writable($file)) {
                    $this->addResult("file_{$file}", true, "Fichier modifiable: $file");
                } else {
                    $this->addResult("file_{$file}", false, "Permissions insuffisantes: $file");
                }
            } else {
                $this->addResult("file_{$file}", false, "Fichier manquant: $file");
            }
        }
    }

    private function testSecurityFeatures() {
        echo "🔍 Test des fonctionnalités de sécurité...\n";

        // Charger les fichiers de sécurité
        $securityFiles = [
            'config/security_constants.php',
            'includes/rate_limiter.php'
        ];

        foreach ($securityFiles as $file) {
            if (file_exists($file)) {
                include_once($file);
            }
        }

        // Test des constantes de sécurité
        if (defined('CSRF_TOKEN_NAME')) {
            $this->addResult('csrf_protection', true, 'Protection CSRF configurée');
        } else {
            $this->addResult('csrf_protection', false, 'Protection CSRF manquante');
        }

        // Test du rate limiting
        if (class_exists('RateLimiter')) {
            $this->addResult('rate_limiting', true, 'Rate limiting disponible');
        } else {
            $this->addResult('rate_limiting', false, 'Rate limiting manquant');
        }

        // Test des sessions sécurisées
        if (ini_get('session.cookie_httponly') == 1) {
            $this->addResult('secure_sessions', true, 'Sessions sécurisées configurées');
        } else {
            $this->addResult('secure_sessions', false, 'Sessions non sécurisées');
        }
    }

    private function testPerformanceFeatures() {
        echo "🔍 Test des fonctionnalités de performance...\n";

        // Test du cache
        if (class_exists('DataCache')) {
            $cache = new DataCache();
            $cache->set('test_key', 'test_value');
            $value = $cache->get('test_key');
            if ($value === 'test_value') {
                $this->addResult('data_cache', true, 'Cache de données fonctionnel');
            } else {
                $this->addResult('data_cache', false, 'Cache de données défaillant');
            }
        }

        // Test du monitoring
        if (class_exists('PerformanceMetrics')) {
            $this->addResult('performance_monitor', true, 'Monitoring de performance disponible');
        } else {
            $this->addResult('performance_monitor', false, 'Monitoring de performance manquant');
        }

        // Test de la compression
        if (function_exists('gzcompress')) {
            $this->addResult('compression_available', true, 'Compression GZIP disponible');
        } else {
            $this->addResult('compression_available', false, 'Compression GZIP manquante');
        }
    }

    private function addResult($test, $passed, $message) {
        $this->results[] = [
            'test' => $test,
            'passed' => $passed,
            'message' => $message
        ];
    }

    private function displayResults() {
        echo "\n📊 RÉSULTATS DES TESTS\n";
        echo "======================\n\n";

        $passed = 0;
        $total = count($this->results);

        foreach ($this->results as $result) {
            $status = $result['passed'] ? '✅' : '❌';
            $color = $result['passed'] ? "\033[0;32m" : "\033[0;31m";
            $reset = "\033[0m";

            echo "{$status} {$color}{$result['message']}{$reset}\n";

            if ($result['passed']) {
                $passed++;
            }
        }

        echo "\n📈 SYNTHÈSE\n";
        echo "===========\n";
        echo "Tests réussis: $passed/$total (" . round(($passed/$total)*100, 1) . "%)\n";

        if ($passed == $total) {
            echo "\n🎉 Toutes les optimisations sont correctement configurées !\n";
        } elseif ($passed >= $total * 0.8) {
            echo "\n👍 La plupart des optimisations sont opérationnelles.\n";
            echo "Quelques ajustements mineurs peuvent être nécessaires.\n";
        } else {
            echo "\n⚠️ Plusieurs optimisations nécessitent une attention.\n";
            echo "Vérifiez la configuration et relancez le déploiement.\n";
        }

        // Recommandations
        $this->displayRecommendations();
    }

    private function displayRecommendations() {
        echo "\n💡 RECOMMANDATIONS\n";
        echo "==================\n";

        $failedTests = array_filter($this->results, function($r) { return !$r['passed']; });

        if (empty($failedTests)) {
            echo "✅ Aucune action corrective nécessaire.\n";
            return;
        }

        foreach ($failedTests as $test) {
            switch ($test['test']) {
                case 'database_connection':
                    echo "• Vérifiez la configuration de la base de données dans config/database.php\n";
                    break;
                case 'db_indexes':
                    echo "• Exécutez le script create_missing_indexes.php\n";
                    break;
                case 'opcache_enabled':
                    echo "• Activez OPcache dans la configuration PHP\n";
                    break;
                case 'memory_limit':
                    echo "• Augmentez memory_limit dans php.ini (recommandé: 256M)\n";
                    break;
                case 'secure_sessions':
                    echo "• Configurez les sessions sécurisées dans php.ini\n";
                    break;
                default:
                    echo "• Vérifiez la configuration pour: {$test['test']}\n";
            }
        }
    }

    private function convertToBytes($value) {
        $value = trim($value);
        $last = strtolower($value[strlen($value)-1]);
        $value = (int)$value;

        switch($last) {
            case 'g': $value *= 1024*1024*1024; break;
            case 'm': $value *= 1024*1024; break;
            case 'k': $value *= 1024; break;
        }

        return $value;
    }
}

// ========================================
// EXÉCUTION DES TESTS
// ========================================

// Inclure les fichiers nécessaires
require_once 'config/database.php';
require_once 'includes/performance_optimizer.php';
require_once 'includes/performance_monitor.php';

// Tester avec connexion DB si disponible
try {
    $db = $link; // Utiliser la variable $link du fichier database.php
    $validator = new OptimizationValidator($db);
} catch (Exception $e) {
    echo "⚠️ Connexion à la base de données non disponible pour les tests.\n";
    echo "Tests limités exécutés.\n\n";
    $validator = new OptimizationValidator();
}

$validator->runAllTests();

?>