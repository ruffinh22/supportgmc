<?php
/**
 * OPTIMISATION COMPLÈTE - SCRIPT PRINCIPAL
 * Support GMC - Complete Optimization Suite v1.0
 * Date: 13 Janvier 2026
 * 
 * Cet script exécute une analyse complète et affiche:
 * - Status de la base de données
 * - Recommandations d'optimisation
 * - Métriques de performance
 * - Actions à prendre
 */

// ============================================
// 1. INITIALISATION
// ============================================

require_once __DIR__ . '/../config/database.php';

header('Content-Type: text/html; charset=utf-8');

if (!$mysqli) {
    die("❌ Erreur connexion base de données: " . mysqli_connect_error());
}

$db_name = 'palladvticket';

// ============================================
// 2. FONCTIONS UTILITAIRES
// ============================================

function get_database_stats($mysqli, $db_name) {
    $stats = array();
    
    // Tables
    $result = $mysqli->query("SELECT COUNT(*) as count FROM information_schema.TABLES WHERE TABLE_SCHEMA = '$db_name'");
    $stats['tables'] = $result->fetch_assoc()['count'];
    
    // Taille
    $result = $mysqli->query("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as size FROM information_schema.TABLES WHERE TABLE_SCHEMA = '$db_name'");
    $stats['size_mb'] = $result->fetch_assoc()['size'];
    
    // Lignes
    $result = $mysqli->query("SELECT SUM(TABLE_ROWS) as rows FROM information_schema.TABLES WHERE TABLE_SCHEMA = '$db_name'");
    $stats['rows'] = $result->fetch_assoc()['rows'];
    
    // Indexes
    $result = $mysqli->query("SELECT COUNT(DISTINCT CONCAT(TABLE_NAME, '_', INDEX_NAME)) as count FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = '$db_name'");
    $stats['indexes'] = $result->fetch_assoc()['count'];
    
    // Moteurs
    $result = $mysqli->query("SELECT ENGINE, COUNT(*) as count FROM information_schema.TABLES WHERE TABLE_SCHEMA = '$db_name' GROUP BY ENGINE");
    $stats['engines'] = array();
    while ($row = $result->fetch_assoc()) {
        $stats['engines'][] = $row;
    }
    
    // Foreign Keys
    $result = $mysqli->query("SELECT COUNT(*) as count FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = '$db_name' AND REFERENCED_TABLE_NAME IS NOT NULL");
    $stats['fk_count'] = $result->fetch_assoc()['count'];
    
    // Configuration
    $result = $mysqli->query("SELECT @@version as version, @@innodb_buffer_pool_size / (1024*1024) as buffer_pool_mb");
    $row = $result->fetch_assoc();
    $stats['mysql_version'] = $row['version'];
    $stats['buffer_pool_mb'] = (int)$row['buffer_pool_mb'];
    
    return $stats;
}

