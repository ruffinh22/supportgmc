<?php   
// -- SETUP --

require_once '../includes/session.php';
require_once "../config/database.php";

// -- AUTHENTIFICATION --
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'agent')){
    header("location: index.php");
    exit;
}

// -- STATISTIQUES DU DASHBOARD --
$stats = [];
$sql_stats = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'Nouveau' THEN 1 ELSE 0 END) as nouveau,
    SUM(CASE WHEN status = 'Ouvert' THEN 1 ELSE 0 END) as ouvert,
    SUM(CASE WHEN status = 'En cours' THEN 1 ELSE 0 END) as en_cours,
    SUM(CASE WHEN status = 'En attente' THEN 1 ELSE 0 END) as en_attente,
    SUM(CASE WHEN status = 'Résolu' THEN 1 ELSE 0 END) as resolu,
    SUM(CASE WHEN status = 'Fermé' THEN 1 ELSE 0 END) as ferme
    FROM tickets";
$result_stats = mysqli_query($link, $sql_stats);
if($result_stats) {
    $stats = mysqli_fetch_assoc($result_stats);
}

// -- TEMPS MOYEN DE TRAITEMENT --
$avg_resolution_time_seconds = null;
// Calculer le temps moyen de résolution pour les tickets qui ont été résolus ou fermés.
$sql_avg_time = "SELECT AVG(TIMESTAMPDIFF(SECOND, created_at, updated_at)) as avg_seconds FROM tickets WHERE status IN ('Résolu', 'Fermé') AND updated_at IS NOT NULL";
$result_avg_time = mysqli_query($link, $sql_avg_time);
if ($result_avg_time) {
    $row = mysqli_fetch_assoc($result_avg_time);
    if (isset($row['avg_seconds'])) {
        $avg_resolution_time_seconds = (float)$row['avg_seconds'];
    }
}

// Récupérer tous les utilisateurs, services et types pour les filtres
$users = mysqli_query($link, "SELECT id, username FROM users ORDER BY username");
$services = mysqli_query($link, "SELECT id, name FROM services ORDER BY name");
$ticket_types = mysqli_query($link, "SELECT id, name FROM ticket_types ORDER BY name");
// Charger les pays pour le filtre
$countries = mysqli_query($link, "SELECT id, name FROM countries ORDER BY name");

// Charger les directions pour le filtre
$directions = mysqli_query($link, "SELECT id, name FROM directions ORDER BY name");

// Données pour les graphiques
$tickets_par_statut = ['labels' => [], 'data' => []];
$result_statut = mysqli_query($link, "SELECT status, COUNT(*) as count FROM tickets GROUP BY status");
while($row = mysqli_fetch_assoc($result_statut)){
    $tickets_par_statut['labels'][] = $row['status'];
    $tickets_par_statut['data'][] = $row['count'];
}

$tickets_par_priorite = ['labels' => [], 'data' => []];
$result_priorite = mysqli_query($link, "SELECT priority, COUNT(*) as count FROM tickets GROUP BY priority ORDER BY FIELD(priority, 'Basse', 'Moyenne', 'Haute', 'Urgente')");
while($row = mysqli_fetch_assoc($result_priorite)){
    $tickets_par_priorite['labels'][] = $row['priority'];
    $tickets_par_priorite['data'][] = $row['count'];
}

// Données pour le graphique par type de ticket
$tickets_par_type = ['labels' => [], 'data' => []];
$result_type = mysqli_query($link, "SELECT tt.name as type_name, COUNT(*) as count FROM tickets t LEFT JOIN ticket_types tt ON t.type_id = tt.id GROUP BY tt.name");
while($row = mysqli_fetch_assoc($result_type)){
    $tickets_par_type['labels'][] = $row['type_name'] ? $row['type_name'] : 'Non défini';
    $tickets_par_type['data'][] = $row['count'];
}

// -- LISTE DES TICKETS (AVEC FILTRES & PAGINATION) --
$tickets_per_page = 10;
$current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($current_page - 1) * $tickets_per_page;

$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$service_filter = isset($_GET['service_id']) ? $_GET['service_id'] : '';
$type_filter = isset($_GET['type_id']) ? $_GET['type_id'] : '';
$user_filter = isset($_GET['user_id']) ? $_GET['user_id'] : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';
$country_filter = isset($_GET['country_id']) ? $_GET['country_id'] : '';
$direction_filter = isset($_GET['direction_id']) ? $_GET['direction_id'] : '';

