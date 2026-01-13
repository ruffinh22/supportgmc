-- ========================================
-- OPTIMISATION COMPLÈTE ET AVANCÉE DE LA BASE DE DONNÉES
-- Support GMC - Performance Optimization v2.0
-- Date: 12 Janvier 2026
-- ========================================

USE palladvticket;

-- ========================================
-- 1. OPTIMISATION AVANCÉE DES TABLES
-- ========================================

-- Configuration des tables pour de meilleures performances
ALTER TABLE tickets ENGINE=InnoDB;
ALTER TABLE comments ENGINE=InnoDB;
ALTER TABLE tasks ENGINE=InnoDB;
ALTER TABLE users ENGINE=InnoDB;
ALTER TABLE specifications ENGINE=InnoDB;
ALTER TABLE audit_logs ENGINE=InnoDB;

-- Analyse et optimisation de toutes les tables
ANALYZE TABLE tickets, comments, tasks, users, specifications, audit_logs, ticket_types, services, countries, directions;

-- Optimisation des tables
OPTIMIZE TABLE tickets, comments, tasks, users, specifications, audit_logs, ticket_types, services, countries, directions;

-- ========================================
-- 2. INDEXES OPTIMISÉS ET COMPOSITES
-- ========================================

-- Indexes composites pour les requêtes fréquentes
CREATE INDEX idx_tickets_status_created ON tickets(status, created_at DESC);
CREATE INDEX idx_tickets_user_status ON tickets(created_by_id, status);
CREATE INDEX idx_tickets_assigned_status ON tickets(assigned_to_id, status);
CREATE INDEX idx_tickets_type_status ON tickets(type_id, status);

-- Indexes pour les tâches
CREATE INDEX idx_tasks_assigned_status ON tasks(assigned_to_id, status);
CREATE INDEX idx_tasks_ticket_status ON tasks(ticket_id, status);

-- Indexes pour les commentaires
CREATE INDEX idx_comments_ticket_created ON comments(ticket_id, created_at DESC);
CREATE INDEX idx_comments_user_created ON comments(user_id, created_at DESC);

-- Indexes pour les logs d'audit
CREATE INDEX idx_audit_logs_user_action ON audit_logs(user_id, action, created_at DESC);
CREATE INDEX idx_audit_logs_table_action ON audit_logs(table_name, action, created_at DESC);

-- Indexes pour les spécifications
CREATE INDEX idx_specifications_status_created ON specifications(status, created_at DESC);
CREATE INDEX idx_specifications_user_status ON specifications(created_by_id, status);

-- ========================================
-- 3. PARTITIONNEMENT DES TABLES (POUR DONNÉES HISTORIQUES)
-- ========================================

-- Partitionnement de la table audit_logs par mois (si beaucoup de données)
-- ALTER TABLE audit_logs PARTITION BY RANGE (YEAR(created_at)) (
--     PARTITION p2024 VALUES LESS THAN (2025),
--     PARTITION p2025 VALUES LESS THAN (2026),
--     PARTITION p2026 VALUES LESS THAN (2027),
--     PARTITION p_future VALUES LESS THAN MAXVALUE
-- );

-- ========================================
-- 4. OPTIMISATION DES REQUÊTES FRÉQUENTES
-- ========================================

-- Vue matérialisée pour les statistiques (si MySQL 5.7+)
-- CREATE VIEW ticket_stats AS
-- SELECT
--     COUNT(*) as total_tickets,
--     SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open_tickets,
--     SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed_tickets,
--     AVG(TIMESTAMPDIFF(HOUR, created_at, updated_at)) as avg_resolution_time
-- FROM tickets;

-- ========================================
-- 5. CONFIGURATION DE CACHE QUERY
-- ========================================

-- Activer le cache de requêtes pour les requêtes répétitives
SET GLOBAL query_cache_size = 268435456; -- 256MB
SET GLOBAL query_cache_type = ON;
SET GLOBAL query_cache_limit = 1048576; -- 1MB par requête

-- ========================================
-- 6. OPTIMISATION INNODB
-- ========================================

-- Configuration du pool de buffers InnoDB (à ajuster selon la RAM disponible)
SET GLOBAL innodb_buffer_pool_size = 1073741824; -- 1GB (ajuster selon RAM serveur)
SET GLOBAL innodb_log_file_size = 268435456; -- 256MB
SET GLOBAL innodb_flush_log_at_trx_commit = 2; -- Performance vs Durabilité

-- ========================================
-- 7. NETTOYAGE AUTOMATISÉ DES DONNÉES
-- ========================================

-- Supprimer automatiquement les anciennes données (optionnel)
-- DELIMITER //
-- CREATE EVENT cleanup_old_data
-- ON SCHEDULE EVERY 1 MONTH
-- DO
-- BEGIN
--     -- Supprimer les logs d'audit de plus de 6 mois
--     DELETE FROM audit_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 6 MONTH);
--
--     -- Archiver les tickets fermés de plus de 1 an
--     -- INSERT INTO tickets_archived SELECT * FROM tickets
--     -- WHERE status = 'closed' AND created_at < DATE_SUB(NOW(), INTERVAL 1 YEAR);
--     -- DELETE FROM tickets WHERE status = 'closed' AND created_at < DATE_SUB(NOW(), INTERVAL 1 YEAR);
-- END//
-- DELIMITER ;

-- ========================================
-- 8. MONITORING DES PERFORMANCES
-- ========================================

-- Créer une table pour monitorer les performances
CREATE TABLE IF NOT EXISTS performance_metrics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    metric_name VARCHAR(100) NOT NULL,
    metric_value DECIMAL(10,2),
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_metric_name_time (metric_name, recorded_at)
);

-- ========================================
-- 9. OPTIMISATION DES CONNEXIONS
-- ========================================

-- Configuration des connexions (à ajuster dans my.cnf)
-- max_connections = 200
-- wait_timeout = 28800
-- interactive_timeout = 28800
-- max_connect_errors = 100000

-- ========================================
-- 10. VÉRIFICATIONS FINALES
-- ========================================

-- Vérifier les indexes utilisés
SELECT
    object_schema,
    object_name,
    index_name,
    count_read,
    count_fetch,
    count_insert,
    count_update,
    count_delete
FROM performance_schema.table_io_waits_summary_by_index_usage
WHERE object_schema = 'palladvticket'
ORDER BY (count_read + count_fetch) DESC;

-- Analyser les requêtes lentes
SELECT
    sql_text,
    exec_count,
    avg_timer_wait/1000000000 as avg_time_sec,
    max_timer_wait/1000000000 as max_time_sec
FROM performance_schema.events_statements_summary_by_digest
WHERE schema_name = 'palladvticket'
ORDER BY avg_timer_wait DESC
LIMIT 10;

-- ========================================
-- RECOMMANDATIONS SUPPLÉMENTAIRES
-- ========================================

/*
POUR UNE OPTIMISATION COMPLÈTE :

1. CONFIGURATION SERVEUR (my.cnf/ini) :
   - innodb_buffer_pool_size = 70% de la RAM
   - query_cache_size = 256M
   - max_connections = 200
   - innodb_flush_log_at_trx_commit = 2 (performance)

2. PHP OPTIMISATIONS :
   - opcache.enable=1
   - opcache.memory_consumption=256
   - opcache.max_accelerated_files=7963
   - realpath_cache_size=4096K

3. SERVEUR WEB :
   - Activer compression GZIP
   - Configurer cache headers
   - Utiliser HTTP/2
   - CDN pour les assets statiques

4. MONITORING :
   - New Relic ou équivalent
   - Slow query log activé
   - Monitoring des métriques système
*/