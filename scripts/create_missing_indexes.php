<?php
/**
 * SCRIPT DE CRÉATION DES INDEXES MANQUANTS
 * Support GMC - Optimisation de la Base de Données
 * Version: 1.0 - 12 Janvier 2026
 */

// Inclure la configuration de la base de données
require_once __DIR__ . '/../config/database.php';

class IndexCreator {
    private $db;
    private $created = [];
    private $skipped = [];
    private $errors = [];

    public function __construct($db) {
        $this->db = $db;
    }

    public function createAllIndexes() {
        echo "🔧 CRÉATION DES INDEXES MANQUANTS - Support GMC\n";
        echo "===============================================\n\n";

        // Tableau des indexes à créer
        $indexes = [
            // Table: users
            [
                'table' => 'users',
                'index_name' => 'idx_users_email',
                'columns' => ['email'],
                'unique' => true
            ],
            [
                'table' => 'users',
                'index_name' => 'idx_users_username',
                'columns' => ['username'],
                'unique' => true
            ],
            [
                'table' => 'users',
                'index_name' => 'idx_users_role',
                'columns' => ['role']
            ],
            [
                'table' => 'users',
                'index_name' => 'idx_users_country_id',
                'columns' => ['country_id']
            ],
            [
                'table' => 'users',
                'index_name' => 'idx_users_service_id',
                'columns' => ['service_id']
            ],
            [
                'table' => 'users',
                'index_name' => 'idx_users_created_at',
                'columns' => ['created_at']
            ],

            // Table: tickets
            [
                'table' => 'tickets',
                'index_name' => 'idx_tickets_created_by',
                'columns' => ['created_by_id']
            ],
            [
                'table' => 'tickets',
                'index_name' => 'idx_tickets_assigned_to',
                'columns' => ['assigned_to_id']
            ],
            [
                'table' => 'tickets',
                'index_name' => 'idx_tickets_status',
                'columns' => ['status']
            ],
            [
                'table' => 'tickets',
                'index_name' => 'idx_tickets_priority',
                'columns' => ['priority']
            ],
            [
                'table' => 'tickets',
                'index_name' => 'idx_tickets_type_id',
                'columns' => ['type_id']
            ],
            [
                'table' => 'tickets',
                'index_name' => 'idx_tickets_created_at',
                'columns' => ['created_at']
            ],
            [
                'table' => 'tickets',
                'index_name' => 'idx_tickets_status_created',
                'columns' => ['status', 'created_at']
            ],

            // Table: comments
            [
                'table' => 'comments',
                'index_name' => 'idx_comments_ticket_id',
                'columns' => ['ticket_id']
            ],
            [
                'table' => 'comments',
                'index_name' => 'idx_comments_user_id',
                'columns' => ['user_id']
            ],
            [
                'table' => 'comments',
                'index_name' => 'idx_comments_created_at',
                'columns' => ['created_at']
            ],

            // Table: ticket_history (peut ne pas exister)
            [
                'table' => 'ticket_history',
                'index_name' => 'idx_history_ticket_id',
                'columns' => ['ticket_id']
            ],
            [
                'table' => 'ticket_history',
                'index_name' => 'idx_history_user_id',
                'columns' => ['user_id']
            ],
            [
                'table' => 'ticket_history',
                'index_name' => 'idx_history_action',
                'columns' => ['action']
            ],
            [
                'table' => 'ticket_history',
                'index_name' => 'idx_history_timestamp',
                'columns' => ['timestamp']
            ],

            // Table: specifications
            [
                'table' => 'specifications',
                'index_name' => 'idx_specs_created_by',
                'columns' => ['created_by']
            ],

            // Table: tasks
            [
                'table' => 'tasks',
                'index_name' => 'idx_tasks_ticket_id',
                'columns' => ['ticket_id']
            ],
            [
                'table' => 'tasks',
                'index_name' => 'idx_tasks_assigned_to',
                'columns' => ['assigned_to']
            ],
            [
                'table' => 'tasks',
                'index_name' => 'idx_tasks_status',
                'columns' => ['status']
            ],
            [
                'table' => 'tasks',
                'index_name' => 'idx_tasks_priority',
                'columns' => ['priority']
            ],
            [
                'table' => 'tasks',
                'index_name' => 'idx_tasks_due_date',
                'columns' => ['due_date']
            ],

            // Table: email_logs (peut ne pas exister)
            [
                'table' => 'email_logs',
                'index_name' => 'idx_email_recipient',
                'columns' => ['recipient']
            ],
            [
                'table' => 'email_logs',
                'index_name' => 'idx_email_ticket_id',
                'columns' => ['ticket_id']
            ],
            [
                'table' => 'email_logs',
                'index_name' => 'idx_email_sent_at',
                'columns' => ['sent_at']
            ],

            // Table: audit_logs
            [
                'table' => 'audit_logs',
                'index_name' => 'idx_audit_user_id',
                'columns' => ['user_id']
            ],
            [
                'table' => 'audit_logs',
                'index_name' => 'idx_audit_action',
                'columns' => ['action']
            ],
            [
                'table' => 'audit_logs',
                'index_name' => 'idx_audit_timestamp',
                'columns' => ['timestamp']
            ],
            [
                'table' => 'audit_logs',
                'index_name' => 'idx_audit_user_action_timestamp',
                'columns' => ['user_id', 'action', 'timestamp']
            ],
        ];

        // Créer chaque index
        foreach ($indexes as $indexConfig) {
            $this->createIndex($indexConfig);
        }

        // Afficher le résumé
        $this->displaySummary();
    }

