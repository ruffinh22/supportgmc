<?php   
error_reporting(E_ALL);
ini_set('display_errors', 1);
// -- SETUP --

require_once '../includes/session.php';
require_once "../config/database.php";

// -- AUTHENTIFICATION --
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'agent')){
    header("location: index.php");
    exit;
}

// -- STATISTIQUES DU DASHBOARD --
$stats = [
    'total' => 0,
    'nouveau' => 0,
    'ouvert' => 0,
    'en_cours' => 0,
    'en_attente' => 0,
    'resolu' => 0,
    'ferme' => 0
];

// Get total
$result = mysqli_query($link, "SELECT COUNT(*) as count FROM tickets");
if($result) $stats['total'] = mysqli_fetch_assoc($result)['count'];

// Get counts by status
$status_map = [
    'Nouveau' => 'nouveau',
    'Ouvert' => 'ouvert', 
    'En cours' => 'en_cours',
    'En attente' => 'en_attente',
    'Résolu' => 'resolu',
    'Fermé' => 'ferme'
];

foreach($status_map as $status => $key) {
    $result = mysqli_query($link, "SELECT COUNT(*) as count FROM tickets WHERE status = '" . mysqli_real_escape_string($link, $status) . "'");
    if($result) {
        $stats[$key] = mysqli_fetch_assoc($result)['count'];
    }
}

// Temporary debug
// echo "<!-- Stats: " . json_encode($stats) . " -->";
// -- TEMPS MOYEN DE TRAITEMENT --
$avg_resolution_time_seconds = null;
// Calculer le temps moyen de résolution pour les demandes qui ont été résolues ou fermées.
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

// Données pour le graphique par type de demande
$tickets_par_type = ['labels' => [], 'data' => []];
$result_type = mysqli_query($link, "SELECT tt.name as type_name, COUNT(*) as count FROM tickets t LEFT JOIN ticket_types tt ON t.type_id = tt.id GROUP BY tt.name");
while($row = mysqli_fetch_assoc($result_type)){
    $tickets_par_type['labels'][] = $row['type_name'] ? $row['type_name'] : 'Non défini';
    $tickets_par_type['data'][] = $row['count'];
}

// -- LISTE DES DEMANDES (AVEC FILTRES & PAGINATION) --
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

// Helper function for priority badge class
function get_priority_class($priority) {
    switch ($priority) {
        case 'Basse': return 'secondary';
        case 'Moyenne': return 'info';
        case 'Haute': return 'warning';
        case 'Urgente': return 'danger';
        default: return 'light';
    }
}

include '../includes/header.php';
?>

<style>
.small-text {
    font-size: 0.65rem !important;
}

/* PAGINATION DATATABLE PROFESSIONNELLE */
.dataTables_wrapper .dataTables_paginate .paginate_button {
    background: linear-gradient(135deg, #f8f9fa 0%, #ecf0f1 100%) !important;
    border: 1px solid #bdc3c7 !important;
    color: #2c3e50 !important;
    font-weight: 500 !important;
    margin: 2px !important;
    padding: 0.4rem 0.8rem !important;
    border-radius: 4px !important;
    transition: all 0.3s ease !important;
}

.dataTables_wrapper .dataTables_paginate .paginate_button:hover {
    background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%) !important;
    color: white !important;
    border-color: #003366 !important;
    box-shadow: 0 2px 8px rgba(0, 51, 102, 0.2) !important;
}

.dataTables_wrapper .dataTables_paginate .paginate_button.active {
    background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%) !important;
    color: white !important;
    border-color: #003366 !important;
    font-weight: 600 !important;
}

.dataTables_wrapper .dataTables_paginate .paginate_button.disabled {
    opacity: 0.4 !important;
    cursor: not-allowed !important;
}

/* INFO PAGINATION */
.dataTables_wrapper .dataTables_info {
    color: #7f8c8d !important;
    font-weight: 500 !important;
    font-size: 0.875rem !important;
    padding: 0.75rem 0 !important;
}

/* LENGTH MENU */
.dataTables_wrapper .dataTables_length select {
    border: 1px solid #bdc3c7 !important;
    border-radius: 4px !important;
    padding: 0.4rem 0.6rem !important;
    color: #2c3e50 !important;
    background-color: #f8f9fa !important;
}

.dataTables_wrapper .dataTables_length select:focus {
    border-color: #003366 !important;
    box-shadow: 0 0 5px rgba(0, 51, 102, 0.3) !important;
}

/* ========================================
   RESPONSIVE MOBILE - CARTES STATISTIQUES
   Design professionnel et lisible
   ======================================== */

/* ===== MOBILE - 3 CARTES PAR LIGNE (Optimal) ===== */
@media (max-width: 767.98px) {
    /* Container principal - Marges réduites */
    .stats-card-row {
        margin-left: -6px !important;
        margin-right: -6px !important;
        gap: 0 !important;
    }
    
    /* 3 CARTES PAR LIGNE - Layout optimal */
    .stats-card-row .col-2 {
        flex: 0 0 33.333333% !important;
        max-width: 33.333333% !important;
        padding: 0 6px !important;
        margin-bottom: 12px !important;
    }
    
    /* Carte - Design compact et pro */
    .stats-card-row .card {
        border-radius: 10px !important;
        box-shadow: 0 3px 12px rgba(0, 0, 0, 0.2) !important;
        transition: transform 0.2s ease, box-shadow 0.2s ease !important;
        height: 100% !important;
        overflow: hidden !important;
    }
    
    .stats-card-row .card:active {
        transform: scale(0.97) !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.25) !important;
    }
    
    /* Body de la carte - Padding optimisé */
    .stats-card-row .card-body {
        padding: 1rem 0.7rem !important;
        text-align: center !important;
        display: flex !important;
        flex-direction: column !important;
        justify-content: center !important;
    }
    
    /* Icône - Taille visible */
    .stats-card-row .card-body .mb-3 {
        height: 45px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        margin-bottom: 0.6rem !important;
    }
    
    .stats-card-row .card-body i {
        font-size: 1.8rem !important;
    }
    
    /* Chiffre - Grand et lisible */
    .stats-card-row .card-text {
        font-size: 2rem !important;
        font-weight: 800 !important;
        letter-spacing: 0.5px !important;
        margin-bottom: 0.4rem !important;
        line-height: 1.1 !important;
        color: white !important;
    }
    
    /* Titre - Lisible */
    .stats-card-row .card-title {
        font-size: 0.8rem !important;
        text-transform: uppercase !important;
        letter-spacing: 0.4px !important;
        margin-bottom: 0.4rem !important;
        line-height: 1.3 !important;
        font-weight: 700 !important;
        color: white !important;
    }
    
    /* Séparateur HR */
    .stats-card-row hr {
        margin: 0.5rem 0 !important;
        opacity: 0.4 !important;
        border-width: 1px !important;
    }
    
    /* Description */
    .stats-card-row small {
        font-size: 0.7rem !important;
        font-weight: 600 !important;
        display: block !important;
        line-height: 1.4 !important;
        opacity: 0.95 !important;
    }
}

