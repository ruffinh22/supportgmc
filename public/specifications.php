<?php
require_once '../includes/session.php';
require_once '../config/database.php';

// Sécurité : Vérifier si l'utilisateur est connecté et a le bon rôle
if (!isset($_SESSION['loggedin']) || !in_array($_SESSION['role'], ['admin', 'agent', 'client'])) {
    header('Location: index.php');
    exit;
}

include '../includes/header.php';

// Fonction pour obtenir le badge de statut
function get_status_badge($status) {
    switch ($status) {
        case 'Brouillon': return '<span class="badge bg-secondary">Brouillon</span>';
        case 'En revue': return '<span class="badge bg-info text-dark">En revue</span>';
        case 'Approuvé': return '<span class="badge bg-success">Approuvé</span>';
        case 'Archivé': return '<span class="badge bg-dark">Archivé</span>';
        default: return '<span class="badge bg-light text-dark">' . htmlspecialchars($status) . '</span>';
    }
}

// Fonction pour obtenir le badge de priorité
function get_priority_badge($priority) {
    switch ($priority) {
        case 'Urgente': return '<span class="badge bg-danger">Urgente</span>';
        case 'Haute': return '<span class="badge bg-warning text-dark">Haute</span>';
        case 'Moyenne': return '<span class="badge bg-info text-dark">Moyenne</span>';
        case 'Basse': return '<span class="badge bg-secondary">Basse</span>';
        default: return '<span class="badge bg-light text-dark">' . htmlspecialchars($priority) . '</span>';
    }
}

$current_user_id = $_SESSION['id'];
$current_user_role = $_SESSION['role'];

// Récupérer les spécifications.
// Les admins voient tout.
// Les autres utilisateurs voient les projets qu'ils ont créés OU ceux auxquels ils sont associés.
$sql = "
    SELECT 
        s.id, s.project_name, s.client_name, s.budget_estimation, s.version, s.status, s.priority, s.updated_at, 
        u.username as created_by_username, 
        serv.name as service_name,
        (SELECT COUNT(t.id) FROM tasks t WHERE t.specification_id = s.id) as task_count
    FROM specifications s
    JOIN users u ON s.created_by = u.id
    LEFT JOIN services serv ON s.service_id = serv.id
    LEFT JOIN specification_stakeholders ss ON s.id = ss.specification_id";

if ($current_user_role !== 'admin') {
    $sql .= " WHERE s.created_by = ? OR ss.user_id = ?";
}
// Ajout d'un GROUP BY pour éviter les doublons causés par la jointure sur les stakeholders
$sql .= " GROUP BY s.id, u.username, serv.name";
$sql .= " ORDER BY s.updated_at DESC";

$stmt = mysqli_prepare($link, $sql);

if ($current_user_role !== 'admin' && $stmt) {
    mysqli_stmt_bind_param($stmt, "ii", $current_user_id, $current_user_id);
}

if ($stmt) {
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $specifications = mysqli_fetch_all($result, MYSQLI_ASSOC);
} else {
    // Gérer l'erreur de préparation de la requête
    $specifications = [];
    error_log('Erreur de préparation de la requête pour les spécifications : ' . mysqli_error($link));
}

$total_budget = array_sum(array_column($specifications, 'budget_estimation'));
?>

<div class="container mt-4">
    <?php if (isset($_SESSION['flash_message'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php 
        echo $_SESSION['flash_message']; 
        unset($_SESSION['flash_message']);
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h2 class="h3 mb-0"><i class="fas fa-book me-2"></i>Projets</h2>
                <div>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <a href="dashboard.php" class="btn btn-info">
                            <i class="fas fa-chart-line me-1"></i> Voir le Dashboard
                        </a>
                    <?php endif; ?>
                    <a href="specification_edit.php" class="btn btn-danger">
                        <i class="fas fa-plus me-1"></i> Nouveau Projet
                    </a>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="specificationsTable" class="table table-hover align-middle" style="width:100%">
                    <thead class="table-dark">
                        <tr>
                            <th>Nom du Projet</th>
                            <th>Client</th>
                            <th>Budget</th>
                            <th>Tâches</th>
                            <th>Service</th>
                            <th>Version</th>
                            <th>Statut</th>
                            <th>Priorité</th>
                            <th>Créé par</th>
                            <th>Dernière mise à jour</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($specifications as $spec): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($spec['project_name'] ?? ''); ?></strong></td>
                                <td><?= htmlspecialchars($spec['client_name'] ?? ''); ?></td>
                                <td><strong><?= isset($spec['budget_estimation']) ? number_format($spec['budget_estimation'], 2, ',', ' ') . ' FCFA' : 'N/A'; ?></strong></td>
                                <td><span class="badge rounded-pill bg-secondary"><?= $spec['task_count'] ?></span></td>
                                <td><?= htmlspecialchars($spec['service_name'] ?? 'N/A'); ?></td>
                                <td><span class="badge bg-primary"><?= htmlspecialchars($spec['version'] ?? ''); ?></span></td>
                                <td><?= get_status_badge($spec['status'] ?? ''); ?></td>
                                <td><?= get_priority_badge($spec['priority'] ?? 'Moyenne'); ?></td>
                                <td><?= htmlspecialchars($spec['created_by_username'] ?? ''); ?></td>
                                <td><?= isset($spec['updated_at']) ? date('d/m/Y H:i', strtotime($spec['updated_at'])) : ''; ?></td>
                                <td>
                                    <a href="specification_view.php?id=<?= $spec['id']; ?>" class="btn btn-sm btn-outline-primary" title="Voir"><i class="fas fa-eye"></i></a>
                                    <?php if (($spec['status'] ?? '') !== 'Approuvé'): ?>
                                        <a href="specification_edit.php?id=<?= $spec['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Modifier"><i class="fas fa-edit"></i></a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <?php if (!empty($specifications)) : ?>
                    <tfoot class="table-group-divider">
                        <tr class="table-light">
                            <td colspan="2" class="text-end fw-bold">Total :</td>
                            <td class="fw-bold"><?= number_format($total_budget, 2, ',', ' ') . ' FCFA'; ?></td>
                            <td colspan="7"></td>
                        </tr>
                    </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Initialize DataTables
    $('#specificationsTable').DataTable({
        "language": {
            "url": "https://cdn.datatables.net/plug-ins/2.0.8/i18n/fr-FR.json",
            "emptyTable": "<div class='text-center text-muted py-4'><i class='fas fa-folder-open fa-2x mb-2'></i><p class='mb-0'>Aucun projet trouvé.</p><p class='small'>Cliquez sur \"Nouveau Projet\" pour en créer un.</p></div>"
        },
        "order": [[ 7, "desc" ]], // Default sort by last updated date
        "responsive": true,
        "lengthMenu": [ [10, 25, 50, -1], [10, 25, 50, "Tous"] ],
        "pageLength": 10,
        "columnDefs": [
            { "type": "num-fmt", "targets": 2 } // Ensure budget sorts numerically
        ]
    });


});
</script>

<?php include '../includes/footer.php'; ?>