    private function createIndex($config) {
        $table = $config['table'];
        $indexName = $config['index_name'];
        $columns = $config['columns'];
        $unique = $config['unique'] ?? false;

        // Vérifier si la table existe
        $tableCheck = mysqli_query($this->db, "SHOW TABLES LIKE '$table'");
        if (!$tableCheck || mysqli_num_rows($tableCheck) == 0) {
            $this->skipped[] = "Table '$table' n'existe pas (index: $indexName)";
            return;
        }

        // Vérifier si toutes les colonnes existent
        $describeSql = "DESCRIBE $table";
        $describeResult = mysqli_query($this->db, $describeSql);
        $existingColumns = [];
        
        while ($row = mysqli_fetch_assoc($describeResult)) {
            $existingColumns[] = $row['Field'];
        }

        foreach ($columns as $column) {
            if (!in_array($column, $existingColumns)) {
                $this->skipped[] = "Colonne '$column' n'existe pas dans la table '$table' (index: $indexName)";
                return;
            }
        }

        // Vérifier si l'index existe déjà
        $indexCheck = mysqli_query($this->db, 
            "SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS 
             WHERE TABLE_NAME = '$table' AND INDEX_NAME = '$indexName'");

        if ($indexCheck && mysqli_num_rows($indexCheck) > 0) {
            $this->skipped[] = "Index '$indexName' existe déjà sur la table '$table'";
            return;
        }

        // Construire la requête CREATE INDEX
        $columnsStr = implode(', ', $columns);
        $uniqueStr = $unique ? 'UNIQUE ' : '';
        $sql = "CREATE {$uniqueStr}INDEX $indexName ON $table ($columnsStr)";

        // Exécuter la création de l'index
        if (mysqli_query($this->db, $sql)) {
            $this->created[] = "Index '$indexName' créé sur $table ($columnsStr)";
            echo "✅ Index '$indexName' créé sur la table '$table'\n";
        } else {
            $this->errors[] = "Erreur lors de la création de l'index '$indexName': " . mysqli_error($this->db);
            echo "❌ Erreur créant l'index '$indexName': " . mysqli_error($this->db) . "\n";
        }
    }

    private function displaySummary() {
        echo "\n===============================================\n";
        echo "📊 RÉSUMÉ DE LA CRÉATION DES INDEXES\n";
        echo "===============================================\n\n";

        echo "✅ INDEXES CRÉÉS: " . count($this->created) . "\n";
        foreach ($this->created as $msg) {
            echo "   • $msg\n";
        }

        echo "\n⏭️ INDEXES IGNORÉS: " . count($this->skipped) . "\n";
        foreach ($this->skipped as $msg) {
            echo "   • $msg\n";
        }

        if (!empty($this->errors)) {
            echo "\n❌ ERREURS: " . count($this->errors) . "\n";
            foreach ($this->errors as $msg) {
                echo "   • $msg\n";
            }
        }

        echo "\n===============================================\n";
        echo "Total: " . (count($this->created) + count($this->skipped) + count($this->errors)) . " index(es) traité(s)\n";
        echo "Créés: " . count($this->created) . " | Ignorés: " . count($this->skipped) . " | Erreurs: " . count($this->errors) . "\n";

        if (count($this->errors) == 0) {
            echo "\n🎉 Tous les indexes ont été traités avec succès!\n";
        } else {
            echo "\n⚠️ Certains indexes n'ont pas pu être créés. Vérifiez les erreurs ci-dessus.\n";
        }
    }

    public function optimizeAllTables() {
        echo "\n🔧 OPTIMISATION DES TABLES\n";
        echo "===========================\n\n";

        // Obtenir la liste de toutes les tables
        $result = mysqli_query($this->db, "SHOW TABLES");

        if (!$result) {
            echo "❌ Erreur lors de la récupération des tables: " . mysqli_error($this->db) . "\n";
            return;
        }

        $optimized = 0;
        while ($row = mysqli_fetch_row($result)) {
            $table = $row[0];

            if (mysqli_query($this->db, "OPTIMIZE TABLE $table")) {
                echo "✅ Table '$table' optimisée\n";
                $optimized++;
            } else {
                echo "❌ Erreur optimisant la table '$table': " . mysqli_error($this->db) . "\n";
            }
        }

        echo "\n📊 Total: $optimized table(s) optimisée(s)\n";
    }

    public function analyzeAllTables() {
        echo "\n🔍 ANALYSE DES TABLES\n";
        echo "======================\n\n";

        // Obtenir la liste de toutes les tables
        $result = mysqli_query($this->db, "SHOW TABLES");

        if (!$result) {
            echo "❌ Erreur lors de la récupération des tables: " . mysqli_error($this->db) . "\n";
            return;
        }

        $analyzed = 0;
        while ($row = mysqli_fetch_row($result)) {
            $table = $row[0];

            if (mysqli_query($this->db, "ANALYZE TABLE $table")) {
                echo "✅ Table '$table' analysée\n";
                $analyzed++;
            } else {
                echo "❌ Erreur analysant la table '$table': " . mysqli_error($this->db) . "\n";
            }
        }

        echo "\n📊 Total: $analyzed table(s) analysée(s)\n";
    }
}

// ========================================
// EXÉCUTION DU SCRIPT
// ========================================

if (!isset($link) || !$link) {
    die("❌ Erreur: Impossible de se connecter à la base de données.\n");
}

$creator = new IndexCreator($link);

// Créer les indexes
$creator->createAllIndexes();

// Optimiser les tables
$creator->optimizeAllTables();

// Analyser les tables
$creator->analyzeAllTables();

echo "\n✅ Script terminé!\n";

// Fermer la connexion
mysqli_close($link);

?>