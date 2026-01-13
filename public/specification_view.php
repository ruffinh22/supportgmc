<?php
require_once '../includes/session.php';
require_once '../config/database.php';

if (!isset($_SESSION['loggedin'])) {
    header('Location: login.php');
    exit;
}

$spec_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($spec_id <= 0) {
    header('Location: specifications.php');
    exit;
}

// Récupérer les détails de la spécification et le nom de l'utilisateur qui a fait la dernière modification
$sql = "
    SELECT s.*, 
           u_creator.username as created_by_username, 
           u_modifier.username as last_modified_by_username,
           serv.name as service_name
    FROM specifications s 
    JOIN users u_creator ON s.created_by = u_creator.id 
    LEFT JOIN users u_modifier ON s.last_modified_by = u_modifier.id
    LEFT JOIN services serv ON s.service_id = serv.id
    WHERE s.id = ?";
$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, 'i', $spec_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$spec = mysqli_fetch_assoc($result);

if (!$spec) {
    header('Location: specifications.php');
    exit;
}

// Récupérer les collaborateurs (stakeholders)
$sql_stakeholders = "
    SELECT u.username 
    FROM specification_stakeholders ss
    JOIN users u ON ss.user_id = u.id
    WHERE ss.specification_id = ?";
$stmt_stakeholders = mysqli_prepare($link, $sql_stakeholders);
mysqli_stmt_bind_param($stmt_stakeholders, 'i', $spec_id);
mysqli_stmt_execute($stmt_stakeholders);
$stakeholders_result = mysqli_stmt_get_result($stmt_stakeholders);
$stakeholders = mysqli_fetch_all($stakeholders_result, MYSQLI_ASSOC);

// Récupérer les tâches associées à la spécification
$sql_tasks = "
    SELECT t.id, t.title, t.status, t.priority, t.due_date, u.username as assigned_to_username
    FROM tasks t
    LEFT JOIN users u ON t.assigned_to = u.id
    WHERE t.specification_id = ?
    ORDER BY t.created_at DESC";
$tasks = []; // Initialiser avec un tableau vide
$stmt_tasks = mysqli_prepare($link, $sql_tasks);
if ($stmt_tasks) {
    mysqli_stmt_bind_param($stmt_tasks, 'i', $spec_id);
    mysqli_stmt_execute($stmt_tasks);
    $tasks_result = mysqli_stmt_get_result($stmt_tasks);
    $tasks = mysqli_fetch_all($tasks_result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt_tasks);
} else {
    // En cas d'erreur de préparation, les warnings sont évités.
    // Pour le débogage, on pourrait logger l'erreur: error_log(mysqli_error($link));
}

// Récupérer l'historique des modifications
$sql_history = "
    SELECT h.version, h.changes_summary, h.changed_at, u.username as changed_by_username
    FROM specification_history h
    JOIN users u ON h.changed_by = u.id
    WHERE h.specification_id = ?
    ORDER BY h.changed_at DESC";
$stmt_history = mysqli_prepare($link, $sql_history);
if ($stmt_history) {
    mysqli_stmt_bind_param($stmt_history, 'i', $spec_id);
    mysqli_stmt_execute($stmt_history);
    $history_result = mysqli_stmt_get_result($stmt_history);
} else {
    // Affiche l'erreur dans un commentaire HTML pour le débogage si la préparation échoue
    echo "<!-- Erreur de préparation SQL (historique): " . mysqli_error($link) . " -->";
    $history_result = false; // Initialise à false pour éviter d'autres erreurs
}