$query_params = http_build_query(array_filter(['search' => $search_term, 'status' => $status_filter, 'service_id' => $service_filter, 'type_id' => $type_filter, 'user_id' => $user_filter, 'start_date' => $start_date, 'end_date' => $end_date, 'country_id' => $country_filter, 'direction_id' => $direction_filter]));

$sql_base = "FROM tickets t JOIN users u ON t.created_by_id = u.id JOIN services s ON t.service_id = s.id LEFT JOIN users a ON t.assigned_to_id = a.id LEFT JOIN ticket_types tt ON t.type_id = tt.id LEFT JOIN countries c ON t.country_id = c.id";
$where_clauses = [];
$params = [];
$param_types = "";

// Filtre par pays pour les agents
if ($_SESSION['role'] === 'agent' && !empty($_SESSION['country_id'])) {
    $where_clauses[] = "t.country_id = ?";
    $params[] = $_SESSION['country_id'];
    $param_types .= "i";
}

if (!empty($search_term)) {
    $where_clauses[] = "t.title LIKE ?";
    $search_like = "%{$search_term}%";
    $params[] = $search_like;
    $param_types .= "s";
}
if (!empty($status_filter)) {
    $where_clauses[] = "t.status = ?";
    $params[] = $status_filter;
    $param_types .= "s";
}
if (!empty($service_filter)) {
    $where_clauses[] = "t.service_id = ?";
    $params[] = $service_filter;
    $param_types .= "i";
}
if (!empty($type_filter)) {
    $where_clauses[] = "t.type_id = ?";
    $params[] = $type_filter;
    $param_types .= "i";
}
if (!empty($user_filter)) {
    $where_clauses[] = "t.created_by_id = ?";
    $params[] = $user_filter;
    $param_types .= "i";
}
if (!empty($country_filter)) {
    $where_clauses[] = "t.country_id = ?";
    $params[] = $country_filter;
    $param_types .= "i";
}
if (!empty($direction_filter)) {
    $where_clauses[] = "u.direction_id = ?";
    $params[] = $direction_filter;
    $param_types .= "i";
}
if (!empty($start_date)) {
    $where_clauses[] = "DATE(t.created_at) >= ?";
    $params[] = $start_date;
    $param_types .= "s";
}
if (!empty($end_date)) {
    $where_clauses[] = "DATE(t.created_at) <= ?";
    $params[] = $end_date;
    $param_types .= "s";
}

$where_sql = count($where_clauses) > 0 ? " WHERE " . implode(" AND ", $where_clauses) : "";

// Compter le total de tickets pour la pagination
$sql_count = "SELECT COUNT(t.id) as total " . $sql_base . $where_sql;
$stmt_count = mysqli_prepare($link, $sql_count);
$total_tickets = 0;
if ($stmt_count) {
    if (!empty($param_types)) mysqli_stmt_bind_param($stmt_count, $param_types, ...$params);
    mysqli_stmt_execute($stmt_count);
    mysqli_stmt_bind_result($stmt_count, $total_tickets);
    mysqli_stmt_fetch($stmt_count);
    mysqli_stmt_close($stmt_count);
}
$total_pages = $total_tickets > 0 ? ceil($total_tickets / $tickets_per_page) : 0;

// Récupérer les tickets pour la page actuelle
$sql_tickets = "SELECT t.*, u.username as creator_name, s.name as service_name, a.username as assigned_user, tt.name as type_name, c.name as country_name, c.code as country_code, 
                      0 as unread_count -- Temporarily disabled
                      " . $sql_base . $where_sql . " ORDER BY t.created_at DESC LIMIT ? OFFSET ?";
$stmt_tickets = mysqli_prepare($link, $sql_tickets);
if ($stmt_tickets === false) {
    die("Erreur de préparation de la requête (tickets) : " . htmlspecialchars(mysqli_error($link)) . "<br>Query: " . htmlspecialchars($sql_tickets));
}
$current_params = array_merge($params, [$tickets_per_page, $offset]);
$current_param_types = $param_types . 'ii';
if ($stmt_tickets) {
    mysqli_stmt_bind_param($stmt_tickets, $current_param_types, ...$current_params);
    mysqli_stmt_execute($stmt_tickets);
    $result_tickets = mysqli_stmt_get_result($stmt_tickets);
    $tickets = mysqli_fetch_all($result_tickets, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt_tickets);
}

