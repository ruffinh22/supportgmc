<?php

// Dashboard analytique sur les tâches
require_once '../includes/session.php';
require_once "../config/database.php";
require_once '../includes/header.php';

if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !in_array($_SESSION['role'], ['admin','agent'])){
    header("location: index.php");
    exit;
}

// Statistiques globales
$stats = [
    'total' => 0,
    'todo' => 0,
    'doing' => 0,
    'waiting' => 0,
    'done' => 0,
    'urgent' => 0,
    'late' => 0
];
$sql_stats = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'À faire' THEN 1 ELSE 0 END) as todo,
    SUM(CASE WHEN status = 'En cours' THEN 1 ELSE 0 END) as doing,
    SUM(CASE WHEN status = 'En attente' THEN 1 ELSE 0 END) as waiting,
    SUM(CASE WHEN status = 'Terminée' THEN 1 ELSE 0 END) as done,
    SUM(CASE WHEN priority = 'Urgente' THEN 1 ELSE 0 END) as urgent,
    SUM(CASE WHEN due_date IS NOT NULL AND due_date < CURDATE() AND status != 'Terminée' THEN 1 ELSE 0 END) as late
    FROM tasks";
$result_stats = mysqli_query($link, $sql_stats);
if($result_stats) $stats = mysqli_fetch_assoc($result_stats);

// Graphiques par statut et priorité
$tasks_par_statut = ['labels' => [], 'data' => []];
$res_statut = mysqli_query($link, "SELECT status, COUNT(*) as count FROM tasks GROUP BY status");
while($row = mysqli_fetch_assoc($res_statut)){
    $tasks_par_statut['labels'][] = $row['status'];
    $tasks_par_statut['data'][] = $row['count'];
}
$tasks_par_priorite = ['labels' => [], 'data' => []];
$res_priorite = mysqli_query($link, "SELECT priority, COUNT(*) as count FROM tasks GROUP BY priority ORDER BY FIELD(priority, 'Basse', 'Normale', 'Haute', 'Urgente')");
while($row = mysqli_fetch_assoc($res_priorite)){
    $tasks_par_priorite['labels'][] = $row['priority'];
    $tasks_par_priorite['data'][] = $row['count'];
}

