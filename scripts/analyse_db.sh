#!/bin/bash
# ========================================
# SCRIPT D'ANALYSE COMPLÈTE BASE DE DONNÉES
# Support GMC - Database Analysis
# Usage: bash analyse_db.sh
# ========================================

echo "📊 ANALYSE COMPLÈTE BASE DE DONNÉES"
echo "===================================="
echo ""

# Configuration
DB_USER=${1:-root}
DB_PASS=${2:-}
DB_HOST=${3:-localhost}
DB_NAME="palladvticket"

echo "Paramètres:"
echo "  Base de données: $DB_NAME"
echo "  Utilisateur: $DB_USER"
echo "  Hôte: $DB_HOST"
echo ""

# Commande MySQL de base
if [ -z "$DB_PASS" ]; then
    MYSQL_CMD="mysql -u $DB_USER -h $DB_HOST $DB_NAME"
else
    MYSQL_CMD="mysql -u $DB_USER -p$DB_PASS -h $DB_HOST $DB_NAME"
fi

# Vérifier connexion
echo "🔍 Vérification de connexion..."
$MYSQL_CMD -e "SELECT 1" > /dev/null 2>&1
if [ $? -ne 0 ]; then
    echo "❌ Erreur: Impossible de se connecter à la base de données"
    echo "Vérifiez:"
    echo "  - MySQL est en cours d'exécution"
    echo "  - Identifiants corrects"
    echo "  - Hôte accessible"
    exit 1
fi
echo "✅ Connexion OK"
echo ""

# Créer fichier de sortie
OUTPUT_FILE="db_analysis_$(date +%Y%m%d_%H%M%S).txt"
echo "📝 Résultats seront sauvegardés dans: $OUTPUT_FILE"
echo ""

# Exécuter l'analyse
echo "⏳ Analyse en cours... (2-5 min selon la taille de la BD)"
echo ""

$MYSQL_CMD << 'EOF' | tee -a "$OUTPUT_FILE"

-- ========================================
-- 1. VÉRIFICATION INTÉGRITÉ
-- ========================================
SELECT '📋 ===== VÉRIFICATION INTÉGRITÉ =====' AS '';

CHECK TABLE tickets, comments, tasks, users, specifications, audit_logs;

-- ========================================
-- 2. ANALYSE DES TABLES
-- ========================================
SELECT '📊 ===== ANALYSE DES TABLES =====' AS '';

ANALYZE TABLE tickets, comments, tasks, users, specifications, audit_logs, 
             ticket_types, services, countries, directions;

-- ========================================
-- 3. TAILLE DES TABLES
-- ========================================
SELECT '💾 ===== TAILLE DES TABLES (MB) =====' AS '';

SELECT 
    TABLE_NAME,
    ROUND(((data_length + index_length) / 1024 / 1024), 2) AS 'Taille Total',
    ROUND((data_length / 1024 / 1024), 2) AS 'Données',
    ROUND((index_length / 1024 / 1024), 2) AS 'Index',
    TABLE_ROWS AS 'Lignes'
FROM information_schema.TABLES 
WHERE TABLE_SCHEMA = 'palladvticket'
ORDER BY (data_length + index_length) DESC;

-- ========================================
-- 4. INDEXES
-- ========================================
SELECT '🔑 ===== RÉSUMÉ INDEXES =====' AS '';

SELECT 
    TABLE_NAME,
    COUNT(*) AS 'Nombre indexes',
    SUM(SEQ_IN_INDEX) AS 'Colonnes indexées'
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = 'palladvticket'
    AND INDEX_NAME != 'PRIMARY'
GROUP BY TABLE_NAME
ORDER BY TABLE_NAME;

-- ========================================
-- 5. MOTEUR DES TABLES
-- ========================================
SELECT '⚙️  ===== MOTEUR DES TABLES =====' AS '';

SELECT 
    TABLE_NAME,
    ENGINE,
    TABLE_ROWS
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'palladvticket'
ORDER BY TABLE_NAME;

-- ========================================
-- 6. CONFIGURATION SERVEUR
-- ========================================
SELECT '⚙️  ===== CONFIGURATION SERVEUR =====' AS '';

SELECT 
    @@version AS 'Version MySQL',
    @@max_connections AS 'Max connexions',
    ROUND(@@innodb_buffer_pool_size / (1024 * 1024), 0) AS 'Buffer pool (MB)',
    ROUND(@@query_cache_size / (1024 * 1024), 0) AS 'Query cache (MB)',
    @@innodb_flush_log_at_trx_commit AS 'Log durabilité (1=Safe, 2=Fast)';

-- ========================================
-- 7. ESPACE DISQUE UTILISÉ
-- ========================================
SELECT '💿 ===== ESPACE DISQUE UTILISÉ =====' AS '';

SELECT 
    ROUND(SUM(data_length + index_length) / 1024 / 1024 / 1024, 2) AS 'Total BD (GB)',
    ROUND(SUM(data_length) / 1024 / 1024, 2) AS 'Données (MB)',
    ROUND(SUM(index_length) / 1024 / 1024, 2) AS 'Index (MB)'
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'palladvticket';

-- ========================================
-- 8. RÉSUMÉ FINAL
-- ========================================
SELECT '✅ ===== ANALYSE TERMINÉE =====' AS '';
SELECT CONCAT('Date: ', NOW()) AS '';
SELECT 'Prochaines étapes: Consulter le fichier d''analyse' AS '';

EOF

echo ""
echo "✅ Analyse terminée!"
echo "📄 Résultats sauvegardés dans: $OUTPUT_FILE"
echo ""
echo "📊 Résumé rapide:"
$MYSQL_CMD -e "
SELECT 
    'Tables' AS 'Type',
    COUNT(*) AS 'Nombre'
FROM information_schema.TABLES 
WHERE TABLE_SCHEMA = 'palladvticket'
UNION ALL
SELECT 'Indexes', COUNT(*) 
FROM information_schema.STATISTICS 
WHERE TABLE_SCHEMA = 'palladvticket' AND INDEX_NAME != 'PRIMARY'
UNION ALL
SELECT 'Lignes totales', SUM(TABLE_ROWS)
FROM information_schema.TABLES 
WHERE TABLE_SCHEMA = 'palladvticket'
UNION ALL
SELECT 'Taille (MB)', ROUND(SUM(data_length + index_length) / 1024 / 1024, 2)
FROM information_schema.TABLES 
WHERE TABLE_SCHEMA = 'palladvticket';
"

echo ""
echo "🎯 Prochaines étapes:"
echo "  1. Consulter $OUTPUT_FILE"
echo "  2. Identifier optimisations nécessaires"
echo "  3. Créer les indexes manquants"
echo "  4. Planifier maintenance si nécessaire"