/* ===== TRÈS PETITS ÉCRANS - 2 CARTES PAR LIGNE ===== */
@media (max-width: 575.98px) {
    /* 2 CARTES PAR LIGNE pour < 576px */
    .stats-card-row .col-2 {
        flex: 0 0 50% !important;
        max-width: 50% !important;
        padding: 0 5px !important;
        margin-bottom: 10px !important;
    }
    
    .stats-card-row .card {
        border-radius: 8px !important;
    }
    
    .stats-card-row .card-body {
        padding: 0.9rem 0.6rem !important;
    }
    
    .stats-card-row .card-body .mb-3 {
        height: 40px !important;
        margin-bottom: 0.5rem !important;
    }
    
    .stats-card-row .card-body i {
        font-size: 1.6rem !important;
    }
    
    .stats-card-row .card-text {
        font-size: 1.8rem !important;
        margin-bottom: 0.35rem !important;
    }
    
    .stats-card-row .card-title {
        font-size: 0.75rem !important;
        margin-bottom: 0.35rem !important;
    }
    
    .stats-card-row hr {
        margin: 0.4rem 0 !important;
    }
    
    .stats-card-row small {
        font-size: 0.68rem !important;
    }
}

/* ===== TABLETTES - 3 CARTES PAR LIGNE ===== */
@media (min-width: 768px) and (max-width: 991.98px) {
    .stats-card-row .col-2 {
        flex: 0 0 33.333333% !important;
        max-width: 33.333333% !important;
        margin-bottom: 1rem !important;
    }
    
    .stats-card-row .card-body {
        padding: 1.8rem 1.2rem !important;
    }
    
    .stats-card-row .card-body .mb-3 {
        height: 50px !important;
        margin-bottom: 0.8rem !important;
    }
    
    .stats-card-row .card-body i {
        font-size: 2.2rem !important;
    }
    
    .stats-card-row .card-text {
        font-size: 2rem !important;
    }
    
    .stats-card-row .card-title {
        font-size: 0.9rem !important;
    }
    
    .stats-card-row small {
        font-size: 0.8rem !important;
    }
}

/* ========================================
   CARTES MÉTRIQUES (Temps résolution + Total)
   ======================================== */

@media (max-width: 767.98px) {
    .metrics-row {
        margin-left: -6px !important;
        margin-right: -6px !important;
    }
    
    .metrics-row .col-lg-6 {
        padding: 0 6px !important;
        margin-bottom: 12px !important;
    }
    
    .metrics-row .card {
        border-radius: 10px !important;
        box-shadow: 0 3px 12px rgba(0, 0, 0, 0.2) !important;
    }
    
    .metrics-row .card-body {
        padding: 1.3rem 1rem !important;
    }
    
    /* Icône */
    .metrics-row .card-body > .row > .col-auto > div {
        width: 55px !important;
        height: 55px !important;
        border-radius: 12px !important;
    }
    
    .metrics-row .card-body i {
        font-size: 1.5rem !important;
    }
    
    /* Texte */
    .metrics-row h6 {
        font-size: 0.8rem !important;
        margin-bottom: 0.5rem !important;
        font-weight: 700 !important;
    }
    
    .metrics-row p[style*="font-size: 2rem"] {
        font-size: 1.7rem !important;
        margin-bottom: 0.5rem !important;
        font-weight: 800 !important;
    }
    
    .metrics-row small {
        font-size: 0.75rem !important;
        font-weight: 600 !important;
    }
}

@media (max-width: 575.98px) {
    .metrics-row .card-body {
        padding: 1.1rem 0.9rem !important;
    }
    
    .metrics-row .card-body > .row > .col-auto > div {
        width: 50px !important;
        height: 50px !important;
    }
    
    .metrics-row .card-body i {
        font-size: 1.4rem !important;
    }
    
    .metrics-row h6 {
        font-size: 0.75rem !important;
    }
    
    .metrics-row p[style*="font-size: 2rem"] {
        font-size: 1.5rem !important;
    }
    
    .metrics-row small {
        font-size: 0.7rem !important;
    }
}

/* Tablettes */
@media (min-width: 768px) and (max-width: 991.98px) {
    .metrics-row .col-lg-6 {
        margin-bottom: 1rem !important;
    }
    
    .metrics-row .card-body {
        padding: 1.8rem 1.5rem !important;
    }
}

/* ========================================
   HEADER DU DASHBOARD
   ======================================== */

@media (max-width: 767.98px) {
    /* En-tête principal */
    .container-fluid > .row:first-child h1.h2 {
        font-size: 1.4rem !important;
        font-weight: 700 !important;
    }
    
    .container-fluid > .row:first-child p.text-muted {
        font-size: 0.85rem !important;
    }
    
    .container-fluid > .row:first-child .text-end small {
        font-size: 0.75rem !important;
    }
    
    /* En-tête KPI (bandeau bleu) */
    .card[style*="background: linear-gradient(135deg, #003366"] {
        padding: 1.3rem 1rem !important;
        margin-bottom: 1.2rem !important;
        border-radius: 10px !important;
    }
    
    .card[style*="background: linear-gradient(135deg, #003366"] h3 {
        font-size: 1.15rem !important;
        font-weight: 700 !important;
    }
    
    .card[style*="background: linear-gradient(135deg, #003366"] small {
        font-size: 0.78rem !important;
    }
    
    .card[style*="background: linear-gradient(135deg, #003366"] .fa-2x {
        font-size: 1.5rem !important;
    }
    
    /* Espacement sections */
    .mb-5 {
        margin-bottom: 1.5rem !important;
    }
    
    .mb-4 {
        margin-bottom: 1rem !important;
    }
    
    /* Container principal */
    .container-fluid {
        padding-left: 10px !important;
        padding-right: 10px !important;
    }
}