function get_status_badge($status) {
    switch ($status) {
        // Statuts des tâches
        case 'À faire': return '<span class="badge bg-warning text-dark">À faire</span>';
        case 'En cours': return '<span class="badge bg-primary">En cours</span>';
        case 'Terminé': return '<span class="badge bg-success">Terminé</span>';
        case 'En attente': return '<span class="badge bg-secondary">En attente</span>';
        
        // Statuts des spécifications
        case 'Brouillon': return '<span class="badge bg-secondary">Brouillon</span>';
        case 'En revue': return '<span class="badge bg-info text-dark">En revue</span>';
        case 'Approuvé': return '<span class="badge bg-success">Approuvé</span>';
        case 'Archivé': return '<span class="badge bg-dark">Archivé</span>';
        
        default: return '<span class="badge bg-light text-dark">' . htmlspecialchars($status) . '</span>';
    }
}

function get_priority_badge($priority) {
    switch ($priority) {
        case 'Urgente': return '<span class="badge bg-danger">Urgente</span>';
        case 'Haute': return '<span class="badge bg-warning text-dark">Haute</span>';
        case 'Normale': return '<span class="badge bg-info text-dark">Normale</span>';
        case 'Basse': return '<span class="badge bg-secondary">Basse</span>';
        default: return '<span class="badge bg-light text-dark">' . htmlspecialchars($priority) . '</span>';
    }
}

function get_project_priority_badge($priority) {
    switch ($priority) {
        case 'Urgente': return '<span class="badge bg-danger">Urgente</span>';
        case 'Haute': return '<span class="badge bg-warning text-dark">Haute</span>';
        case 'Moyenne': return '<span class="badge bg-info text-dark">Moyenne</span>';
        case 'Basse': return '<span class="badge bg-secondary">Basse</span>';
        default: return '<span class="badge bg-light text-dark">' . htmlspecialchars($priority) . '</span>';
    }
}

include '../includes/header.php';
?>

<style>
/* HEADER MODERNE */
.page-header-modern {
    background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%);
    color: white;
    padding: 2rem 0;
    margin-bottom: 2rem;
    border-bottom: 3px solid #d4af37;
}

.page-header-modern h1 {
    font-weight: 900;
    font-size: 2.2rem;
    letter-spacing: 1px;
    text-shadow: 0 2px 8px rgba(0, 0, 0, 0.4);
    margin-bottom: 0.5rem;
}

.page-header-modern .breadcrumb {
    background: transparent;
    padding: 0;
    margin-bottom: 0;
}

.page-header-modern .breadcrumb-item a {
    color: rgba(255, 255, 255, 0.8);
    text-decoration: none;
}

.page-header-modern .breadcrumb-item a:hover {
    color: #64c8ff;
}

.page-header-modern .breadcrumb-item.active {
    color: #64c8ff;
}

/* CARTES MODERNES */
.card-modern {
    border: none;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    overflow: hidden;
    transition: all 0.3s ease;
}

.card-modern:hover {
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    transform: translateY(-2px);
}

.card-header-modern {
    background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%);
    color: white;
    border: none;
    padding: 1.5rem;
}

.card-header-modern h5 {
    margin: 0;
    font-weight: 600;
    font-size: 1.1rem;
}

.card-body-modern {
    padding: 1.5rem;
}