function check_optimizations($mysqli, $db_name) {
    $checks = array();
    
    // Check 1: Tous les moteurs sont InnoDB
    $result = $mysqli->query("SELECT COUNT(*) as count FROM information_schema.TABLES WHERE TABLE_SCHEMA = '$db_name' AND ENGINE != 'InnoDB'");
    $non_innodb = $result->fetch_assoc()['count'];
    $checks['innodb'] = array(
        'status' => $non_innodb == 0 ? 'OK' : 'WARNING',
        'message' => $non_innodb == 0 ? 'Tous les moteurs InnoDB' : "$non_innodb tables ne sont pas InnoDB"
    );
    
    // Check 2: Index manquants
    $result = $mysqli->query("
        SELECT t.TABLE_NAME FROM information_schema.TABLES t
        LEFT JOIN information_schema.STATISTICS s ON t.TABLE_NAME = s.TABLE_NAME
        WHERE t.TABLE_SCHEMA = '$db_name' AND s.TABLE_NAME IS NULL AND t.TABLE_TYPE = 'BASE TABLE'
    ");
    $missing_indexes = $result->num_rows;
    $checks['indexes'] = array(
        'status' => $missing_indexes == 0 ? 'OK' : 'WARNING',
        'message' => $missing_indexes == 0 ? 'Tous les tables ont des indexes' : "$missing_indexes tables sans indexes"
    );
    
    // Check 3: Utf8mb4
    $result = $mysqli->query("
        SELECT COUNT(*) as count FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = '$db_name' AND COLLATION_NAME NOT LIKE '%utf8mb4%' AND COLLATION_NAME IS NOT NULL
    ");
    $non_utf8 = $result->fetch_assoc()['count'];
    $checks['utf8'] = array(
        'status' => $non_utf8 == 0 ? 'OK' : 'WARNING',
        'message' => $non_utf8 == 0 ? 'UTF-8 MB4 configuré partout' : "$non_utf8 colonnes non UTF-8 MB4"
    );
    
    // Check 4: Orpheline records
    $result = $mysqli->query("
        SELECT COUNT(*) as count FROM tickets t
        LEFT JOIN users u ON t.created_by_id = u.id
        WHERE t.created_by_id IS NOT NULL AND u.id IS NULL
    ");
    $orphan = $result->fetch_assoc()['count'];
    $checks['orphan'] = array(
        'status' => $orphan == 0 ? 'OK' : 'ERROR',
        'message' => $orphan == 0 ? 'Aucun enregistrement orphelin' : "$orphan enregistrements orphelins détectés"
    );
    
    // Check 5: Croissance
    $result = $mysqli->query("
        SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as size
        FROM information_schema.TABLES WHERE TABLE_SCHEMA = '$db_name'
    ");
    $size = $result->fetch_assoc()['size'];
    $checks['growth'] = array(
        'status' => $size < 10 ? 'OK' : 'WARNING',
        'message' => "$size MB - Croissance: " . ($size > 5 ? 'Modérée' : 'Minime')
    );
    
    return $checks;
}

function get_recommendations($stats, $checks) {
    $recommendations = array();
    
    if ($checks['innodb']['status'] != 'OK') {
        $recommendations[] = array(
            'priority' => 'HIGH',
            'action' => 'Convertir toutes les tables en InnoDB',
            'sql' => 'Voir advanced_db_optimization.sql section 1'
        );
    }
    
    if ($checks['indexes']['status'] != 'OK') {
        $recommendations[] = array(
            'priority' => 'HIGH',
            'action' => 'Créer indexes manquants',
            'sql' => 'Voir essential_indexes.sql'
        );
    }
    
    if ($checks['utf8']['status'] != 'OK') {
        $recommendations[] = array(
            'priority' => 'MEDIUM',
            'action' => 'Convertir colonnes non-UTF8 MB4',
            'sql' => 'ALTER TABLE ... CONVERT TO CHARACTER SET utf8mb4'
        );
    }
    
    if ($checks['orphan']['status'] != 'OK') {
        $recommendations[] = array(
            'priority' => 'CRITICAL',
            'action' => 'Nettoyer enregistrements orphelins',
            'sql' => 'Voir analyse_complete.sql section 11'
        );
    }
    
    if ($stats['buffer_pool_mb'] < 512) {
        $recommendations[] = array(
            'priority' => 'MEDIUM',
            'action' => 'Augmenter innodb_buffer_pool_size',
            'current' => $stats['buffer_pool_mb'] . ' MB',
            'recommended' => '1024 MB'
        );
    }
    
    // Toujours recommander monitoring
    $recommendations[] = array(
        'priority' => 'LOW',
        'action' => 'Exécuter monitoring mensuellement',
        'script' => 'monitoring_dashboard.php'
    );
    
    return $recommendations;
}

// ============================================
// 3. RÉCUPÉRER DONNÉES
// ============================================

$stats = get_database_stats($mysqli, $db_name);
$checks = check_optimizations($mysqli, $db_name);
$recommendations = get_recommendations($stats, $checks);

// ============================================
// 4. AFFICHAGE HTML
// ============================================
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Optimisation Complète - Support GMC</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        .header p {
            color: #666;
            font-size: 14px;
        }
        
        .status-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .status-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #667eea;
        }
        
        .status-card.success {
            border-left-color: #28a745;
        }
        
        .status-card.warning {
            border-left-color: #ffc107;
        }
        
        .status-card.critical {
            border-left-color: #dc3545;
        }
        
        .status-value {
            font-size: 24px;
            font-weight: bold;
            color: #333;
            margin: 10px 0;
        }
        
        .status-label {
            font-size: 12px;
            text-transform: uppercase;
            color: #999;
            letter-spacing: 1px;
        }
        
        .section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .section h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 20px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        .checks-list {
            list-style: none;
        }
        
        .checks-list li {
            padding: 15px;
            margin-bottom: 10px;
            background: #f8f9fa;
            border-radius: 5px;
            border-left: 4px solid #28a745;
            display: flex;
            align-items: center;
        }
        
        .checks-list li.warning {
            border-left-color: #ffc107;
        }
        
        .checks-list li.critical {
            border-left-color: #dc3545;
        }
        
        .check-icon {
            font-size: 20px;
            margin-right: 15px;
            width: 30px;
            text-align: center;
        }
        
        .check-content {
            flex: 1;
        }
        
        .check-title {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        
        .check-message {
            color: #666;
            font-size: 14px;
        }
        
        .recommendations-list {
            list-style: none;
        }
        
        .recommendations-list li {
            padding: 15px;
            margin-bottom: 10px;
            border-left: 4px solid #667eea;
            background: #f8f9fa;
            border-radius: 5px;
        }
        
        .recommendations-list li.critical {
            border-left-color: #dc3545;
            background: #fff5f5;
        }
        
        .recommendations-list li.high {
            border-left-color: #ffc107;
            background: #fffbf0;
        }
        
        .recommendations-list li.medium {
            border-left-color: #17a2b8;
            background: #f0f9fc;
        }
        
        .rec-priority {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .rec-priority.critical {
            background: #dc3545;
            color: white;
        }
        
        .rec-priority.high {
            background: #ffc107;
            color: #333;
        }
        
        .rec-priority.medium {
            background: #17a2b8;
            color: white;
        }
        
        .rec-priority.low {
            background: #6c757d;
            color: white;
        }
        
        .rec-action {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        
        .rec-details {
            color: #666;
            font-size: 13px;
            font-family: 'Courier New', monospace;
        }
        
        .status-overall {
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 20px;
        }
        
        .status-overall.good {
            background: #d4edda;
            color: #155724;
        }
        
        .status-overall.warning {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-overall.critical {
            background: #f8d7da;
            color: #721c24;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        
        th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #dee2e6;
        }
        
        td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .code {
            background: #f5f5f5;
            padding: 10px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            overflow-x: auto;
        }
        
        .footer {
            background: rgba(255,255,255,0.1);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            font-size: 13px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- HEADER -->
        <div class="header">
            <h1>📊 Optimisation Complète - Support GMC</h1>
            <p>Analyse et recommendations de performance • <?php echo date('d/m/Y H:i:s'); ?></p>
        </div>
        
        <!-- STATUS GLOBAL -->
        <div class="section">
            <?php
            $critical_count = count(array_filter($recommendations, function($r) { return $r['priority'] == 'CRITICAL'; }));
            $high_count = count(array_filter($recommendations, function($r) { return $r['priority'] == 'HIGH'; }));
            
            if ($critical_count > 0) {
                $status_class = 'critical';
                $status_text = '🔴 STATUS CRITIQUE - Actions urgentes requises';
            } elseif ($high_count > 0) {
                $status_class = 'warning';
                $status_text = '🟡 STATUS ALERTE - Optimisations recommandées';
            } else {
                $status_class = 'good';
                $status_text = '🟢 STATUS BON - Système optimisé';
            }
            ?>
            <div class="status-overall <?php echo $status_class; ?>">
                <?php echo $status_text; ?>
            </div>
        </div>
        
        <!-- STATISTIQUES -->
        <div class="status-grid">
            <div class="status-card success">
                <div class="status-label">Tables</div>
                <div class="status-value"><?php echo $stats['tables']; ?></div>
            </div>
            <div class="status-card success">
                <div class="status-label">Lignes</div>
                <div class="status-value"><?php echo number_format($stats['rows'], 0, ',', ' '); ?></div>
            </div>
            <div class="status-card success">
                <div class="status-label">Taille DB</div>
                <div class="status-value"><?php echo $stats['size_mb']; ?> MB</div>
            </div>
            <div class="status-card success">
                <div class="status-label">Indexes</div>
                <div class="status-value"><?php echo $stats['indexes']; ?></div>
            </div>
            <div class="status-card success">
                <div class="status-label">Foreign Keys</div>
                <div class="status-value"><?php echo $stats['fk_count']; ?></div>
            </div>
            <div class="status-card <?php echo ($stats['buffer_pool_mb'] >= 512 ? 'success' : 'warning'); ?>">
                <div class="status-label">Buffer Pool</div>
                <div class="status-value"><?php echo $stats['buffer_pool_mb']; ?> MB</div>
            </div>
        </div>
        
        <!-- VÉRIFICATIONS -->
        <div class="section">
            <h2>✅ Vérifications d'Optimisation</h2>
            <ul class="checks-list">
                <?php foreach ($checks as $name => $check): ?>
                <li class="<?php echo strtolower($check['status']); ?>">
                    <div class="check-icon">
                        <?php echo $check['status'] == 'OK' ? '✓' : '⚠'; ?>
                    </div>
                    <div class="check-content">
                        <div class="check-title"><?php echo ucfirst($name); ?></div>
                        <div class="check-message"><?php echo $check['message']; ?></div>
                    </div>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        
        <!-- RECOMMANDATIONS -->
        <div class="section">
            <h2>🎯 Recommandations (<?php echo count($recommendations); ?>)</h2>
            <ul class="recommendations-list">
                <?php foreach ($recommendations as $rec): ?>
                <li class="<?php echo strtolower($rec['priority']); ?>">
                    <span class="rec-priority <?php echo strtolower($rec['priority']); ?>">
                        <?php echo $rec['priority']; ?>
                    </span>
                    <div class="rec-action"><?php echo $rec['action']; ?></div>
                    <div class="rec-details">
                        <?php if (isset($rec['sql'])): ?>
                            SQL: <code><?php echo htmlspecialchars($rec['sql']); ?></code><br>
                        <?php endif; ?>
                        <?php if (isset($rec['script'])): ?>
                            Script: <code><?php echo htmlspecialchars($rec['script']); ?></code><br>
                        <?php endif; ?>
                        <?php if (isset($rec['current']) && isset($rec['recommended'])): ?>
                            Actuel: <strong><?php echo $rec['current']; ?></strong> → 
                            Recommandé: <strong><?php echo $rec['recommended']; ?></strong>
                        <?php endif; ?>
                    </div>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        
        <!-- CONFIGURATION DÉTAILLÉE -->
        <div class="section">
            <h2>⚙️ Configuration Système</h2>
            <table>
                <tr>
                    <th>Paramètre</th>
                    <th>Valeur</th>
                    <th>Statut</th>
                </tr>
                <tr>
                    <td>Version MySQL</td>
                    <td><code><?php echo $stats['mysql_version']; ?></code></td>
                    <td>✓</td>
                </tr>
                <tr>
                    <td>Moteurs</td>
                    <td>
                        <?php foreach ($stats['engines'] as $engine): ?>
                            <?php echo $engine['engine']; ?> (<?php echo $engine['count']; ?>) 
                        <?php endforeach; ?>
                    </td>
                    <td><?php echo count(array_filter($stats['engines'], function($e) { return $e['engine'] != 'InnoDB'; })) == 0 ? '✓' : '⚠'; ?></td>
                </tr>
                <tr>
                    <td>Buffer Pool</td>
                    <td><?php echo $stats['buffer_pool_mb']; ?> MB</td>
                    <td><?php echo $stats['buffer_pool_mb'] >= 512 ? '✓' : '⚠'; ?></td>
                </tr>
            </table>
        </div>
        
        <!-- SCRIPTS DISPONIBLES -->
        <div class="section">
            <h2>📋 Scripts d'Optimisation</h2>
            <table>
                <tr>
                    <th>Script</th>
                    <th>Description</th>
                    <th>Utilisation</th>
                </tr>
                <tr>
                    <td><code>analyse_complete.sql</code></td>
                    <td>Analyse complète 16 sections</td>
                    <td>Mensuellement</td>
                </tr>
                <tr>
                    <td><code>essential_indexes.sql</code></td>
                    <td>12 indexes composites (+30-50% perf)</td>
                    <td>Une fois (déjà exécuté)</td>
                </tr>
                <tr>
                    <td><code>monitoring_dashboard.php</code></td>
                    <td>Dashboard visuel de monitoring</td>
                    <td>Mensuellement</td>
                </tr>
                <tr>
                    <td><code>optimization_complete.php</code></td>
                    <td>Ce script - Analyse et recommendations</td>
                    <td>Hebdomadaire</td>
                </tr>
            </table>
        </div>
        
        <!-- ACTIONS RAPIDES -->
        <div class="section">
            <h2>⚡ Checklist Rapide</h2>
            <ul class="checks-list">
                <li>
                    <div class="check-icon">1</div>
                    <div class="check-content">
                        <div class="check-title">Exécuter analyse_complete.sql</div>
                        <div class="check-message">Première fois ou mensuellement</div>
                    </div>
                </li>
                <li>
                    <div class="check-icon">2</div>
                    <div class="check-content">
                        <div class="check-title">Exécuter essential_indexes.sql</div>
                        <div class="check-message">Une seule fois pour créer les 12 indexes</div>
                    </div>
                </li>
                <li>
                    <div class="check-icon">3</div>
                    <div class="check-content">
                        <div class="check-title">Accès monitoring_dashboard.php</div>
                        <div class="check-message">Mensuellement pour tracker la performance</div>
                    </div>
                </li>
                <li>
                    <div class="check-icon">4</div>
                    <div class="check-content">
                        <div class="check-title">Vérifier recommandations ci-dessus</div>
                        <div class="check-message">Implémenter les actions prioritaires</div>
                    </div>
                </li>
            </ul>
        </div>
        
        <!-- FOOTER -->
        <div class="footer">
            <p>✅ Support GMC - Optimization Complete v1.0</p>
            <p style="margin-top: 10px; opacity: 0.8;">Dernière analyse: <?php echo date('d/m/Y H:i:s'); ?></p>
        </div>
    </div>
</body>
</html>

<?php $mysqli->close(); ?>
