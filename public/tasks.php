<?php

require_once '../includes/session.php';
require_once '../config/database.php';

// Vérification des droits
if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['id'];
$is_admin = ($_SESSION['role'] === 'admin');

// Filtres
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$priority_filter = isset($_GET['priority']) ? $_GET['priority'] : '';
$assigned_filter = isset($_GET['assigned_to']) ? $_GET['assigned_to'] : '';
$ticket_filter = isset($_GET['ticket_id']) ? $_GET['ticket_id'] : '';
$specification_filter = isset($_GET['specification_id']) ? $_GET['specification_id'] : '';

// Préparation de la requête
$where = [];
$params = [];
$param_types = '';
if(!$is_admin) {
    $where[] = 't.assigned_to = ?';
    $params[] = $user_id;
    $param_types .= 'i';
}
if($status_filter) {
    $where[] = 't.status = ?';
    $params[] = $status_filter;
    $param_types .= 's';
}
if($priority_filter) {
    $where[] = 't.priority = ?';
    $params[] = $priority_filter;
    $param_types .= 's';
}
if($assigned_filter && $is_admin) {
    $where[] = 't.assigned_to = ?';
    $params[] = $assigned_filter;
    $param_types .= 'i';
}
if($ticket_filter) {
    $where[] = 't.ticket_id = ?';
    $params[] = $ticket_filter;
    $param_types .= 'i';
}
if ($specification_filter) {
    $where[] = 't.specification_id = ?';
    $params[] = $specification_filter;
    $param_types .= 'i';
}
$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT 
            t.*, 
            u.username as assigned_name, 
            tk.title as ticket_title,
            s.project_name as specification_title
        FROM tasks t 
        JOIN users u ON t.assigned_to = u.id 
        LEFT JOIN tickets tk ON t.ticket_id = tk.id 
        LEFT JOIN specifications s ON t.specification_id = s.id
        $where_sql 
        ORDER BY t.created_at DESC";