/* STATUTS ET BADGES */
.status-badge {
    padding: 0.375rem 0.75rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-brouillon { background: linear-gradient(135deg, #6c757d 0%, #495057 100%); color: white; }
.status-en-revue { background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; }
.status-approuve { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; }
.status-archive { background: linear-gradient(135deg, #343a40 0%, #23272b 100%); color: white; }

.priority-urgente { background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%); color: white; }
.priority-haute { background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); color: white; }
.priority-normale { background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white; }
.priority-basse { background: linear-gradient(135deg, #6c757d 0%, #495057 100%); color: white; }

/* BOUTONS MODERNES */
.btn-modern {
    border-radius: 8px;
    font-weight: 600;
    padding: 0.5rem 1rem;
    transition: all 0.3s ease;
    border: none;
}

.btn-modern:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

/* RESPONSIVE */
@media (max-width: 768px) {
    .page-header-modern {
        padding: 1.5rem 0;
    }
    
    .page-header-modern h1 {
        font-size: 1.8rem;
    }
}

/* CONTENU SPÉCIFICATION */
.content-container h1, .content-container h2, .content-container h3 {
    margin-top: 1.5rem;
    margin-bottom: 1rem;
    font-weight: 600;
}
.content-container p {
    line-height: 1.6;
}
.content-container table {
    width: 100%;
    margin-bottom: 1rem;
    border-collapse: collapse;
}
.content-container th, .content-container td {
    border: 1px solid #dee2e6;
    padding: .75rem;
    vertical-align: top;
}
.content-container th {
    background-color: #f8f9fa;
}
</style>

<div class="container-fluid">
    <!-- HEADER MODERNE -->
    <div class="page-header-modern">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1><i class="fas fa-file-alt me-3"></i>Cahier des Charges</h1>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item">
                                <a href="specifications.php">
                                    <i class="fas fa-list me-1"></i>Cahiers des Charges
                                </a>
                            </li>
                            <li class="breadcrumb-item active"><?php echo htmlspecialchars($spec['project_name']); ?></li>
                        </ol>
                    </nav>
                </div>
                <div class="col-md-6 text-end">
                    <div class="d-flex align-items-center justify-content-end gap-3">
                        <div class="text-white">
                            <small class="opacity-75">Statut</small>
                            <div class="mt-1">
                                <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $spec['status'])); ?>">
                                    <?php echo htmlspecialchars($spec['status']); ?>
                                </span>
                            </div>
                        </div>
                        <div class="text-white">
                            <small class="opacity-75">Priorité</small>
                            <div class="mt-1">
                                <span class="status-badge priority-<?php echo strtolower($spec['priority'] ?? 'normale'); ?>">
                                    <?php echo htmlspecialchars($spec['priority'] ?? 'Normale'); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<div class="container-fluid mt-4">

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius: 12px; border: none; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);">
            <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['success_message']; ?>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 12px; border: none; background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%); color: white; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $_SESSION['error_message']; ?>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>

    <div class="row mb-4">
        <div class="col-lg-8">
            <h2 class="h3 mb-0">Cahier des Charges : <?= htmlspecialchars($spec['project_name']) ?></h2>
            <p class="text-muted mb-0">Client : <?= htmlspecialchars($spec['client_name']) ?></p>
        </div>
        <div class="col-lg-4">
            <div class="row g-2">
                <div class="col-6">
                    <a href="specification_export_pdf.php?id=<?= $spec_id ?>" class="btn btn-modern w-100 btn-sm" style="background: linear-gradient(135deg, #dc3545 0%, #e83e8c 100%); color: white;" target="_blank"><i class="fas fa-file-pdf me-1"></i>PDF</a>
                </div>
                <div class="col-6">
                    <a href="specification_share_email.php?id=<?= $spec_id ?>" class="btn btn-modern w-100 btn-sm" style="background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%); color: white;" onclick="return confirm('Êtes-vous sûr de vouloir envoyer ce cahier des charges par e-mail aux collaborateurs et au créateur du projet ?');"><i class="fas fa-envelope me-1"></i>Email</a>
                </div>
                <div class="col-6">
                    <a href="task_create.php?specification_id=<?= $spec_id ?>" class="btn btn-modern w-100 btn-sm" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white;"><i class="fas fa-plus me-1"></i>Tâche</a>
                </div>
                <div class="col-6">
                    <a href="specification_edit.php?id=<?= $spec_id ?>" class="btn btn-modern w-100 btn-sm" style="background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); color: white;"><i class="fas fa-edit me-1"></i>Modifier</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-9">
            <div class="card-modern">
                <div class="card-header-modern">
                    <h5><i class="fas fa-file-alt me-2"></i>Contenu du Cahier des Charges</h5>
                </div>
                <div class="card-body-modern content-container p-4 p-md-5">
                    <?= $spec['content'] // Le contenu est du HTML, donc pas d'échappement ici ?>
                </div>
            </div>
        </div>
        <div class="col-lg-3">
            <div class="card-modern">
                <div class="card-header-modern">
                    <h5><i class="fas fa-info-circle me-2"></i>Détails</h5>
                </div>
                <div class="card-body-modern">
                     <ul class="list-group list-group-flush">
                         <li class="list-group-item d-flex justify-content-between align-items-center px-0"><strong>Statut</strong> <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $spec['status'])); ?>"><?php echo htmlspecialchars($spec['status']); ?></span></li>
                         <li class="list-group-item d-flex justify-content-between align-items-center px-0"><strong>Priorité</strong> <span class="status-badge priority-<?php echo strtolower($spec['priority'] ?? 'normale'); ?>"><?php echo htmlspecialchars($spec['priority'] ?? 'Normale'); ?></span></li>
                         <li class="list-group-item px-0"><strong>Version</strong><br><?php echo htmlspecialchars($spec['version']); ?></li>
                         <li class="list-group-item px-0"><strong>Demandeur</strong><br><?php echo htmlspecialchars($spec['created_by_username']); ?></li>
                         <li class="list-group-item px-0"><strong>Demandé le</strong><br><?php echo date('d/m/Y à H:i', strtotime($spec['created_at'])); ?></li>
                         <?php if ($spec['last_modified_by_username']): ?>
                            <li class="list-group-item px-0"><strong>Modifié par</strong><br><?php echo htmlspecialchars($spec['last_modified_by_username']); ?></li>
                            <li class="list-group-item px-0"><strong>Modifié le</strong><br><?php echo date('d/m/Y à H:i', strtotime($spec['updated_at'])); ?></li>
                         <?php endif; ?>
                         <li class="list-group-item px-0"><strong>Client</strong><br><?php echo htmlspecialchars($spec['client_name']); ?></li>
                         <li class="list-group-item px-0"><strong>Service</strong><br><?php echo htmlspecialchars($spec['service_name'] ?? 'Non défini'); ?></li>
                         <li class="list-group-item px-0"><strong>Budget Estimé</strong><br><strong><?php echo $spec['budget_estimation'] ? number_format($spec['budget_estimation'], 2, ',', ' ') . ' €' : 'Non défini'; ?></strong></li>
                     </ul>
                </div>
            </div>

            <!-- Section Collaborateurs -->
            <div class="card-modern mt-4">
                <div class="card-header-modern">
                    <h5><i class="fas fa-users me-2"></i>Collaborateurs</h5>
                </div>
                <div class="card-body-modern">
                    <?php if (!empty($stakeholders)):
                        echo '<ul class="list-group list-group-flush">';
                        foreach ($stakeholders as $stakeholder) {
                            echo '<li class="list-group-item px-0 py-2 border-0">' . htmlspecialchars($stakeholder['username']) . '</li>';
                        }
                        echo '</ul>';
                    else:
                        echo '<p class="text-muted mb-0">Aucun collaborateur associé.</p>';
                    endif; ?>
                </div>
            </div>

            <!-- Section Historique des modifications -->
            <div class="card-modern mt-4">
                <div class="card-header-modern">
                    <h5><i class="fas fa-history me-2"></i>Historique des Modifications</h5>
                </div>
                <div class="card-body-modern" style="max-height: 400px; overflow-y: auto;">
                    <?php if ($history_result && mysqli_num_rows($history_result) > 0): ?>
                        <ul class="list-group list-group-flush">
                            <?php while ($history = mysqli_fetch_assoc($history_result)): ?>
                                <li class="list-group-item px-0">
                                    <div class="d-flex w-100 justify-content-between align-items-start">
                                        <p class="mb-1">
                                            <?= htmlspecialchars($history['changes_summary']) ?>
                                        </p>
                                        <span class="status-badge status-brouillon ms-2">v<?= htmlspecialchars($history['version']) ?></span>
                                    </div>
                                    <small class="text-muted">
                                        Par <?= htmlspecialchars($history['changed_by_username']) ?> • <?= date('d/m/Y à H:i', strtotime($history['changed_at'])) ?>
                                    </small>
                                </li>
                            <?php endwhile; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-center text-muted">Aucun historique de modification disponible.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Section Tâches (Restyled) -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card-modern">
                <div class="card-header-modern d-flex justify-content-between align-items-center">
                    <h5><i class="fas fa-tasks me-2"></i>Tâches Associées</h5>
                    <span class="status-badge status-en-revue"><?php echo count($tasks); ?></span>
                </div>
                <div class="card-body-modern p-0">
                    <?php if (!empty($tasks)): ?>
                        <div class="table-responsive-wrapper">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0 table-sm" style="max-width: 1200px; font-size: 0.875rem;">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col" class="ps-3">Titre</th>
                                        <th scope="col" class="text-center">Statut</th>
                                        <th scope="col" class="text-center d-none d-xl-table-cell">Priorité</th>
                                        <th scope="col" class="d-none d-lg-table-cell">Responsable</th>
                                        <th scope="col" class="d-none d-lg-table-cell">Échéance</th>
                                        <th scope="col" class="text-end pe-3">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($tasks as $task): ?>
                                    <tr>
                                        <td class="ps-3">
                                            <div class="fw-bold"><?php echo htmlspecialchars($task['title']); ?></div>
                                            <small class="text-muted">#<?php echo $task['id']; ?></small>
                                        </td>
                                        <td class="text-center"><?php echo get_status_badge($task['status']); ?></td>
                                        <td class="text-center d-none d-xl-table-cell"><?php echo get_priority_badge($task['priority']); ?></td>
                                        <td class="d-none d-lg-table-cell"><?php echo htmlspecialchars($task['assigned_to_username'] ?? 'Non assigné'); ?></td>
                                        <td class="d-none d-lg-table-cell">
                                            <?php 
                                            if (!empty($task['due_date'])) {
                                                $due_date = new DateTime($task['due_date']);
                                                $now = new DateTime();
                                                $interval = $now->diff($due_date);
                                                $is_past = $interval->invert === 1 && $now->format('Y-m-d') > $due_date->format('Y-m-d');

                                                if ($is_past) {
                                                    echo '<span class="text-danger fw-bold">' . $due_date->format('d/m/Y') . '</span>';
                                                } elseif ($interval->days <= 7) {
                                                    echo '<span class="text-warning fw-bold">' . $due_date->format('d/m/Y') . '</span>';
                                                } else {
                                                    echo $due_date->format('d/m/Y');
                                                }
                                            } else {
                                                echo '<span class="text-muted">N/A</span>';
                                            }
                                            ?>
                                        </td>
                                        <td class="text-end pe-3">
                                            <a href="task_edit.php?id=<?php echo $task['id']; ?>" class="btn btn-modern btn-sm" style="background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%); color: white;" title="Voir la tâche">
                                                <i class="fas fa-chevron-right"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center p-4">
                            <i class="fas fa-folder-plus fa-3x text-primary mb-3"></i>
                            <h5 class="mb-1">Aucune tâche pour l'instant</h5>
                            <p class="text-muted small">Ce projet n'a pas encore de tâche. <br>Cliquez sur "Nouvelle Tâche" pour en créer une.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.content-container h1, .content-container h2, .content-container h3 {
    margin-top: 1.5rem;
    margin-bottom: 1rem;
    font-weight: 600;
}
.content-container p {
    line-height: 1.6;
}
.content-container table {
    width: 100%;
    margin-bottom: 1rem;
    border-collapse: collapse;
}
.content-container th, .content-container td {
    border: 1px solid #dee2e6;
    padding: .75rem;
    vertical-align: top;
}
.content-container th {
    background-color: #f8f9fa;
}
</style>

<?php include '../includes/footer.php'; ?>