@media (max-width: 575.98px) {
    .container-fluid {
        padding-left: 8px !important;
        padding-right: 8px !important;
    }
    
    .card[style*="background: linear-gradient(135deg, #003366"] {
        padding: 1.1rem 0.9rem !important;
    }
    
    .card[style*="background: linear-gradient(135deg, #003366"] h3 {
        font-size: 1.05rem !important;
    }
}

/* ========================================
   ANIMATIONS & INTERACTIONS MOBILE
   ======================================== */

@media (max-width: 767.98px) {
    /* Effet tactile sur les cartes */
    .stats-card-row .card,
    .metrics-row .card {
        cursor: pointer;
        -webkit-tap-highlight-color: transparent;
        user-select: none;
    }
    
    /* Animation au touch */
    .stats-card-row .card:active,
    .metrics-row .card:active {
        transform: scale(0.97);
        transition: transform 0.15s ease;
    }
}

/* ========================================
   OPTIMISATIONS PERFORMANCES
   ======================================== */

@media (max-width: 767.98px) {
    /* Optimiser le rendu */
    .card-body {
        will-change: auto;
        backface-visibility: hidden;
    }
    
    /* Améliorer la lisibilité du texte */
    * {
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }
    
    /* Transitions légères */
    .card {
        transition: transform 0.2s cubic-bezier(0.4, 0, 0.2, 1),
                    box-shadow 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
    }
}

/* ========================================
   TABLEAU RESPONSIVE MOBILE OPTIMISÉ
   Scroll horizontal avec momentum & sticky header
   ======================================== */

/* Container du tableau - Support iOS momentum scroll */
.table-responsive {
    -webkit-overflow-scrolling: touch !important;
    overflow-x: auto !important;
    overflow-y: visible !important;
    border-radius: 12px !important;
    position: relative !important;
}

/* Ombre à droite pour indiquer le scroll */
.table-responsive::after {
    content: '';
    position: sticky;
    right: 0;
    top: 0;
    bottom: 0;
    width: 12px;
    background: linear-gradient(to right, rgba(0, 0, 0, 0.08) 0%, transparent 100%);
    pointer-events: none;
    z-index: 10;
}

/* Largeur minimale de la table pour forcer le scroll */
.table-responsive .table {
    min-width: 1200px !important;
    margin-bottom: 0 !important;
}

/* Curseur grab sur desktop */
@media (min-width: 992px) {
    .table-responsive {
        cursor: grab !important;
    }
    
    .table-responsive:active {
        cursor: grabbing !important;
    }
}

/* ========================================
   TABLEAU - OPTIMISATIONS MOBILE
   ======================================== */

@media (max-width: 991.98px) {
    /* Header collant pendant le scroll vertical */
    .table-responsive .table thead {
        position: sticky !important;
        top: 0 !important;
        z-index: 15 !important;
        background: #212529 !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15) !important;
    }
    
    /* Polices réduites - 0.75rem */
    .table-responsive .table {
        font-size: 0.75rem !important;
    }
    
    /* Th - Badges et texte compact */
    .table-responsive .table thead th {
        padding: 0.6rem 0.4rem !important;
        white-space: nowrap !important;
        font-weight: 600 !important;
        color: #64c8ff !important;
        border-bottom: 2px solid #64c8ff !important;
        background: #212529 !important;
        font-size: 0.7rem !important;
        text-transform: uppercase !important;
        letter-spacing: 0.4px !important;
    }
    
    /* Icônes dans les en-têtes */
    .table-responsive .table thead th i {
        font-size: 0.8rem !important;
        margin-right: 0.3rem !important;
    }
    
    /* Td - Padding compact */
    .table-responsive .table tbody td {
        padding: 0.5rem 0.4rem !important;
        vertical-align: middle !important;
        font-size: 0.73rem !important;
    }
    
    /* Badges - Compacts mais lisibles */
    .table-responsive .badge {
        font-size: 0.65rem !important;
        padding: 0.35rem 0.6rem !important;
        font-weight: 600 !important;
        white-space: nowrap !important;
    }
    
    /* Boutons - Taille réduite */
    .table-responsive .btn-sm {
        padding: 0.35rem 0.6rem !important;
        font-size: 0.65rem !important;
        border-radius: 20px !important;
    }
    
    /* Groupe boutons */
    .table-responsive .btn-group {
        gap: 0.3rem !important;
    }
    
    /* Texte long - Ellipsis avec tooltip */
    .table-responsive td {
        max-width: 120px !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        white-space: nowrap !important;
    }
    
    /* Icônes drapeaux - Taille réduite */
    .table-responsive img[src*="flagcdn"] {
        width: 14px !important;
        height: 10px !important;
        margin-right: 0.2rem !important;
    }
    
    /* Masquer texte du drapeau en mobile */
    .table-responsive .d-none.d-lg-inline {
        display: none !important;
    }
    
    /* Striped - Alternance couleurs */
    .table-responsive .table-striped tbody tr:nth-child(odd) {
        background-color: rgba(255, 255, 255, 0.02) !important;
    }
    
    .table-responsive .table-striped tbody tr:nth-child(even) {
        background-color: rgba(255, 255, 255, 0.05) !important;
    }
    
    /* Hover effet sur mobile */
    .table-responsive .table-hover tbody tr:hover {
        background-color: rgba(0, 51, 102, 0.1) !important;
    }
}

@media (max-width: 575.98px) {
    /* Très petits écrans - Réductions supplémentaires */
    .table-responsive .table {
        font-size: 0.7rem !important;
    }
    
    .table-responsive .table thead th {
        padding: 0.5rem 0.3rem !important;
        font-size: 0.65rem !important;
    }
    
    .table-responsive .table tbody td {
        padding: 0.4rem 0.3rem !important;
        font-size: 0.68rem !important;
    }
    
    .table-responsive .badge {
        font-size: 0.6rem !important;
        padding: 0.3rem 0.5rem !important;
    }
    
    .table-responsive .btn-sm {
        padding: 0.3rem 0.5rem !important;
        font-size: 0.6rem !important;
    }
    
    /* Colonne délai visible */
    .table-responsive td:first-child {
        position: sticky !important;
        left: 0 !important;
        background: inherit !important;
        z-index: 12 !important;
        font-weight: 700 !important;
        color: #003366 !important;
    }
}