// Préparer les filtres
$filter_agent = isset($_GET['agent_id']) ? (int)$_GET['agent_id'] : '';
$filter_service = isset($_GET['service_id']) ? (int)$_GET['service_id'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$filter_priority = isset($_GET['priority']) ? $_GET['priority'] : '';
$filter_start = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$filter_end = isset($_GET['end_date']) ? $_GET['end_date'] : '';

// Charger listes pour les filtres
$agents = mysqli_query($link, "SELECT id, username FROM users WHERE role IN ('agent','admin') ORDER BY username");
$services = mysqli_query($link, "SELECT id, name FROM services ORDER BY name");

// Construction de la requête avec filtres
$where = [];
if ($filter_agent) $where[] = "t.assigned_to = $filter_agent";
if ($filter_service) $where[] = "t.service_id = $filter_service";
if ($filter_status) $where[] = "t.status = '" . mysqli_real_escape_string($link, $filter_status) . "'";
if ($filter_priority) $where[] = "t.priority = '" . mysqli_real_escape_string($link, $filter_priority) . "'";
if ($filter_start) $where[] = "DATE(t.created_at) >= '" . mysqli_real_escape_string($link, $filter_start) . "'";
if ($filter_end) $where[] = "DATE(t.created_at) <= '" . mysqli_real_escape_string($link, $filter_end) . "'";

$where_sql = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';
$sql_list = "SELECT t.*, u.username AS assigned_name, tk.title AS ticket_title, s.project_name FROM tasks t LEFT JOIN users u ON t.assigned_to = u.id LEFT JOIN tickets tk ON t.ticket_id = tk.id LEFT JOIN specifications s ON t.specification_id = s.id $where_sql ORDER BY t.created_at DESC LIMIT 30";
$res_list = mysqli_query($link, $sql_list);
$recent_tasks = [];
if($res_list === false) {
    echo '<div class="alert alert-danger">Erreur SQL : '.mysqli_error($link).'</div>';
} else {
    while($row = mysqli_fetch_assoc($res_list)) $recent_tasks[] = $row;
}
?>
<div class="container-fluid mt-4">
    <h1 class="h2 mb-4"><i class="fas fa-tasks me-2"></i>Dashboard des Tâches</h1>
    <div class="row mb-4">
        <div class="col-lg-2 col-md-4 mb-2"><div class="card text-white bg-primary h-100"><div class="card-body"><h6 class="card-title">Total</h6><p class="fs-4 mb-0"><?php echo $stats['total']; ?></p></div></div></div>
        <div class="col-lg-2 col-md-4 mb-2"><div class="card text-white bg-secondary h-100"><div class="card-body"><h6 class="card-title">À faire</h6><p class="fs-4 mb-0"><?php echo $stats['todo']; ?></p></div></div></div>
        <div class="col-lg-2 col-md-4 mb-2"><div class="card text-white bg-info h-100"><div class="card-body"><h6 class="card-title">En cours</h6><p class="fs-4 mb-0"><?php echo $stats['doing']; ?></p></div></div></div>
        <div class="col-lg-2 col-md-4 mb-2"><div class="card text-white bg-warning h-100"><div class="card-body"><h6 class="card-title text-dark">En attente</h6><p class="fs-4 mb-0 text-dark"><?php echo $stats['waiting']; ?></p></div></div></div>
        <div class="col-lg-2 col-md-4 mb-2"><div class="card text-white bg-success h-100"><div class="card-body"><h6 class="card-title">Terminée</h6><p class="fs-4 mb-0"><?php echo $stats['done']; ?></p></div></div></div>
        <div class="col-lg-2 col-md-4 mb-2"><div class="card text-white bg-danger h-100"><div class="card-body"><h6 class="card-title">Urgente</h6><p class="fs-4 mb-0"><?php echo $stats['urgent']; ?></p></div></div></div>
        <div class="col-lg-2 col-md-4 mb-2"><div class="card text-white bg-dark h-100"><div class="card-body"><h6 class="card-title">En retard</h6><p class="fs-4 mb-0"><?php echo $stats['late']; ?></p></div></div></div>
    </div>
    <div class="row mb-4">
        <div class="col-lg-6 mb-4">
            <div class="card h-100"><div class="card-header">Tâches par Statut</div><div class="card-body"><canvas id="statusChart"></canvas></div></div>
        </div>
        <div class="col-lg-6 mb-4">
            <div class="card h-100"><div class="card-header">Tâches par Priorité</div><div class="card-body"><canvas id="priorityChart"></canvas></div></div>
        </div>
    </div>
    <div class="card mb-4">
    <div class="card-header bg-white border-bottom-0">
        <span class="fw-bold"><i class="fas fa-list me-2"></i>Liste des tâches</span>
    </div>
    <div class="card-body pb-0">
        <form class="row g-2 align-items-end justify-content-start flex-wrap mb-3 px-2 py-2 rounded shadow-sm bg-light" method="get" action="" style="border-radius: 1rem;">
            <div class="col-auto">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="fas fa-briefcase"></i></span>
                    <select name="service_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Service</option>
                        <?php if($services) mysqli_data_seek($services,0); while($s = mysqli_fetch_assoc($services)): ?>
                            <option value="<?= $s['id'] ?>" <?= ($filter_service == $s['id'] ? 'selected' : '') ?>><?= htmlspecialchars($s['name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            <div class="col-auto">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="fas fa-user"></i></span>
                    <select name="agent_id" class="form-select">
                        <option value="">Agent</option>
                        <?php if($agents) while($a = mysqli_fetch_assoc($agents)): ?>
                            <option value="<?= $a['id'] ?>" <?= ($filter_agent == $a['id'] ? 'selected' : '') ?>><?= htmlspecialchars($a['username']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            <!-- Pour une UX optimale, un filtrage JS dynamique des agents selon le service sélectionné peut être ajouté ultérieurement -->
            <div class="col-auto">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="fas fa-flag"></i></span>
                    <select name="status" class="form-select">
                        <option value="">Statut</option>
                        <option value="À faire" <?= ($filter_status=='À faire'?'selected':'') ?>>À faire</option>
                        <option value="En cours" <?= ($filter_status=='En cours'?'selected':'') ?>>En cours</option>
                        <option value="En attente" <?= ($filter_status=='En attente'?'selected':'') ?>>En attente</option>
                        <option value="Terminée" <?= ($filter_status=='Terminée'?'selected':'') ?>>Terminée</option>
                    </select>
                </div>
            </div>
            <div class="col-auto">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="fas fa-exclamation-circle"></i></span>
                    <select name="priority" class="form-select">
                        <option value="">Priorité</option>
                        <option value="Basse" <?= ($filter_priority=='Basse'?'selected':'') ?>>Basse</option>
                        <option value="Normale" <?= ($filter_priority=='Normale'?'selected':'') ?>>Normale</option>
                        <option value="Haute" <?= ($filter_priority=='Haute'?'selected':'') ?>>Haute</option>
                        <option value="Urgente" <?= ($filter_priority=='Urgente'?'selected':'') ?>>Urgente</option>
                    </select>
                </div>
            </div>
            <div class="col-auto">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="fas fa-calendar-day"></i></span>
                    <input type="date" name="start_date" value="<?= htmlspecialchars($filter_start) ?>" class="form-control" placeholder="Début">
                </div>
            </div>
            <div class="col-auto">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="fas fa-calendar-check"></i></span>
                    <input type="date" name="end_date" value="<?= htmlspecialchars($filter_end) ?>" class="form-control" placeholder="Fin">
                </div>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-danger btn-sm px-3 rounded-pill"><i class="fas fa-filter me-1"></i>Filtrer</button>
            </div>
            <div class="col-auto">
                <a href="tasks_dashboard.php" class="btn btn-outline-secondary btn-sm px-3 rounded-pill"><i class="fas fa-undo"></i> Réinitialiser</a>
            </div>
        </form>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-sm align-middle">
            <thead class="table-light">
                <tr>
                    <th>Titre</th>
                    <th>Ticket lié</th>
                    <th>Projet lié</th>
                    <th>Assigné à</th>
                    <th>Statut</th>
                    <th>Priorité</th>
                    <th>Échéance</th>
                    <th>Créée le</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if($recent_tasks): ?>
                    <?php foreach($recent_tasks as $task): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($task['title']); ?></td>
                        <td><?php if($task['ticket_id']): ?><a href="view_ticket.php?id=<?php echo $task['ticket_id']; ?>"><?php echo htmlspecialchars($task['ticket_title']); ?></a><?php else: ?>-<?php endif; ?></td>
                        <td><?php if($task['specification_id']): ?><a href="specification_view.php?id=<?php echo $task['specification_id']; ?>"><?php echo htmlspecialchars($task['project_name']); ?></a><?php else: ?>-<?php endif; ?></td>
                        <td><?php echo htmlspecialchars($task['assigned_name'] ?? 'Non assigné'); ?></td>
                        <td><span class="badge bg-<?php echo ($task['status']==='Terminée'?'success':($task['status']==='En attente'?'warning text-dark':($task['status']==='En cours'?'info':($task['status']==='À faire'?'secondary':'light')))); ?>"><?php echo htmlspecialchars($task['status']); ?></span></td>
                        <td><span class="badge bg-<?php echo ($task['priority']==='Urgente'?'danger':($task['priority']==='Haute'?'warning text-dark':($task['priority']==='Normale'?'info':'secondary'))); ?>"><?php echo htmlspecialchars($task['priority']); ?></span></td>
                        <td><?php echo (!empty($task['due_date']) && $task['due_date'] != '0000-00-00' && strtotime($task['due_date']) && strtotime($task['due_date']) > 0) ? date('d/m/Y', strtotime($task['due_date'])) : '-'; ?></td>
                        <td><?php echo date('d/m/Y', strtotime($task['created_at'])); ?></td>
                        <td><a href="task_edit.php?id=<?php echo $task['id']; ?>" class="btn btn-sm btn-outline-primary">Voir</a></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center">Aucune tâche trouvée.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</div>
<!-- Le script Chart.js est déjà chargé dans le header.php -->
<script>
const statusData = <?php echo json_encode($tasks_par_statut['data'] ?? []); ?>;
const statusLabels = <?php echo json_encode($tasks_par_statut['labels'] ?? []); ?>;
const priorityData = <?php echo json_encode($tasks_par_priorite['data'] ?? []); ?>;
const priorityLabels = <?php echo json_encode($tasks_par_priorite['labels'] ?? []); ?>;
const statusCtx = document.getElementById('statusChart').getContext('2d');
new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: statusLabels,
        datasets: [{
            label: 'Tâches par Statut',
            data: statusData,
            backgroundColor: ['#6c757d','#0dcaf0','#ffc107','#dc3545','#dc3545','#212529'],
            hoverOffset: 4
        }]
    },
    options: { responsive: true, maintainAspectRatio: false }
});
const priorityCtx = document.getElementById('priorityChart').getContext('2d');
new Chart(priorityCtx, {
    type: 'bar',
    data: {
        labels: priorityLabels,
        datasets: [{
            label: 'Tâches par Priorité',
            data: priorityData,
            backgroundColor: ['#0dcaf0','#6610f2','#fd7e14','#d63384']
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: { y: { beginAtZero: true } }
    }
});
</script>
<?php include '../includes/footer.php'; ?>