$stmt = mysqli_prepare($link, $sql);
if($param_types && $stmt) {
    mysqli_stmt_bind_param($stmt, $param_types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$tasks = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Pour les filtres
$users = mysqli_query($link, "SELECT id, username FROM users WHERE role = 'agent' OR role = 'admin' ORDER BY username");
$tickets = mysqli_query($link, "SELECT id, title FROM tickets ORDER BY created_at DESC LIMIT 100");
$specifications = mysqli_query($link, "SELECT id, project_name FROM specifications ORDER BY created_at DESC LIMIT 100");

include '../includes/header.php';
?>

<?php

function get_priority_badge($priority) {
    switch ($priority) {
        case 'Urgente': return '<span class="badge bg-danger"><i class="fas fa-exclamation-circle me-1"></i>Urgente</span>';
        case 'Haute': return '<span class="badge bg-warning text-dark"><i class="fas fa-arrow-up me-1"></i>Haute</span>';
        case 'Normale': return '<span class="badge bg-primary"><i class="fas fa-minus me-1"></i>Normale</span>';
        case 'Basse': return '<span class="badge bg-info text-dark"><i class="fas fa-arrow-down me-1"></i>Basse</span>';
        default: return '<span class="badge bg-secondary">' . htmlspecialchars($priority) . '</span>';
    }
}

function get_status_badge($status) {
    switch ($status) {
        case 'À faire': return '<span class="badge bg-secondary"><i class="fas fa-circle-notch me-1"></i>À faire</span>';
        case 'En cours': return '<span class="badge bg-primary"><i class="fas fa-spinner me-1"></i>En cours</span>';
        case 'En attente': return '<span class="badge bg-warning text-dark"><i class="fas fa-pause-circle me-1"></i>En attente</span>';
        case 'Terminé': return '<span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Terminé</span>';
        case 'Annulé': return '<span class="badge bg-danger"><i class="fas fa-times-circle me-1"></i>Annulé</span>';
        default: return '<span class="badge bg-light text-dark">' . htmlspecialchars($status) . '</span>';
    }
}

// Statistiques des tâches
$task_stats = [
    'total' => count($tasks),
    'a_faire' => 0,
    'en_cours' => 0,
    'en_attente' => 0,
    'termine' => 0,
    'annule' => 0
];

foreach($tasks as $task) {
    switch($task['status']) {
        case 'À faire': $task_stats['a_faire']++; break;
        case 'En cours': $task_stats['en_cours']++; break;
        case 'En attente': $task_stats['en_attente']++; break;
        case 'Terminé': $task_stats['termine']++; break;
        case 'Annulé': $task_stats['annule']++; break;
    }
}
?>

<style>
.page-header {
    background: white;
    border-radius: 8px;
    padding: 25px;
    margin-bottom: 25px;
    box-shadow: 0 2px 12px rgba(0, 51, 102, 0.08);
    border-left: 5px solid #003366;
}

.page-header h1 {
    color: #003366;
    font-weight: 700;
    margin: 0;
    display: flex;
    align-items: center;
}

.page-header p {
    color: #666;
    margin-top: 8px;
    margin-bottom: 15px;
}

.header-buttons {
    display: flex;
    gap: 12px;
    justify-content: flex-end;
}

.header-buttons .btn {
    max-width: 200px;
}

@media (max-width: 768px) {
    .page-header {
        padding: 15px;
    }

    .header-buttons {
        flex-direction: column;
    }

    .header-buttons .btn {
        max-width: 100%;
    }
}
</style>

<div style="padding: 30px 0; background: linear-gradient(135deg, #f5f7fa 0%, #f0f2f5 100%); min-height: calc(100vh - 100px);">
    <div class="container-fluid px-4">
        <!-- Tableau de Bord Analytique Header -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h1 class="h2 mb-1 text-primary fw-bold">
                            <i class="fas fa-tachometer-alt me-2"></i>Tableau de Bord des Tâches
                        </h1>
                        <p class="text-muted mb-0">Suivi et gestion des tâches de votre équipe</p>
                    </div>
                    <div class="text-end">
                        <small class="text-muted">Dernière mise à jour: <?php echo date('d/m/Y H:i'); ?></small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Indicateurs Clés de Performance -->
        <div class="row mb-5">
            <div class="col-12">
                <div class="card border-0 shadow-lg">
                    <div class="card-header bg-gradient-primary text-white border-0" style="background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%); padding: 1.5rem;">
                        <div class="d-flex align-items-center justify-content-between">
                            <h6 class="mb-0 fw-bold" style="font-size: 1.1rem; letter-spacing: 0.5px;">
                                <i class="fas fa-chart-line me-2" style="color: #64c8ff;"></i>Indicateurs Clés de Performance
                            </h6>
                            <div class="text-end" style="color: #64c8ff;">
                                <i class="fas fa-sync-alt fa-lg me-2"></i>
                                <small style="font-weight: 500; color: #c8d9f0;">Statuts et priorités en temps réel</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cartes de résumé -->
        <div class="row g-3 mb-5">
            <!-- À faire -->
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="card h-100 border-0 shadow-lg" style="background: linear-gradient(135deg, #6C757D 0%, #495057 100%); transition: all 0.3s ease; border-top: 4px solid #17a2b8;">
                    <div class="card-body text-center p-4">
                        <div class="mb-3" style="height: 50px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-circle-notch" style="font-size: 2.5rem; color: #17a2b8;"></i>
                        </div>
                        <p class="card-text fw-bold mb-1" style="font-size: 2.2rem; color: white; letter-spacing: 1px;"><?php echo $task_stats['a_faire']; ?></p>
                        <h6 class="card-title mb-1 fw-bold text-white" style="font-size: 0.95rem; text-transform: uppercase; letter-spacing: 0.5px;">À faire</h6>
                        <hr style="border-color: rgba(23, 162, 184, 0.3); margin: 0.75rem 0;">
                        <small style="color: #e0f4f7; font-weight: 500; font-size: 0.85rem;">À commencer</small>
                    </div>
                </div>
            </div>

            <!-- En cours -->
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="card h-100 border-0 shadow-lg" style="background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%); transition: all 0.3s ease; border-top: 4px solid #64c8ff;">
                    <div class="card-body text-center p-4">
                        <div class="mb-3" style="height: 50px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-spinner" style="font-size: 2.5rem; color: #64c8ff;"></i>
                        </div>
                        <p class="card-text fw-bold mb-1" style="font-size: 2.2rem; color: white; letter-spacing: 1px;"><?php echo $task_stats['en_cours']; ?></p>
                        <h6 class="card-title mb-1 fw-bold text-white" style="font-size: 0.95rem; text-transform: uppercase; letter-spacing: 0.5px;">En cours</h6>
                        <hr style="border-color: rgba(100, 200, 255, 0.3); margin: 0.75rem 0;">
                        <small style="color: #c8d9f0; font-weight: 500; font-size: 0.85rem;">En traitement</small>
                    </div>
                </div>
            </div>

            <!-- En attente -->
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="card h-100 border-0 shadow-lg" style="background: linear-gradient(135deg, #FF9800 0%, #F57C00 100%); transition: all 0.3s ease; border-top: 4px solid #FFD54F;">
                    <div class="card-body text-center p-4">
                        <div class="mb-3" style="height: 50px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-pause-circle" style="font-size: 2.5rem; color: #FFD54F;"></i>
                        </div>
                        <p class="card-text fw-bold mb-1" style="font-size: 2.2rem; color: white; letter-spacing: 1px;"><?php echo $task_stats['en_attente']; ?></p>
                        <h6 class="card-title mb-1 fw-bold text-white" style="font-size: 0.95rem; text-transform: uppercase; letter-spacing: 0.5px;">En attente</h6>
                        <hr style="border-color: rgba(255, 213, 79, 0.3); margin: 0.75rem 0;">
                        <small style="color: #FFE0B2; font-weight: 500; font-size: 0.85rem;">Suspendues</small>
                    </div>
                </div>
            </div>

            <!-- Terminé -->
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="card h-100 border-0 shadow-lg" style="background: linear-gradient(135deg, #2E8B57 0%, #28a745 100%); transition: all 0.3s ease; border-top: 4px solid #28a745;">
                    <div class="card-body text-center p-4">
                        <div class="mb-3" style="height: 50px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-check-circle" style="font-size: 2.5rem; color: white;"></i>
                        </div>
                        <p class="card-text fw-bold mb-1" style="font-size: 2.2rem; color: white; letter-spacing: 1px;"><?php echo $task_stats['termine']; ?></p>
                        <h6 class="card-title mb-1 fw-bold text-white" style="font-size: 0.95rem; text-transform: uppercase; letter-spacing: 0.5px;">Terminé</h6>
                        <hr style="border-color: rgba(40, 167, 69, 0.3); margin: 0.75rem 0;">
                        <small style="color: #d4edda; font-weight: 500; font-size: 0.85rem;">Complétées</small>
                    </div>
                </div>
            </div>

            <!-- Annulé -->
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="card h-100 border-0 shadow-lg" style="background: linear-gradient(135deg, #DC3545 0%, #C82333 100%); transition: all 0.3s ease; border-top: 4px solid #FF6B6B;">
                    <div class="card-body text-center p-4">
                        <div class="mb-3" style="height: 50px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-times-circle" style="font-size: 2.5rem; color: #FF6B6B;"></i>
                        </div>
                        <p class="card-text fw-bold mb-1" style="font-size: 2.2rem; color: white; letter-spacing: 1px;"><?php echo $task_stats['annule']; ?></p>
                        <h6 class="card-title mb-1 fw-bold text-white" style="font-size: 0.95rem; text-transform: uppercase; letter-spacing: 0.5px;">Annulé</h6>
                        <hr style="border-color: rgba(255, 107, 107, 0.3); margin: 0.75rem 0;">
                        <small style="color: #F8D7DA; font-weight: 500; font-size: 0.85rem;">Annulées</small>
                    </div>
                </div>
            </div>

            <!-- Total -->
            <div class="col-lg-2 col-md-4 col-sm-6">
                <div class="card h-100 border-0 shadow-lg" style="background: linear-gradient(135deg, #003366 0%, #212529 100%); transition: all 0.3s ease; border-top: 4px solid #6c757d;">
                    <div class="card-body text-center p-4">
                        <div class="mb-3" style="height: 50px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-tasks" style="font-size: 2.5rem; color: #6c757d;"></i>
                        </div>
                        <p class="card-text fw-bold mb-1" style="font-size: 2.2rem; color: white; letter-spacing: 1px;"><?php echo $task_stats['total']; ?></p>
                        <h6 class="card-title mb-1 fw-bold text-white" style="font-size: 0.95rem; text-transform: uppercase; letter-spacing: 0.5px;">Total</h6>
                        <hr style="border-color: rgba(108, 117, 125, 0.3); margin: 0.75rem 0;">
                        <small style="color: #d9d9d9; font-weight: 500; font-size: 0.85rem;">Tâches</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="card border-0 shadow-lg mb-4">
            <div class="card-header bg-gradient-primary text-white border-0" style="background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%); padding: 1.5rem;">
                <h6 class="mb-0 fw-bold" style="font-size: 1.1rem; letter-spacing: 0.5px;">
                    <i class="fas fa-filter me-2" style="color: #64c8ff;"></i>Filtres de Recherche
                </h6>
            </div>
            <div class="card-body p-4 bg-light">
                <form class="row g-3 align-items-end" method="get">
                    <div class="col-md-2">
                        <label for="status" class="form-label fw-semibold">
                            <i class="fas fa-info-circle me-1" style="color: #003366;"></i>Statut
                        </label>
                        <select name="status" id="status" class="form-select">
                            <option value="">Tous</option>
                            <option value="À faire" <?= $status_filter == 'À faire' ? 'selected' : '' ?>>À faire</option>
                            <option value="En cours" <?= $status_filter == 'En cours' ? 'selected' : '' ?>>En cours</option>
                            <option value="En attente" <?= $status_filter == 'En attente' ? 'selected' : '' ?>>En attente</option>
                            <option value="Terminé" <?= $status_filter == 'Terminé' ? 'selected' : '' ?>>Terminé</option>
                            <option value="Annulé" <?= $status_filter == 'Annulé' ? 'selected' : '' ?>>Annulé</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="priority" class="form-label fw-semibold">
                            <i class="fas fa-exclamation-triangle me-1" style="color: #003366;"></i>Priorité
                        </label>
                        <select name="priority" id="priority" class="form-select">
                            <option value="">Toutes</option>
                            <option value="Basse" <?= $priority_filter == 'Basse' ? 'selected' : '' ?>>Basse</option>
                            <option value="Normale" <?= $priority_filter == 'Normale' ? 'selected' : '' ?>>Normale</option>
                            <option value="Haute" <?= $priority_filter == 'Haute' ? 'selected' : '' ?>>Haute</option>
                            <option value="Urgente" <?= $priority_filter == 'Urgente' ? 'selected' : '' ?>>Urgente</option>
                        </select>
                    </div>
                    <?php if ($is_admin): ?>
                    <div class="col-md-2">
                        <label for="assigned_to" class="form-label fw-semibold">
                            <i class="fas fa-user me-1" style="color: #003366;"></i>Responsable
                        </label>
                        <select name="assigned_to" id="assigned_to" class="form-select">
                            <option value="">Tous</option>
                            <?php while ($u = mysqli_fetch_assoc($users)): ?>
                                <option value="<?= $u['id'] ?>" <?= $assigned_filter == $u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['username']) ?></option>
                            <?php endwhile; mysqli_data_seek($users, 0); ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <div class="col-md-2">
                        <label for="ticket_id" class="form-label fw-semibold">
                            <i class="fas fa-ticket-alt me-1" style="color: #003366;"></i>Ticket
                        </label>
                        <select name="ticket_id" id="ticket_id" class="form-select">
                            <option value="">Tous</option>
                            <?php while ($tk = mysqli_fetch_assoc($tickets)): ?>
                                <option value="<?= $tk['id'] ?>" <?= $ticket_filter == $tk['id'] ? 'selected' : '' ?>>#<?= $tk['id'] ?> - <?= htmlspecialchars(substr($tk['title'], 0, 20)) ?></option>
                            <?php endwhile; mysqli_data_seek($tickets, 0); ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="specification_id" class="form-label fw-semibold">
                            <i class="fas fa-file-alt me-1" style="color: #003366;"></i>Projet
                        </label>
                        <select name="specification_id" id="specification_id" class="form-select">
                            <option value="">Tous</option>
                            <?php while ($spec = mysqli_fetch_assoc($specifications)): ?>
                                <option value="<?= $spec['id'] ?>" <?= $specification_filter == $spec['id'] ? 'selected' : '' ?>>#<?= $spec['id'] ?> - <?= htmlspecialchars(substr($spec['project_name'], 0, 20)) ?></option>
                            <?php endwhile; mysqli_data_seek($specifications, 0); ?>
                        </select>
                    </div>
                    <div class="col-md-auto">
                        <button type="submit" class="btn btn-success rounded-pill fw-bold">
                            <i class="fas fa-filter me-1"></i>Filtrer
                        </button>
                    </div>
                    <div class="col-md-auto">
                        <a href="tasks.php" class="btn btn-secondary rounded-pill fw-bold">
                            <i class="fas fa-redo me-1"></i>Réinitialiser
                        </a>
                    </div>
                </form>
            </div>
        </div>
        <div class="card-body p-0" style="flex: 1; overflow: auto;">
            <div class="table-responsive-wrapper h-100">
                <div class="table-responsive h-100">
                    <table class="table table-hover table-striped mb-0 table-sm" style="width: 100%; font-size: 0.875rem;">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Tâche</th>
                            <th>Lié à</th>
                            <th>Responsable</th>
                            <th>Priorité</th>
                            <th>Statut</th>
                            <th class="d-none d-lg-table-cell">Échéance</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($tasks): foreach ($tasks as $task): ?>
                            <tr>
                                <td><span class="fw-bold">#<?= $task['id'] ?></span></td>
                                <td><?= htmlspecialchars($task['title']) ?></td>
                                <td>
                                    <?php if (!empty($task['ticket_id'])): ?>
                                        <a href="view_ticket.php?id=<?= $task['ticket_id'] ?>" class="d-inline-block" title="<?= htmlspecialchars($task['ticket_title']) ?>">
                                            <i class="fas fa-ticket-alt text-success me-1"></i> #<?= $task['ticket_id'] ?>
                                        </a>
                                    <?php elseif (!empty($task['specification_id'])):
                                        $specTitle = !empty($task['specification_title']) ? htmlspecialchars($task['specification_title']) : 'Voir Projet';
                                    ?>
                                        <a href="specification_view.php?id=<?= $task['specification_id'] ?>" class="d-inline-block" title="<?= $specTitle ?>">
                                            <i class="fas fa-file-alt text-info me-1"></i> #<?= $task['specification_id'] ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($task['assigned_name']) ?></td>
                                <td><?= get_priority_badge($task['priority']) ?></td>
                                <td><?= get_status_badge($task['status']) ?></td>
                                <td class="d-none d-lg-table-cell"><?= ($task['due_date'] && strtotime($task['due_date']) > 0) ? date('d/m/Y', strtotime($task['due_date'])) : 'N/A' ?></td>
                                <td class="text-end">
                                    
                                    <?php if ($is_admin || $task['assigned_to'] == $user_id): ?>
                                        <a href="task_edit.php?id=<?= $task['id'] ?>" class="btn btn-sm btn-outline-warning" title="Éditer"><i class="fas fa-pencil-alt"></i></a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">Aucune tâche trouvée</h5>
                                    <p class="text-muted small">Essayez de modifier vos filtres ou <a href="task_create.php">créez une nouvelle tâche</a>.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