/* ========================================
   INDICATEUR VISUEL "SWIPE" - ANIMATION INTRO
   ======================================== */

/* Conteneur du tableau avec indicateur */
.table-responsive-wrapper {
    position: relative;
    margin-bottom: 2rem;
}

/* Indicateur "← Swipe →" au chargement */
.table-responsive-wrapper::before {
    content: '← Swipe →';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: rgba(0, 51, 102, 0.9);
    color: #64c8ff;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    z-index: 100;
    pointer-events: none;
    animation: swipe-indicator 3s ease-in-out forwards;
    letter-spacing: 0.5px;
}

@media (max-width: 991.98px) {
    .table-responsive-wrapper::before {
        animation: swipe-indicator 3s ease-in-out forwards;
    }
}

@media (min-width: 992px) {
    .table-responsive-wrapper::before {
        display: none !important;
    }
}

/* Animation de l'indicateur */
@keyframes swipe-indicator {
    0% {
        opacity: 1;
        transform: translate(-50%, -50%) scale(1);
    }
    50% {
        opacity: 1;
    }
    70% {
        opacity: 0.7;
    }
    100% {
        opacity: 0;
        transform: translate(-50%, -50%) scale(0.9);
        pointer-events: none;
    }
}

/* Animation scroll automatique pour montrer la fonctionnalité */
@media (max-width: 991.98px) {
    .table-responsive {
        animation: auto-scroll-demo 4s ease-in-out 1s forwards;
    }
    
    @keyframes auto-scroll-demo {
        0% { scroll-behavior: smooth; scroll-left: 0; }
        40% { scroll-behavior: smooth; scroll-left: 100px; }
        60% { scroll-behavior: smooth; scroll-left: 100px; }
        100% { scroll-behavior: smooth; scroll-left: 0; }
    }
}

/* ========================================
   LAZY LOADING SI > 20 LIGNES
   ======================================== */

.table-lazy-loading {
    opacity: 0;
    animation: fade-in 0.3s ease-in forwards;
}