// Helper function to format seconds into a readable format
function format_seconds_for_dashboard($seconds) {
    if ($seconds === null || $seconds <= 0) {
        return 'N/A';
    }
    $days = floor($seconds / (3600 * 24));
    $seconds -= $days * 3600 * 24;
    $hours = floor($seconds / 3600);
    $seconds -= $hours * 3600;
    $minutes = floor($seconds / 60);

    $parts = [];
    if ($days > 0) $parts[] = $days . 'j';
    if ($hours > 0) $parts[] = $hours . 'h';
    if ($minutes > 0) $parts[] = $minutes . 'm';

    return empty($parts) ? '< 1m' : implode(' ', $parts);
}

function format_seconds_for_dashboard_new($seconds) {
    $days = floor($seconds / 86400);
    $hours = floor(($seconds % 86400) / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    $out = [];
    if ($days > 0) $out[] = $days . 'j';
    if ($hours > 0) $out[] = $hours . 'h';
    if ($minutes > 0) $out[] = $minutes . 'min';
    if (empty($out)) $out[] = '<1min';
    return implode(' ', $out);
}

// Helper function for status badge class
function get_status_class($status) {
    switch ($status) {
        case 'Nouveau': return 'primary';
        case 'Ouvert': return 'info';
        case 'En cours': return 'warning';
        case 'En attente': return 'secondary';
        case 'Résolu': return 'success';
        case 'Fermé': return 'dark';
        default: return 'light';
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <h1 class="h2 mb-4">Dashboard Analytique</h1>

    <!-- Cartes de résumé -->
    <div class="row">
        <div class="col-lg-2 col-md-4 mb-4"><div class="card text-white bg-primary h-100"><div class="card-body"><h6 class="card-title">Nouveau</h6><p class="card-text fs-4"><?php echo $stats['nouveau'] ?? 0; ?></p></div></div></div>
        <div class="col-lg-2 col-md-4 mb-4"><div class="card text-white bg-info h-100"><div class="card-body"><h6 class="card-title">Ouvert</h6><p class="card-text fs-4"><?php echo $stats['ouvert'] ?? 0; ?></p></div></div></div>
        <div class="col-lg-2 col-md-4 mb-4"><div class="card text-white bg-warning h-100"><div class="card-body"><h6 class="card-title">En cours</h6><p class="card-text fs-4"><?php echo $stats['en_cours'] ?? 0; ?></p></div></div></div>
        <div class="col-lg-2 col-md-4 mb-4"><div class="card text-white bg-secondary h-100"><div class="card-body"><h6 class="card-title">En attente</h6><p class="card-text fs-4"><?php echo $stats['en_attente'] ?? 0; ?></p></div></div></div>
        <div class="col-lg-2 col-md-4 mb-4"><div class="card text-white bg-success h-100"><div class="card-body"><h6 class="card-title">Résolu</h6><p class="card-text fs-4"><?php echo $stats['resolu'] ?? 0; ?></p></div></div></div>
        <div class="col-lg-2 col-md-4 mb-4"><div class="card text-white bg-dark h-100"><div class="card-body"><h6 class="card-title">Fermé</h6><p class="card-text fs-4"><?php echo $stats['ferme'] ?? 0; ?></p></div></div></div>
        <!-- Carte Temps Moyen de Résolution -->
        <div class="col-lg-2 col-md-4 mb-4">
            <div class="card text-white h-100" style="background-color: #6f42c1;">
                <div class="card-body text-center">
                    <h6 class="card-title">Tps. Résolution Moyen</h6>
                    <p class="card-text fs-4 mb-0"><?php echo format_seconds_for_dashboard($avg_resolution_time_seconds); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Graphiques -->
    <div class="row">
        <div class="col-lg-4 mb-4">
            <div class="card h-100">
                <div class="card-header">Tickets par Statut</div>
                <div class="card-body"><canvas id="statusChart"></canvas></div>
            </div>
        </div>
        <div class="col-lg-4 mb-4">
            <div class="card h-100">
                <div class="card-header">Tickets par Priorité</div>
                <div class="card-body"><canvas id="priorityChart"></canvas></div>
            </div>
        </div>
        <div class="col-lg-4 mb-4">
            <div class="card h-100">
                <div class="card-header">Tickets par Type</div>
                <div class="card-body"><canvas id="typeChart"></canvas></div>
            </div>
        </div>
    </div>

    <!-- Liste des tickets -->
    <div class="card">
        <div class="card-header">Liste Complète des Tickets (Total: <?php echo $total_tickets; ?>)</div>
        <div class="card-body">
            <form action="" method="get" class="row g-3 mb-4 align-items-end">
                <div class="col-md-2">
                    <a href="<?php echo 'export_tickets_excel.php?' . htmlspecialchars($query_params); ?>" target="_blank" class="btn btn-success w-100">
                        <i class="fas fa-file-excel me-1"></i> Exporter Excel
                    </a>
                </div>
                <div class="col-md-4"><label for="search" class="form-label">Recherche</label><input type="text" id="search" name="search" class="form-control" placeholder="Par titre..." value="<?php echo htmlspecialchars($search_term); ?>"></div>
                <div class="col-md-2"><label for="status" class="form-label">Statut</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">Tous</option>
                        <option value="Nouveau" <?php if($status_filter == 'Nouveau') echo 'selected'; ?>>Nouveau</option>
                        <option value="Ouvert" <?php if($status_filter == 'Ouvert') echo 'selected'; ?>>Ouvert</option>
                        <option value="En cours" <?php if($status_filter == 'En cours') echo 'selected'; ?>>En cours</option>
                        <option value="En attente" <?php if($status_filter == 'En attente') echo 'selected'; ?>>En attente</option>
                        <option value="Résolu" <?php if($status_filter == 'Résolu') echo 'selected'; ?>>Résolu</option>
                        <option value="Fermé" <?php if($status_filter == 'Fermé') echo 'selected'; ?>>Fermé</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="service_id" class="form-select">
                        <option value="">Par Service</option>
                        <?php while($s = mysqli_fetch_assoc($services)): ?>
                            <option value="<?= $s['id'] ?>" <?php if($service_filter == $s['id']) echo 'selected'; ?>><?= htmlspecialchars($s['name']) ?></option>
                        <?php endwhile; mysqli_data_seek($services, 0); ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="country_id" class="form-select">
                        <option value="">Par Pays</option>
                        <?php while($c = mysqli_fetch_assoc($countries)): ?>
                            <option value="<?= $c['id'] ?>" <?php if($country_filter == $c['id']) echo 'selected'; ?>><?= htmlspecialchars($c['name']) ?></option>
                        <?php endwhile; mysqli_data_seek($countries, 0); ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="direction_id" class="form-select">
                        <option value="">Par Direction</option>
                        <?php while($d = mysqli_fetch_assoc($directions)): ?>
                            <option value="<?= $d['id'] ?>" <?php if($direction_filter == $d['id']) echo 'selected'; ?>><?= htmlspecialchars($d['name']) ?></option>
                        <?php endwhile; mysqli_data_seek($directions, 0); ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="type_id" class="form-select">
                        <option value="">Par Type</option>
                        <?php while($tt = mysqli_fetch_assoc($ticket_types)): ?>
                            <option value="<?= $tt['id'] ?>" <?= $type_filter == $tt['id'] ? 'selected' : '' ?>><?= htmlspecialchars($tt['name']) ?></option>
                        <?php endwhile; mysqli_data_seek($ticket_types, 0); ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="user_id" class="form-select">
                        <option value="">Par Utilisateur</option>
                        <?php while($u = mysqli_fetch_assoc($users)): ?>
                            <option value="<?= $u['id'] ?>" <?= $user_filter == $u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['username']) ?></option>
                        <?php endwhile; mysqli_data_seek($users, 0); ?>
                    </select>
                </div>
                <div class="col-md-2"><label for="start_date" class="form-label">Date début</label><input type="date" id="start_date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($start_date); ?>"></div>
                <div class="col-md-2"><label for="end_date" class="form-label">Date fin</label><input type="date" id="end_date" name="end_date" class="form-control" value="<?php echo htmlspecialchars($end_date); ?>"></div>
                <div class="col-md-2 d-grid"><button type="submit" class="btn btn-primary">Filtrer</button></div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light"><tr><th>Temps de traitement</th><th>ID</th><th>Titre</th><th>Statut</th><th>Priorité</th><th>Service</th>
                                <th>Type</th><th>Pays</th><th>Créé par</th><th>Assigné à</th><th>Date</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php if(!empty($tickets)): foreach($tickets as $ticket): ?>
                            <tr>
                                <td>
                                    <?php
                                    $start = strtotime($ticket['created_at']);
                                    $end = !empty($ticket['closed_at']) ? strtotime($ticket['closed_at']) : time();
                                    $diff = $end - $start;
                                    echo format_seconds_for_dashboard_new($diff);
                                    ?>
                                </td>
                                <td>#<?php echo $ticket['id']; ?></td>
                                <td>
                                    <?php if ($ticket['unread_count'] > 0): ?>
                                        <span class="text-success me-2" title="Nouveau commentaire non lu"><i class="fas fa-circle fa-xs"></i></span>
                                    <?php endif; ?>
                                    <?= htmlspecialchars($ticket['title']) ?>
                                </td>
                                <td><span class="badge bg-<?php echo get_status_class($ticket['status']); ?>"><?php echo htmlspecialchars($ticket['status']); ?></span></td>
                                <td><?= htmlspecialchars($ticket['priority']) ?></td>
                                <td><?= htmlspecialchars($ticket['service_name']) ?></td>
                                <td><?= htmlspecialchars($ticket['type_name'] ?? 'N/A') ?></td>
                                <td>
                                    <?php if (
    isset($_SESSION['role']) &&
    (($_SESSION['role'] === 'admin') || ($_SESSION['role'] === 'agent')) &&
    !empty($ticket['country_code'])
): ?>
    <img src="https://flagcdn.com/16x12/<?php echo strtolower(htmlspecialchars($ticket['country_code'])); ?>.png" 
         width="16" height="12"
         alt="<?php echo htmlspecialchars($ticket['country_name']); ?>"
         title="<?php echo htmlspecialchars($ticket['country_name']); ?>">
    <span class="ms-1 d-none d-lg-inline"><?= htmlspecialchars($ticket['country_name']) ?></span>
<?php elseif (!empty($ticket['country_name'])): ?>
    <?= htmlspecialchars($ticket['country_name']) ?>
<?php else: ?>
    N/A
<?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($ticket['creator_name']) ?></td>
                                <td><?= htmlspecialchars($ticket['assigned_user'] ?? 'N/A') ?></td>
                                <td><?= date('d/m/Y', strtotime($ticket['created_at'])) ?></td>
                                <td><a href="view_ticket.php?id=<?php echo $ticket['id']; ?>" class="btn btn-sm btn-outline-primary">Voir</a></td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="11" class="text-center">Aucun ticket trouvé.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_pages > 1): ?>
            <nav><ul class="pagination justify-content-center">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php if($i == $current_page) echo 'active'; ?>"><a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search_term); ?>&status=<?php echo urlencode($status_filter); ?>&start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>"><?php echo $i; ?></a></li>
                <?php endfor; ?>
            </ul></nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Données pour les graphiques (passées depuis PHP)
const statusData = <?php echo json_encode($tickets_par_statut['data'] ?? []); ?>;
const statusLabels = <?php echo json_encode($tickets_par_statut['labels'] ?? []); ?>;
const priorityData = <?php echo json_encode($tickets_par_priorite['data'] ?? []); ?>;
const priorityLabels = <?php echo json_encode($tickets_par_priorite['labels'] ?? []); ?>;
const typeData = <?php echo json_encode($tickets_par_type['data'] ?? []); ?>;
const typeLabels = <?php echo json_encode($tickets_par_type['labels'] ?? []); ?>;

// Graphique des statuts
const statusCtx = document.getElementById('statusChart').getContext('2d');
new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: statusLabels,
        datasets: [{
            label: 'Tickets par Statut',
            data: statusData,
            backgroundColor: ['#0d6efd', '#0dcaf0', '#ffc107', '#6c757d', '#dc3545', '#212529'],
            hoverOffset: 4
        }]
    },
    options: { responsive: true, maintainAspectRatio: false }
});

// Graphique des priorités
const priorityCtx = document.getElementById('priorityChart').getContext('2d');
new Chart(priorityCtx, {
    type: 'bar',
    data: {
        labels: priorityLabels,
        datasets: [{
            label: 'Tickets par Priorité',
            data: priorityData,
            backgroundColor: ['#0dcaf0', '#6610f2', '#fd7e14', '#d63384']
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: { y: { beginAtZero: true } }
    }
});

// Graphique des types de tickets
const typeCtx = document.getElementById('typeChart').getContext('2d');
new Chart(typeCtx, {
    type: 'pie',
    data: {
        labels: typeLabels,
        datasets: [{
            label: 'Tickets par Type',
            data: typeData,
            backgroundColor: ['#20c997', '#fd7e14', '#0dcaf0', '#6f42c1', '#ffc107', '#dc3545', '#dc3545', '#6610f2'],
            hoverOffset: 4
        }]
    },
    options: { responsive: true, maintainAspectRatio: false }
});
</script>

<?php
include '../includes/footer.php'; 
?>
