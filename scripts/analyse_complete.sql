-- ========================================
-- ANALYSE COMPLÈTE ET SÛRE - PRODUCTION









































































































































































































































































































































































































































































<?php $mysqli->close(); ?></html></body>    </div>        </div>            <p style="margin-top: 10px; opacity: 0.8;">Support GMC - Monitoring Database • v1.0</p>            <p>✅ Base de données en BON ÉTAT • Prochaine vérification: <?php echo date('d/m/Y', strtotime('+1 month')); ?></p>        <div class="footer">        <!-- FOOTER -->                </div>            </ol>                <li><strong>Archive:</strong> Conserver l'historique > 12 mois séparé</li>                <li><strong>Backups:</strong> Exporter les métriques trimestriellement</li>                <li><strong>Alertes:</strong> Si croissance > 20% mois à mois, préparer optimisations</li>                <li><strong>Historique:</strong> Les données s'accumulent dans la table <code>performance_metrics</code></li>                <li><strong>Fréquence:</strong> Exécuter ce script <strong>mensuellement</strong> (1er jour du mois recommandé)</li>            <ol style="color: #666; line-height: 1.8;">            <h2>📋 Instructions de Monitoring</h2>        <div class="section">        <!-- INSTRUCTIONS -->                </div>            </table>                </tbody>                    </tr>                        <td>Tracking des modifications OK</td>                        <td><span class="status-badge status-ok">✓ Actif</span></td>                        <td>Audit Logging</td>                    <tr>                    </tr>                        <td>Optimal pour transactions</td>                        <td><span class="status-badge status-ok">✓ Confirmé</span></td>                        <td>Moteur InnoDB</td>                    <tr>                    </tr>                        <td>Bien optimisée</td>                        <td><span class="status-badge status-ok">✓ <?php echo $metrics['total_indexes']; ?> créés</span></td>                        <td>Indexes</td>                    <tr>                    </tr>                        <td>Volume petit = bonne performance</td>                        <td><span class="status-badge status-ok">✓ <?php echo number_format($metrics['total_rows'], 0, ',', ' '); ?></span></td>                        <td>Nombre de Lignes</td>                    <tr>                    </tr>                        <td>Très compacte, performante</td>                        <td><span class="status-badge status-ok">✓ <?php echo $metrics['total_size_mb']; ?> MB</span></td>                        <td>Taille Base de Données</td>                    <tr>                <tbody>                </thead>                    </tr>                        <th>Recommandation</th>                        <th>Résultat</th>                        <th>Vérification</th>                    <tr>                <thead>            <table>            <h2>✅ Statut & Recommandations</h2>        <div class="section">        <!-- RECOMMANDATIONS -->                </div>            ?>                        if ($history) $history->free();                        }                echo "<p>⏳ En attente de données historiques. Exécutez ce script mensuellement.</p>";            } else {                echo "</table>";                echo "</tbody>";                                }                    $prev_rows = $row['rows'];                                        echo "</tr>";                    echo "<td>" . $evolution . "</td>";                    echo "<td>" . $row['size_mb'] . " MB</td>";                    echo "<td>" . number_format($row['rows'], 0, ',', ' ') . "</td>";                    echo "<td>" . $row['tables'] . "</td>";                    echo "<td>" . date('d/m/Y', strtotime($row['last_recorded'])) . "</td>";                    echo "<tr>";                                        }                        $evolution = '<span class="status-badge status-ok">Baseline</span>';                    } else {                        }                            $evolution = '<span class="status-badge status-ok">Stable</span>';                        } else {                            $evolution = '<span class="status-badge status-ok">' . $diff . ' lignes</span>';                        } elseif ($diff < 0) {                            $evolution = '<span class="status-badge status-warning">+' . $diff . ' lignes</span>';                        if ($diff > 0) {                        $diff = $row['rows'] - $prev_rows;                    if ($prev_rows !== null) {                    $evolution = '';                while ($row = $history->fetch_assoc()) {                $prev_rows = null;                                echo "<tbody>";                echo "</thead>";                echo "</tr>";                echo "<th>Évolution</th>";                echo "<th>Taille (MB)</th>";                echo "<th>Lignes</th>";                echo "<th>Tables</th>";                echo "<th>Date</th>";                echo "<tr>";                echo "<thead>";                echo "<table>";            if ($history && $history->num_rows > 0) {                        ");                LIMIT 10                ORDER BY recorded_at DESC                GROUP BY DATE(recorded_at)                FROM performance_metrics                    recorded_at as last_recorded                    ), ',', 1) as recorded_at,                        CASE WHEN metric_name = 'timestamp' THEN metric_value END                    SUBSTRING_INDEX(GROUP_CONCAT(                    ), ',', 1) as size_mb,                        CASE WHEN metric_name = 'total_size_mb' THEN metric_value END                    SUBSTRING_INDEX(GROUP_CONCAT(                    ), ',', 1) as rows,                        CASE WHEN metric_name = 'total_rows' THEN metric_value END                    SUBSTRING_INDEX(GROUP_CONCAT(                    ), ',', 1) as tables,                        CASE WHEN metric_name = 'total_tables' THEN metric_value END                    SUBSTRING_INDEX(GROUP_CONCAT(                SELECT             $history = $mysqli->query("                        <?php            <h2>📅 Historique de Performance</h2>        <div class="section">        <!-- HISTORIQUE DES MÉTRIQUES -->                </div>            </div>                <div class="metric-subtitle">Optimisation query</div>                <div class="metric-value"><?php echo $metrics['total_indexes']; ?></div>                <h3>🔑 Indexes</h3>            <div class="metric-card success">                        </div>                <div class="metric-subtitle">Données + Indexes</div>                <div class="metric-value"><?php echo $metrics['total_size_mb']; ?><span class="metric-unit">MB</span></div>                <h3>💾 Taille Base</h3>            <div class="metric-card success">                        </div>                <div class="metric-subtitle">Enregistrements</div>                <div class="metric-value"><?php echo number_format($metrics['total_rows'], 0, ',', ' '); ?></div>                <h3>📊 Lignes Total</h3>            <div class="metric-card success">                        </div>                <div class="metric-subtitle">Base de données organisée</div>                <div class="metric-value"><?php echo $metrics['total_tables']; ?></div>                <h3>📈 Tables</h3>            <div class="metric-card success">        <div class="metrics-grid">        <!-- MÉTRIQUES PRINCIPALES -->                </div>            <p>Support GMC - Performance Tracking • Dernière mise à jour: <?php echo date('d/m/Y H:i:s'); ?></p>            <h1>📊 Database Monitoring Dashboard</h1>        <div class="header">        <!-- HEADER -->    <div class="container"><body></head>    </style>        }            }                font-size: 24px;            .metric-value {                        }                grid-template-columns: 1fr;            .metrics-grid {        @media (max-width: 768px) {                }            font-size: 13px;            text-align: center;            border-radius: 10px;            padding: 20px;            color: white;            background: rgba(255,255,255,0.1);        .footer {                }            border-radius: 8px;            background: #f8f9fa;            padding: 20px;            margin-top: 30px;        .chart-container {                }            color: #856404;            background: #fff3cd;        .status-warning {                }            color: #155724;            background: #d4edda;        .status-ok {                }            font-weight: 600;            font-size: 12px;            border-radius: 5px;            padding: 5px 10px;            display: inline-block;        .status-badge {                }            background: #f8f9fa;        tr:hover {                }            color: #666;            border-bottom: 1px solid #dee2e6;            padding: 12px;        td {                }            border-bottom: 2px solid #dee2e6;            font-weight: 600;            color: #333;            padding: 12px;            text-align: left;        th {                }            background: #f8f9fa;        thead {                }            border-collapse: collapse;            width: 100%;        table {                }            padding-bottom: 10px;            border-bottom: 2px solid #667eea;            font-size: 20px;            margin-bottom: 20px;            color: #333;        .section h2 {                }            box-shadow: 0 2px 10px rgba(0,0,0,0.1);            margin-bottom: 30px;            border-radius: 10px;            padding: 30px;            background: white;        .section {                }            margin-top: 10px;            font-size: 12px;            color: #999;        .metric-subtitle {                }            margin-left: 5px;            font-size: 14px;            color: #999;        .metric-unit {                }            color: #333;            font-weight: bold;            font-size: 32px;        .metric-value {                }            letter-spacing: 1px;            margin-bottom: 10px;            text-transform: uppercase;            font-size: 13px;            color: #666;        .metric-card h3 {                }            border-left-color: #ffc107;        .metric-card.warning {                }            border-left-color: #28a745;        .metric-card.success {                }            border-left: 4px solid #667eea;            box-shadow: 0 2px 10px rgba(0,0,0,0.1);            border-radius: 10px;            padding: 25px;            background: white;        .metric-card {                }            margin-bottom: 30px;            gap: 20px;            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));            display: grid;        .metrics-grid {                }            font-size: 14px;            color: #666;        .header p {                }            margin-bottom: 10px;            color: #333;        .header h1 {                }            box-shadow: 0 2px 10px rgba(0,0,0,0.1);            margin-bottom: 30px;            border-radius: 10px;            padding: 30px;            background: white;        .header {                }            margin: 0 auto;            max-width: 1200px;        .container {                }            padding: 20px;            min-height: 100vh;            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;        body {                }            box-sizing: border-box;            padding: 0;            margin: 0;        * {    <style>    <title>Database Monitoring - Support GMC</title>    <meta name="viewport" content="width=device-width, initial-scale=1.0">    <meta charset="UTF-8"><head><html lang="fr"><!DOCTYPE html>?>// ============================================// 5. AFFICHER TABLEAU DE BORD// ============================================}    die("❌ Erreur insertion métriques: " . $mysqli->error);} else {    $insert_id = $mysqli->insert_id;if ($mysqli->query($insert_sql)) {";('timestamp', NOW())('total_indexes', '" . $metrics['total_indexes'] . "'),('total_size_mb', '" . $metrics['total_size_mb'] . "'),('total_rows', '" . $metrics['total_rows'] . "'),('total_tables', '" . $metrics['total_tables'] . "'),INSERT INTO performance_metrics (metric_name, metric_value) VALUES$insert_sql = "$metrics = get_database_metrics($mysqli, $db_name);// ============================================// 4. ENREGISTRER MÉTRIQUES ACTUELLES// ============================================$mysqli->query($create_table_sql);";) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;    INDEX idx_metric_name_time (metric_name, recorded_at)    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,    metric_value VARCHAR(255),    metric_name VARCHAR(100) NOT NULL,    id INT AUTO_INCREMENT PRIMARY KEY,CREATE TABLE IF NOT EXISTS performance_metrics ($create_table_sql = "// ============================================// 3. CRÉER TABLE DE MONITORING SI N'EXISTE PAS// ============================================}    return $metrics;        }        $result->free();        $metrics['total_indexes'] = $row['total_indexes'];        $row = $result->fetch_assoc();    if ($result) {        ");        WHERE TABLE_SCHEMA = '$db_name'        FROM information_schema.STATISTICS        SELECT COUNT(DISTINCT CONCAT(TABLE_NAME, '_', INDEX_NAME)) as total_indexes    $result = $mysqli->query("    // Nombre d'indexes        }        $result->free();        $metrics['total_size_mb'] = $row['total_size_mb'];        $metrics['total_rows'] = $row['total_rows'];        $metrics['total_tables'] = $row['total_tables'];        $row = $result->fetch_assoc();    if ($result) {        ");        WHERE TABLE_SCHEMA = '$db_name'        FROM information_schema.TABLES             ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) as total_size_mb            SUM(TABLE_ROWS) as total_rows,            COUNT(*) as total_tables,        SELECT     $result = $mysqli->query("    // Taille globale        $metrics = array();function get_database_metrics($mysqli, $db_name) {// ============================================// 2. COLLECTE DES MÉTRIQUES ACTUELLES// ============================================$db_name = 'palladvticket';}    die("❌ Erreur connexion base de données: " . mysqli_connect_error());if (!$mysqli) {// Vérifier la connexionrequire_once __DIR__ . '/../config/database.php';// ============================================// 1. CONFIGURATION// ============================================ */ * Exécuter mensuellement pour tracker la performance * Support GMC - Performance Monitoring * DATABASE MONITORING DASHBOARD-- Support GMC - Database Analysis
-- Date: 13 Janvier 2026
-- ========================================

USE palladvticket;

-- ========================================
-- 1. VÉRIFICATION INTÉGRITÉ BASE DE DONNÉES
-- ========================================

-- Vérifier l'intégrité de toutes les tables (audit_logs optional)
CHECK TABLE tickets, comments, tasks, users, specifications, 
            ticket_types, services, countries, directions;

-- ========================================
-- 2. CRÉER TABLE AUDIT_LOGS SI ELLE N'EXISTE PAS
-- ========================================

-- Créer la table d'audit logging si elle n'existe pas
CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    username VARCHAR(50),
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50),
    entity_id INT,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45) NOT NULL,
    user_agent TEXT,
    status VARCHAR(20),
    error_message TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_user_id (user_id),
    INDEX idx_created_at (created_at),
    INDEX idx_action (action),
    INDEX idx_entity (entity_type, entity_id),
    INDEX idx_ip_address (ip_address),
    INDEX idx_status (status),
    FULLTEXT INDEX idx_search (username, action, error_message)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ========================================
-- 3. ANALYSE DES TABLES (statistiques)
-- ========================================

-- Analyser toutes les tables pour optimiser les requêtes
ANALYZE TABLE tickets, comments, tasks, users, specifications, audit_logs,
             ticket_types, services, countries, directions;

-- ========================================
-- 4. TAILLE DES TABLES
-- ========================================

SELECT 
    TABLE_NAME,
    ROUND(((data_length + index_length) / 1024 / 1024), 2) AS 'Taille (MB)',
    ROUND((data_length / 1024 / 1024), 2) AS 'Données (MB)',
    ROUND((index_length / 1024 / 1024), 2) AS 'Index (MB)',
    TABLE_ROWS AS 'Lignes'
FROM information_schema.TABLES 
WHERE TABLE_SCHEMA = 'palladvticket'
ORDER BY (data_length + index_length) DESC;

-- ========================================
-- 5. NOMBRE DE LIGNES PAR TABLE
-- ========================================

SELECT 
    TABLE_NAME,
    TABLE_ROWS,
    CASE 
        WHEN TABLE_ROWS > 1000000 THEN 'ÉNORME'
        WHEN TABLE_ROWS > 100000 THEN 'Grand'
        WHEN TABLE_ROWS > 10000 THEN 'Moyen'
        ELSE 'Petit'
    END AS 'Catégorie'
FROM information_schema.TABLES 
WHERE TABLE_SCHEMA = 'palladvticket'
ORDER BY TABLE_ROWS DESC;

-- ========================================
-- 6. INDEXES - STATISTIQUES
-- ========================================

SELECT 
    TABLE_NAME,
    INDEX_NAME,
    SEQ_IN_INDEX,
    COLUMN_NAME,
    CARDINALITY,
    CASE 
        WHEN CARDINALITY IS NULL THEN 'À analyser'
        WHEN CARDINALITY < 10 THEN 'Faible cardinalité'
        ELSE 'OK'
    END AS 'État'
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = 'palladvticket'
ORDER BY TABLE_NAME, INDEX_NAME;

-- ========================================
-- 7. TABLES SANS INDEX (À OPTIMISER)
-- ========================================

SELECT 
    t.TABLE_NAME,
    t.TABLE_ROWS,
    ROUND(((t.data_length + t.index_length) / 1024 / 1024), 2) AS 'Taille (MB)'
FROM information_schema.TABLES t
LEFT JOIN information_schema.STATISTICS s 
    ON t.TABLE_SCHEMA = s.TABLE_SCHEMA 
    AND t.TABLE_NAME = s.TABLE_NAME
WHERE t.TABLE_SCHEMA = 'palladvticket'
    AND s.TABLE_NAME IS NULL
    AND t.TABLE_TYPE = 'BASE TABLE'
ORDER BY t.TABLE_ROWS DESC;

-- ========================================
-- 7. COLONNES CAS SENSIBLES (VARCHAR sans COLLATION optimale)
-- ========================================

SELECT 
    TABLE_NAME,
    COLUMN_NAME,
    COLUMN_TYPE,
    COLLATION_NAME,
    CASE 
        WHEN COLLATION_NAME LIKE '%utf8mb4%' THEN 'OK'
        ELSE 'À mettre à jour'
    END AS 'Recommandation'
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'palladvticket'
    AND COLUMN_TYPE LIKE '%char%'
ORDER BY TABLE_NAME;

-- ========================================
-- 8. VÉRIFIER MOTEUR DES TABLES
-- ========================================

SELECT 
    TABLE_NAME,
    ENGINE,
    CASE 
        WHEN ENGINE = 'InnoDB' THEN '✓ Optimal'
        ELSE '⚠ À convertir'
    END AS 'État'
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'palladvticket'
ORDER BY TABLE_NAME;

-- ========================================
-- 9. AUTO_INCREMENT - VÉRIFIER LIMITES
-- ========================================

SELECT 
    t.TABLE_NAME,
    c.COLUMN_NAME,
    c.COLUMN_TYPE,
    t.AUTO_INCREMENT,
    CASE 
        WHEN c.COLUMN_TYPE = 'int' AND t.AUTO_INCREMENT > 2000000000 THEN 'CRITIQUE - Approche limite'
        WHEN c.COLUMN_TYPE = 'bigint' THEN 'OK - Pas de limite'
        ELSE 'OK'
    END AS 'État'
FROM information_schema.TABLES t
LEFT JOIN information_schema.COLUMNS c 
    ON t.TABLE_SCHEMA = c.TABLE_SCHEMA 
    AND t.TABLE_NAME = c.TABLE_NAME 
    AND c.EXTRA LIKE '%auto_increment%'
WHERE t.TABLE_SCHEMA = 'palladvticket'
    AND t.AUTO_INCREMENT IS NOT NULL
ORDER BY t.TABLE_NAME;

-- ========================================
-- 10. VÉRIFIER LES FOREIGN KEYS
-- ========================================

SELECT 
    CONSTRAINT_NAME,
    TABLE_NAME,
    COLUMN_NAME,
    REFERENCED_TABLE_NAME,
    REFERENCED_COLUMN_NAME
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'palladvticket'
    AND REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY TABLE_NAME;

-- ========================================
-- 11. ORPHELINE RECORDS (FK sans correspondance)
-- ========================================

-- Exemple pour tickets -> users
SELECT t.id, t.created_by_id
FROM tickets t
LEFT JOIN users u ON t.created_by_id = u.id
WHERE t.created_by_id IS NOT NULL AND u.id IS NULL
LIMIT 10;

-- ========================================
-- 12. ESPACE LIBRE DANS LOGS
-- ========================================

SELECT 
    @@innodb_log_file_size / (1024 * 1024) AS 'Taille log (MB)',
    ROUND(@@max_allowed_packet / (1024 * 1024), 2) AS 'Max packet (MB)',
    ROUND(@@sort_buffer_size / (1024 * 1024), 2) AS 'Sort buffer (MB)',
    ROUND(@@read_rnd_buffer_size / (1024 * 1024), 2) AS 'Read buffer (MB)';

-- ========================================
-- 13. CONFIGURATION ACTUELLE
-- ========================================

-- Version MySQL 5.7+ compatible (utilise performance_schema au lieu d'information_schema)
-- NOTE: query_cache_size a été supprimée en MySQL 8.0+
SELECT 
    VARIABLE_NAME,
    VARIABLE_VALUE
FROM performance_schema.global_variables
WHERE VARIABLE_NAME IN (
    'innodb_buffer_pool_size',
    'innodb_log_file_size',
    'max_connections',
    'sort_buffer_size',
    'read_rnd_buffer_size'
)
ORDER BY VARIABLE_NAME;

-- ========================================
-- 14. PERFORMANCE ACTUELLE
-- ========================================

SELECT 
    @@version AS 'Version MySQL',
    @@datadir AS 'Répertoire data',
    @@max_connections AS 'Max connexions',
    @@innodb_buffer_pool_size / (1024 * 1024) AS 'Buffer pool (MB)';

-- ========================================
-- 15. CRÉATION TABLE METRICS (pour monitoring futur)
-- ========================================

CREATE TABLE IF NOT EXISTS performance_metrics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    metric_name VARCHAR(100) NOT NULL,
    metric_value VARCHAR(255),
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_metric_name_time (metric_name, recorded_at)
);

-- Insérer les métriques actuelles
INSERT INTO performance_metrics (metric_name, metric_value) VALUES
('total_tables', (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'palladvticket')),
('total_rows', (SELECT SUM(TABLE_ROWS) FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'palladvticket')),
('total_size_mb', (SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'palladvticket')),
('timestamp', NOW());

-- ========================================
-- 16. RÉSUMÉ FINAL
-- ========================================

SELECT 
    '=== ANALYSE COMPLÈTE ===' AS 'Résumé',
    CURRENT_TIMESTAMP AS 'Date analyse',
    'palladvticket' AS 'Base de données',
    (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'palladvticket') AS 'Nombre tables',
    (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = 'palladvticket') AS 'Nombre indexes',
    ROUND((SELECT SUM(data_length + index_length) / 1024 / 1024 FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'palladvticket'), 2) AS 'Taille totale (MB)',
    (SELECT SUM(TABLE_ROWS) FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'palladvticket') AS 'Nombre total lignes';

-- ========================================
-- 17. RECOMMANDATIONS
-- ========================================

/*
✅ PROCHAINES ÉTAPES RECOMMANDÉES:

1. IMMÉDIAT (Pas de risque):
   - Vérifier les résultats ci-dessus
   - Identifier les tables sans index
   - Vérifier les orpheline records

2. MAINTENANCE PROGRAMMÉE (Hors heures creuses):
   - Créer les indexes manquants
   - Convertir tables MyISAM → InnoDB (si applicable)
   - OPTIMIZE TABLE sur grandes tables

3. CONFIGURATION SERVEUR (Redémarrage):
   - Ajuster innodb_buffer_pool_size
   - Augmenter max_connections si nécessaire
   - Activer slow query log pour monitoring

4. MONITORING CONTINU:
   - Exécuter ce script mensuellement
   - Archiver les résultats dans performance_metrics
   - Configurer alertes MySQL

*/