@keyframes fade-in {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Spinner de chargement */
.table-responsive .loading-spinner {
    display: inline-block;
    width: 12px;
    height: 12px;
    border: 2px solid rgba(0, 51, 102, 0.3);
    border-top-color: #003366;
    border-radius: 50%;
    animation: spin 0.6s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* ========================================
   TOOLTIPS SUR TEXTES TRONQUÉS
   ======================================== */

.table-responsive [data-bs-toggle="tooltip"] {
    cursor: help;
    text-decoration: underline dotted;
    text-decoration-color: #64c8ff;
    text-decoration-thickness: 1px;
    text-underline-offset: 2px;
}

.tooltip-inner {
    background-color: #003366 !important;
    border-radius: 6px !important;
    padding: 0.5rem 0.75rem !important;
    font-size: 0.75rem !important;
    max-width: 200px !important;
    word-break: break-word !important;
}

.tooltip.show {
    opacity: 0.95 !important;
}

/* ========================================
   PAGINATION RESPONSIVE
   ======================================== */

@media (max-width: 767.98px) {
    .pagination {
        gap: 0.2rem !important;
    }
    
    .pagination .page-link {
        padding: 0.4rem 0.6rem !important;
        font-size: 0.75rem !important;
        border-radius: 4px !important;
    }
}

/* ========================================
   DRAG SCROLL STATE - DESKTOP
   ======================================== */

@media (min-width: 992px) {
    .table-responsive.is-scrolled {
        box-shadow: inset -8px 0 15px -10px rgba(0, 51, 102, 0.2);
    }

    /* Améliorer la préhension du curseur */
    .table-responsive {
        scroll-behavior: smooth;
        user-select: none;
        -webkit-user-select: none;
        -moz-user-select: none;
        -ms-user-select: none;
    }

    .table-responsive thead {
        user-select: none;
        -webkit-user-select: none;
    }
}

/* ========================================
   CORRECTIONS SPÉCIFIQUES LAYOUT
   ======================================== */

@media (max-width: 767.98px) {
    /* Forcer la hauteur égale des cartes */
    .stats-card-row .card,
    .metrics-row .card {
        min-height: 160px;
        display: flex;
        flex-direction: column;
    }
    
    .stats-card-row .card-body,
    .metrics-row .card-body {
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
}

@media (max-width: 575.98px) {
    .stats-card-row .card {
        min-height: 150px;
    }
    
    .metrics-row .card {
        min-height: 140px;
    }
}



</style>

<div class="container-fluid">
    <!-- En-tête du dashboard -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
                <div class="mb-3 mb-md-0">
                    <h1 class="h2 mb-1 text-primary fw-bold">
                        <i class="fas fa-tachometer-alt me-2"></i>Tableau de Bord Analytique
                    </h1>
                    <p class="text-muted mb-0">Suivi et gestion des demandes SUPPORT GMC</p>
                </div>
                <div class="text-start text-md-end">
                    <small class="text-muted">Dernière mise à jour: <?php echo date('d/m/Y H:i'); ?></small>
                </div>
            </div>
        </div>
    </div>

    <!-- En-tête des indicateurs clés de performance -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-lg" style="background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%); padding: 2rem 1.5rem; border-radius: 12px; margin-bottom: 2rem;">
                <div class="d-flex flex-column flex-md-row align-items-center justify-content-between">
                    <div class="d-flex align-items-center mb-3 mb-md-0">
                        <i class="fas fa-tachometer-alt fa-2x me-3" style="color: #64c8ff;"></i>
                        <div>
                            <h3 class="mb-0 fw-bold text-white" style="font-size: 1.5rem; letter-spacing: 0.5px;">Indicateurs Clés de Performance</h3>
                            <small class="opacity-75" style="color: #c8d9f0; font-size: 0.95rem;">Métriques de suivi en temps réel</small>
                        </div>
                    </div>
                    <div class="text-center text-md-end" style="color: #64c8ff;">
                        <i class="fas fa-sync-alt fa-lg me-2"></i>
                        <small style="font-weight: 500; color: #c8d9f0;">Actualisation automatique</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Cartes de résumé avec design professionnel -->
    <div class="row g-1 mb-5 stats-card-row">
        <!-- Nouveaux -->
        <div class="col-2">
            <div class="card h-100 border-0 shadow-lg" style="background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%); transition: all 0.3s ease; border-top: 4px solid #64c8ff;">
                <div class="card-body text-center p-4">
                    <div class="mb-3" style="height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-plus-circle" style="font-size: 2.5rem; color: #64c8ff;"></i>
                    </div>
                    <p class="card-text fw-bold mb-1" style="font-size: 2.2rem; color: white; letter-spacing: 1px;"><?php echo $stats['nouveau']; ?></p>
                    <h6 class="card-title mb-1 fw-bold text-white" style="font-size: 0.95rem; text-transform: uppercase; letter-spacing: 0.5px;">Nouveaux</h6>
                    <hr style="border-color: rgba(100, 200, 255, 0.3); margin: 0.75rem 0;">
                    <small style="color: #c8d9f0; font-weight: 500; font-size: 0.85rem;">Demandes reçues</small>
                </div>
            </div>
        </div>

        <!-- Ouverts -->
        <div class="col-2">
            <div class="card h-100 border-0 shadow-lg" style="background: linear-gradient(135deg, #4D6F8F 0%, #6C757D 100%); transition: all 0.3s ease; border-top: 4px solid #17a2b8;">
                <div class="card-body text-center p-4">
                    <div class="mb-3" style="height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-folder-open" style="font-size: 2.5rem; color: #17a2b8;"></i>
                    </div>
                    <p class="card-text fw-bold mb-1" style="font-size: 2.2rem; color: white; letter-spacing: 1px;"><?php echo $stats['ouvert']; ?></p>
                    <h6 class="card-title mb-1 fw-bold text-white" style="font-size: 0.95rem; text-transform: uppercase; letter-spacing: 0.5px;">Ouverts</h6>
                    <hr style="border-color: rgba(23, 162, 184, 0.3); margin: 0.75rem 0;">
                    <small style="color: #e0f4f7; font-weight: 500; font-size: 0.85rem;">À traiter</small>
                </div>
            </div>
        </div>

        <!-- En cours -->
        <div class="col-2">
            <div class="card h-100 border-0 shadow-lg" style="background: linear-gradient(135deg, #2E8B57 0%, #38f9d7 100%); transition: all 0.3s ease; border-top: 4px solid #ffc107;">
                <div class="card-body text-center p-4">
                    <div class="mb-3" style="height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-cogs" style="font-size: 2.5rem; color: white;"></i>
                    </div>
                    <p class="card-text fw-bold mb-1" style="font-size: 2.2rem; color: white; letter-spacing: 1px;"><?php echo $stats['en_cours']; ?></p>
                    <h6 class="card-title mb-1 fw-bold text-white" style="font-size: 0.95rem; text-transform: uppercase; letter-spacing: 0.5px;">En cours</h6>
                    <hr style="border-color: rgba(255, 193, 7, 0.3); margin: 0.75rem 0;">
                    <small style="color: white; font-weight: 500; font-size: 0.85rem;">En traitement</small>
                </div>
            </div>
        </div>

        <!-- En attente -->
        <div class="col-2">
            <div class="card h-100 border-0 shadow-lg" style="background: linear-gradient(135deg, #6C757D 0%, #495057 100%); transition: all 0.3s ease; border-top: 4px solid #fd7e14;">
                <div class="card-body text-center p-4">
                    <div class="mb-3" style="height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-clock" style="font-size: 2.5rem; color: #fd7e14;"></i>
                    </div>
                    <p class="card-text fw-bold mb-1" style="font-size: 2.2rem; color: white; letter-spacing: 1px;"><?php echo $stats['en_attente']; ?></p>
                    <h6 class="card-title mb-1 fw-bold text-white" style="font-size: 0.95rem; text-transform: uppercase; letter-spacing: 0.5px;">En attente</h6>
                    <hr style="border-color: rgba(253, 126, 20, 0.3); margin: 0.75rem 0;">
                    <small style="color: #ffe9d9; font-weight: 500; font-size: 0.85rem;">Suspendus</small>
                </div>
            </div>
        </div>

        <!-- Résolus -->
        <div class="col-2">
            <div class="card h-100 border-0 shadow-lg" style="background: linear-gradient(135deg, #2E8B57 0%, #28a745 100%); transition: all 0.3s ease; border-top: 4px solid #28a745;">
                <div class="card-body text-center p-4">
                    <div class="mb-3" style="height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-check-circle" style="font-size: 2.5rem; color: white;"></i>
                    </div>
                    <p class="card-text fw-bold mb-1" style="font-size: 2.2rem; color: white; letter-spacing: 1px;"><?php echo $stats['resolu']; ?></p>
                    <h6 class="card-title mb-1 fw-bold text-white" style="font-size: 0.95rem; text-transform: uppercase; letter-spacing: 0.5px;">Résolus</h6>
                    <hr style="border-color: rgba(40, 167, 69, 0.3); margin: 0.75rem 0;">
                    <small style="color: #d4edda; font-weight: 500; font-size: 0.85rem;">Terminés</small>
                </div>
            </div>
        </div>

        <!-- Fermés -->
        <div class="col-2">
            <div class="card h-100 border-0 shadow-lg" style="background: linear-gradient(135deg, #003366 0%, #212529 100%); transition: all 0.3s ease; border-top: 4px solid #6c757d;">
                <div class="card-body text-center p-4">
                    <div class="mb-3" style="height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-archive" style="font-size: 2.5rem; color: #6c757d;"></i>
                    </div>
                    <p class="card-text fw-bold mb-1" style="font-size: 2.2rem; color: white; letter-spacing: 1px;"><?php echo $stats['ferme']; ?></p>
                    <h6 class="card-title mb-1 fw-bold text-white" style="font-size: 0.95rem; text-transform: uppercase; letter-spacing: 0.5px;">Fermés</h6>
                    <hr style="border-color: rgba(108, 117, 125, 0.3); margin: 0.75rem 0;">
                    <small style="color: #d9d9d9; font-weight: 500; font-size: 0.85rem;">Archivés</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Cartes métriques complémentaires -->
    <div class="row g-3 mb-5 metrics-row">
        <!-- Temps Moyen de Résolution -->
        <div class="col-lg-6 col-md-12">
            <div class="card h-100 border-0 shadow-lg" style="background: linear-gradient(135deg, #4D6F8F 0%, #6f42c1 100%); border-top: 4px solid #64c8ff;">
                <div class="card-body p-4">
                    <div class="row align-items-center">
                        <div class="col-auto">
                            <div style="width: 70px; height: 70px; background: rgba(100, 200, 255, 0.2); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-hourglass-end" style="font-size: 2rem; color: #64c8ff;"></i>
                            </div>
                        </div>
                        <div class="col">
                            <h6 class="fw-bold text-white mb-1" style="font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.5px;">Temps Moyen de Résolution</h6>
                            <p class="mb-2" style="font-size: 2rem; color: #64c8ff; font-weight: bold; letter-spacing: 1px;"><?php echo format_seconds_for_dashboard($avg_resolution_time_seconds); ?></p>
                            <small style="color: #c8d9f0; font-weight: 500;">Demandes résolues / fermées</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total des Demandes -->
        <div class="col-lg-6 col-md-12">
            <div class="card h-100 border-0 shadow-lg" style="background: linear-gradient(135deg, #003366 0%, #2E8B57 100%); border-top: 4px solid #28a745;">
                <div class="card-body p-4">
                    <div class="row align-items-center">
                        <div class="col-auto">
                            <div style="width: 70px; height: 70px; background: rgba(40, 167, 69, 0.2); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-chart-bar" style="font-size: 2rem; color: #28a745;"></i>
                            </div>
                        </div>
                        <div class="col">
                            <h6 class="fw-bold text-white mb-1" style="font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.5px;">Total des Demandes</h6>
                            <p class="mb-2" style="font-size: 2rem; color: #28a745; font-weight: bold; letter-spacing: 1px;"><?php echo $stats['total']; ?></p>
                            <small style="color: #d4edda; font-weight: 500;">Depuis le lancement de la plateforme</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Analyses et Visualisations -->
    <div class="row mb-4">
        <div class="col-12">
            <h3 class="h5 mb-3 text-primary border-bottom pb-2">
                <i class="fas fa-chart-pie me-2"></i>Analyses et Visualisations
            </h3>
        </div>
    </div>

    <!-- Graphiques -->
    <div class="row g-4 mb-5">
        <div class="col-lg-4 col-md-6 col-12">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0">
                        <i class="fas fa-chart-pie me-2"></i>Répartition par Statut
                    </h6>
                </div>
                <div class="card-body">
                    <canvas id="statusChart" height="250"></canvas>
                </div>
                <div class="card-footer bg-light">
                    <small class="text-muted">État actuel des demandes</small>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6 col-12">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-header bg-success text-white">
                    <h6 class="mb-0">
                        <i class="fas fa-exclamation-triangle me-2"></i>Répartition par Priorité
                    </h6>
                </div>
                <div class="card-body">
                    <canvas id="priorityChart" height="250"></canvas>
                </div>
                <div class="card-footer bg-light">
                    <small class="text-muted">Niveau d'urgence des demandes</small>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6 col-12">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0">
                        <i class="fas fa-tag me-2"></i>Répartition par Type
                    </h6>
                </div>
                <div class="card-body">
                    <canvas id="typeChart" height="250"></canvas>
                </div>
                <div class="card-footer bg-light">
                    <small class="text-muted">Catégorisation des demandes</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Liste des tickets -->
    <div class="card border-0 shadow-lg">
        <div class="card-header bg-gradient-primary text-white border-0" style="background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%); padding: 2rem 1.5rem;">
            <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between">
                <div class="mb-3 mb-md-0">
                    <i class="fas fa-list-ul fa-lg me-3" style="color: #64c8ff;"></i>
                    <div>
                        <h5 class="mb-0 fw-bold" style="font-size: 1.2rem; letter-spacing: 0.5px;">Gestion des Demandes</h5>
                        <small class="opacity-75" style="font-size: 0.9rem;">Suivi et traitement des demandes utilisateurs</small>
                    </div>
                </div>
                <div class="text-start text-md-end">
                    <div class="h4 mb-0 fw-bold" style="color: #64c8ff;"><?php echo $total_tickets; ?></div>
                    <small class="opacity-75" style="font-size: 0.9rem;">Total demandes</small>
                </div>
            </div>
        </div>
        <div class="card-body">
            <form action="" method="get" class="row g-3 align-items-end mb-4 p-4 bg-light rounded-3 shadow-sm">
                <!-- Bouton Exporter -->
                <div class="col-md-2">
                    <a href="<?php echo 'export_tickets_excel.php?' . htmlspecialchars($query_params); ?>" target="_blank" class="btn w-100 btn-success rounded-pill fw-bold">
                        <i class="fas fa-file-excel me-1"></i>Exporter
                    </a>
                </div>

                <!-- Recherche -->
                <div class="col-md-3">
                    <label for="search" class="form-label fw-semibold text-primary">
                        <i class="fas fa-search me-1"></i>Recherche
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-primary text-white">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="text" id="search" name="search" class="form-control"
                               placeholder="Par titre, description..." value="<?php echo htmlspecialchars($search_term); ?>">
                    </div>
                </div>

                <!-- Statut -->
                <div class="col-md-2">
                    <label for="status" class="form-label fw-semibold text-primary">
                        <i class="fas fa-info-circle me-1"></i>Statut
                    </label>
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

                <!-- Dates -->
                <div class="col-md-2">
                    <label for="start_date" class="form-label fw-semibold text-primary">
                        <i class="fas fa-calendar-alt me-1"></i>Date début
                    </label>
                    <input type="date" id="start_date" name="start_date" class="form-control"
                           value="<?php echo htmlspecialchars($start_date); ?>">
                </div>

                <div class="col-md-2">
                    <label for="end_date" class="form-label fw-semibold text-primary">
                        <i class="fas fa-calendar-alt me-1"></i>Date fin
                    </label>
                    <input type="date" id="end_date" name="end_date" class="form-control"
                           value="<?php echo htmlspecialchars($end_date); ?>">
                </div>

                <!-- Bouton Filtrer -->
                <div class="col-md-1 d-grid">
                    <button type="submit" class="btn btn-primary rounded-pill fw-bold">
                        <i class="fas fa-filter me-1"></i>Filtrer
                    </button>
                </div>
            </form>

            <!-- Filtres avancés (collapse) -->
            <div class="mb-3">
                <button class="btn btn-outline-primary btn-sm rounded-pill" type="button" data-bs-toggle="collapse" data-bs-target="#advancedFilters" aria-expanded="false">
                    <i class="fas fa-sliders-h me-1"></i>Filtres avancés
                </button>
            </div>

            <div class="collapse" id="advancedFilters">
                <div class="card card-body bg-light mb-4">
                    <form action="" method="get" class="row g-3">
                        <!-- Copier les valeurs actuelles pour les champs cachés -->
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_term); ?>">
                        <input type="hidden" name="status" value="<?php echo htmlspecialchars($status_filter); ?>">
                        <input type="hidden" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>">
                        <input type="hidden" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>">

                        <div class="col-md-2">
                            <label class="form-label fw-semibold text-primary">
                                <i class="fas fa-cogs me-1"></i>Service
                            </label>
                            <select name="service_id" class="form-select">
                                <option value="">Tous</option>
                                <?php while($s = mysqli_fetch_assoc($services)): ?>
                                    <option value="<?= $s['id'] ?>" <?php if($service_filter == $s['id']) echo 'selected'; ?>><?= htmlspecialchars($s['name']) ?></option>
                                <?php endwhile; mysqli_data_seek($services, 0); ?>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label fw-semibold text-primary">
                                <i class="fas fa-globe me-1"></i>Pays
                            </label>
                            <select name="country_id" class="form-select">
                                <option value="">Tous</option>
                                <?php while($c = mysqli_fetch_assoc($countries)): ?>
                                    <option value="<?= $c['id'] ?>" <?php if($country_filter == $c['id']) echo 'selected'; ?>><?= htmlspecialchars($c['name']) ?></option>
                                <?php endwhile; mysqli_data_seek($countries, 0); ?>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label fw-semibold text-primary">
                                <i class="fas fa-building me-1"></i>Direction
                            </label>
                            <select name="direction_id" class="form-select">
                                <option value="">Toutes</option>
                                <?php while($d = mysqli_fetch_assoc($directions)): ?>
                                    <option value="<?= $d['id'] ?>" <?php if($direction_filter == $d['id']) echo 'selected'; ?>><?= htmlspecialchars($d['name']) ?></option>
                                <?php endwhile; mysqli_data_seek($directions, 0); ?>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label fw-semibold text-primary">
                                <i class="fas fa-tag me-1"></i>Type
                            </label>
                            <select name="type_id" class="form-select">
                                <option value="">Tous</option>
                                <?php while($tt = mysqli_fetch_assoc($ticket_types)): ?>
                                    <option value="<?= $tt['id'] ?>" <?= $type_filter == $tt['id'] ? 'selected' : '' ?>><?= htmlspecialchars($tt['name']) ?></option>
                                <?php endwhile; mysqli_data_seek($ticket_types, 0); ?>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label fw-semibold text-primary">
                                <i class="fas fa-user me-1"></i>Utilisateur
                            </label>
                            <select name="user_id" class="form-select">
                                <option value="">Tous</option>
                                <?php while($u = mysqli_fetch_assoc($users)): ?>
                                    <option value="<?= $u['id'] ?>" <?= $user_filter == $u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['username']) ?></option>
                                <?php endwhile; mysqli_data_seek($users, 0); ?>
                            </select>
                        </div>

                        <div class="col-md-2 d-grid">
                            <button type="submit" class="btn btn-primary rounded-pill fw-bold">
                                <i class="fas fa-search me-1"></i>Appliquer
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="table-responsive-wrapper">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle shadow-sm table-sm" style="border-radius: 10px; overflow: hidden; min-width: 1200px;">
                        <thead class="table-dark">
                            <tr>
                                <th><i class="fas fa-hourglass-end me-1"></i>Délai</th>
                                <th><i class="fas fa-hashtag me-1"></i>ID</th>
                                <th><i class="fas fa-file-alt me-1"></i>Titre</th>
                                <th><i class="fas fa-info-circle me-1"></i>Statut</th>
                                <th><i class="fas fa-exclamation-triangle me-1"></i>Prio</th>
                                <th><i class="fas fa-cogs me-1"></i>Service</th>
                                <th><i class="fas fa-tag me-1"></i>Type</th>
                                <th><i class="fas fa-globe me-1"></i>Pays</th>
                                <th><i class="fas fa-user me-1"></i>Demandeur</th>
                                <th><i class="fas fa-user-tie me-1"></i>Responsable</th>
                                <th><i class="fas fa-calendar-alt me-1"></i>Date</th>
                                <th><i class="fas fa-cogs me-1"></i>Actions</th>
                            </tr>
                        </thead>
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
                                <td>Demande #<?php echo $ticket['id']; ?></td>
                                <td>
                                    <?php if ($ticket['unread_count'] > 0): ?>
                                        <span class="text-success me-2" title="Nouveau commentaire non lu"><i class="fas fa-circle fa-xs"></i></span>
                                    <?php endif; ?>
                                    <?= htmlspecialchars($ticket['title']) ?>
                                </td>
                                <td><span class="badge bg-<?php echo get_status_class($ticket['status']); ?>"><?php echo htmlspecialchars($ticket['status']); ?></span></td>
                                <td><span class="badge bg-<?php echo get_priority_class($ticket['priority']); ?>"><?php echo htmlspecialchars($ticket['priority']); ?></span></td>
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
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="view_ticket.php?id=<?php echo $ticket['id']; ?>" class="btn btn-sm btn-outline-primary rounded-pill fw-semibold" title="Consulter la demande">
                                            <i class="fas fa-eye me-1"></i><span class="small-text">Consulter</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="12" class="text-center">Aucune demande trouvée.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>

            <?php if ($total_pages > 1): ?>
            <nav><ul class="pagination justify-content-center">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php if($i == $current_page) echo 'active'; ?>"><a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search_term); ?>&status=<?php echo urlencode($status_filter); ?>&start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>"><?php echo $i; ?></a></li>
                <?php endfor; ?>
            </ul></nav>
            <?php endif; ?>
        </div>
        <div class="card-footer border-0" style="background: linear-gradient(135deg, #f8f9fa 0%, #ecf0f1 100%); padding: 1rem;">
            <div class="row align-items-center g-2">
                <div class="col-md-8">
                    <div class="d-flex align-items-center" style="background: rgba(3, 51, 102, 0.08); padding: 0.6rem 0.9rem; border-left: 3px solid #003366; border-radius: 6px;">
                        <i class="fas fa-filter me-2" style="color: #003366; font-size: 1rem;"></i>
                        <small style="color: #2c3e50; font-weight: 500; letter-spacing: 0.3px; font-size: 0.85rem;">
                            Utilisez les filtres pour affiner votre recherche. Les demandes peuvent être triées par statut, priorité et service.
                        </small>
                    </div>
                </div>
                <div class="col-md-4 text-start text-md-end">
                    <div style="color: #7f8c8d; font-size: 0.8rem;">
                        <i class="fas fa-sync-alt me-1" style="color: #003366;"></i>
                        <span style="font-weight: 500;">Mise à jour:</span> <?php echo date('d/m/Y \à H:i'); ?>
                    </div>
                </div>
            </div>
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

document.addEventListener('DOMContentLoaded', function() {
    // Attendre que Chart.js soit chargé
    if (typeof Chart === 'undefined') {
        console.error('Chart.js n\'est pas chargé');
        return;
    }

    // Graphique des statuts
    const statusCtx = document.getElementById('statusChart');
    if (statusCtx) {
        new Chart(statusCtx.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{
                    label: 'Demandes par Statut',
                    data: statusData,
                    backgroundColor: ['#0d6efd', '#0dcaf0', '#ffc107', '#6c757d', '#dc3545', '#212529'],
                    hoverOffset: 4
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }

    // Graphique des priorités
    const priorityCtx = document.getElementById('priorityChart');
    if (priorityCtx) {
        new Chart(priorityCtx.getContext('2d'), {
            type: 'bar',
            data: {
                labels: priorityLabels,
                datasets: [{
                    label: 'Demandes par Priorité',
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
    }

    // Graphique des types de demandes
    const typeCtx = document.getElementById('typeChart');
    if (typeCtx) {
        new Chart(typeCtx.getContext('2d'), {
            type: 'pie',
            data: {
                labels: typeLabels,
                datasets: [{
                    label: 'Demandes par Type',
                    data: typeData,
                    backgroundColor: ['#20c997', '#fd7e14', '#0dcaf0', '#6f42c1', '#ffc107', '#dc3545', '#dc3545', '#6610f2'],
                    hoverOffset: 4
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }

    // ========================================
    // OPTIMISATIONS TABLEAU MOBILE
    // ========================================

    // 1. LAZY LOADING - Charger les lignes si > 20 lignes
    function initTableLazyLoading() {
        const tableRows = document.querySelectorAll('.table tbody tr');
        const THRESHOLD = 20;
        
        if (tableRows.length > THRESHOLD) {
            // Masquer les lignes au-delà du seuil
            tableRows.forEach((row, index) => {
                if (index >= THRESHOLD) {
                    row.style.display = 'none';
                    row.classList.add('table-lazy-loading');
                }
            });

            // Observer pour charger à l'approche
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.display = '';
                        observer.unobserve(entry.target);
                    }
                });
            });

            // Observer les dernières lignes
            tableRows.slice(-5).forEach(row => {
                observer.observe(row);
            });
        }
    }

    // 2. TOOLTIPS - Initialiser les tooltips Bootstrap
    function initTableTooltips() {
        // Ajouter les data-bs-toggle="tooltip" aux cellules tronquées
        const tableCells = document.querySelectorAll('.table tbody td');
        
        tableCells.forEach(cell => {
            // Vérifier si le texte est tronqué
            if (cell.scrollWidth > cell.clientWidth) {
                const title = cell.textContent.trim();
                cell.setAttribute('data-bs-toggle', 'tooltip');
                cell.setAttribute('data-bs-placement', 'top');
                cell.setAttribute('data-bs-title', title);
                
                // Initialiser le tooltip Bootstrap
                if (typeof bootstrap !== 'undefined') {
                    new bootstrap.Tooltip(cell);
                }
            }
        });
    }

    // 3. ÉVÉNEMENTS TABLE-RESPONSIVE - Ajouter classe au scroll
    function initTableScrollIndicator() {
        const tableResponsive = document.querySelector('.table-responsive');
        if (!tableResponsive) return;

        // Ajouter classe quand on scrolle
        tableResponsive.addEventListener('scroll', function() {
            if (this.scrollLeft > 0) {
                this.classList.add('is-scrolled');
            } else {
                this.classList.remove('is-scrolled');
            }
        });

        // Vérifier si on peut scroller
        if (tableResponsive.scrollWidth > tableResponsive.clientWidth) {
            tableResponsive.style.overflowX = 'auto';
        }
    }

    // 4. ANIMATION - Auto-scroll démo
    function initAutoScrollDemo() {
        const tableResponsive = document.querySelector('.table-responsive');
        if (!tableResponsive || window.innerWidth >= 992) return;

        // Attendre 2 secondes, puis scroller
        setTimeout(() => {
            // Scroll smooth à droite
            tableResponsive.scrollLeft = 100;
            
            // Revenir après 2 secondes
            setTimeout(() => {
                tableResponsive.scrollLeft = 0;
            }, 2000);
        }, 2000);
    }

    // 5. CURSEUR GRAB - Ajouter drag pour desktop
    function initDragScroll() {
        const tableResponsive = document.querySelector('.table-responsive');
        if (!tableResponsive || window.innerWidth < 992) return;

        let isDown = false;
        let startX;
        let scrollLeft;

        tableResponsive.addEventListener('mousedown', (e) => {
            isDown = true;
            tableResponsive.style.cursor = 'grabbing';
            startX = e.pageX - tableResponsive.offsetLeft;
            scrollLeft = tableResponsive.scrollLeft;
        });

        tableResponsive.addEventListener('mouseleave', () => {
            isDown = false;
            tableResponsive.style.cursor = 'grab';
        });

        tableResponsive.addEventListener('mouseup', () => {
            isDown = false;
            tableResponsive.style.cursor = 'grab';
        });

        tableResponsive.addEventListener('mousemove', (e) => {
            if (!isDown) return;
            e.preventDefault();
            const x = e.pageX - tableResponsive.offsetLeft;
            const walk = (x - startX) * 1;
            tableResponsive.scrollLeft = scrollLeft - walk;
        });
    }

    // Initialiser tous les optimisations
    initTableLazyLoading();
    initTableTooltips();
    initTableScrollIndicator();
    initAutoScrollDemo();
    initDragScroll();

    // Réinitialiser les tooltips quand les lignes sont chargées
    setTimeout(() => {
        initTableTooltips();
    }, 1000);
});
</script>

<?php
include '../includes/footer.php'; 
?>
