<?php

// Initialiser la session
session_start();

// Vérifier si l'utilisateur est connecté et est un admin
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION['role'] !== 'admin'){
    header("location: index.php");
    exit;
}

require_once "../config/database.php";
include '../includes/header.php';

// --- Gestion de la recherche ---
$search_term = trim($_GET['search'] ?? '');

// --- Gestion du tri ---
$sort_options = ['username_asc', 'username_desc', 'email_asc', 'email_desc', 'role_asc', 'role_desc'];
$sort = $_GET['sort'] ?? 'username_asc';
if (!in_array($sort, $sort_options)) {
    $sort = 'username_asc';
}

$order_by_map = [
    'username_asc' => 'u.username ASC',
    'username_desc' => 'u.username DESC',
    'email_asc' => 'u.email ASC',
    'email_desc' => 'u.email DESC',
    'role_asc' => 'u.role ASC, u.username ASC',
    'role_desc' => 'u.role DESC, u.username ASC'
];
$order_by_clause = $order_by_map[$sort];

// --- Construction de la requête ---
$sql = "SELECT u.id, u.username, u.email, u.role, s.name as service_name, c.name as country_name
        FROM users u 
        LEFT JOIN services s ON u.service_id = s.id 
        LEFT JOIN countries c ON u.country_id = c.id";

$params = [];
$types = '';

if (!empty($search_term)) {
    $sql .= " WHERE (u.username LIKE ? OR u.email LIKE ?)";
    $search_like = "%{$search_term}%";
    $params[] = $search_like;
    $params[] = $search_like;
    $types .= 'ss';
}

$sql .= " ORDER BY $order_by_clause";

// --- Exécution de la requête ---
$users = [];
$stmt = mysqli_prepare($link, $sql);

if ($stmt) {
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)){
        $users[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// Get role badge color
function getRoleBadgeColor($role) {
    switch($role) {
        case 'admin': return 'danger';
        case 'agent': return 'primary';
        case 'client': return 'info';
        default: return 'secondary';
    }
}

?>

<style>
    .admin-container {
        padding: 30px 0;
        background: linear-gradient(135deg, #f5f7fa 0%, #f0f2f5 100%);
        min-height: calc(100vh - 100px);
    }

    .admin-header {
        background: white;
        border-radius: 12px;
        padding: 25px;
        margin-bottom: 25px;
        box-shadow: 0 2px 12px rgba(0, 51, 102, 0.08);
        border-left: 5px solid #003366;
    }

    .admin-header h2 {
        color: #003366;
        font-weight: 700;
        margin: 0;
    }

    .search-filter-bar {
        background: white;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 25px;
        box-shadow: 0 2px 12px rgba(0, 51, 102, 0.08);
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        align-items: center;
    }

    .form-control {
        border: 2px solid #e9ecef;
        border-radius: 8px;
        padding: 10px 14px;
        transition: all 0.3s ease;
    }

    .form-control:focus {
        border-color: #003366;
        box-shadow: 0 0 0 3px rgba(0, 51, 102, 0.1);
    }

    .btn-search {
        background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%);
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .btn-search:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 51, 102, 0.25);
    }

    .btn-sort {
        background: white;
        color: #003366;
        border: 2px solid #003366;
        padding: 10px 20px;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .btn-sort:hover {
        background: #003366;
        color: white;
    }

    .user-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 2px 12px rgba(0, 51, 102, 0.08);
        border: 1px solid rgba(0, 51, 102, 0.05);
        transition: all 0.3s ease;
        height: 100%;
    }

    .user-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 24px rgba(0, 51, 102, 0.12);
    }

    .user-avatar {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 1.2rem;
    }

    .user-header {
        display: flex;
        gap: 12px;
        align-items: flex-start;
        margin-bottom: 15px;
    }

    .user-info h5 {
        color: #003366;
        font-weight: 700;
        margin-bottom: 4px;
    }

    .user-info small {
        color: #999;
    }

    .user-details {
        font-size: 0.9rem;
        margin-bottom: 15px;
        padding: 12px 0;
        border-top: 1px solid #eee;
        border-bottom: 1px solid #eee;
    }

    .user-detail-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 8px;
    }

    .user-detail-row:last-child {
        margin-bottom: 0;
    }

    .user-detail-label {
        color: #666;
        font-weight: 600;
    }

    .user-detail-value {
        color: #333;
    }

    .badge {
        padding: 6px 10px;
        border-radius: 6px;
        font-weight: 600;
        font-size: 0.75rem;
    }

    .user-actions {
        display: flex;
        gap: 8px;
        padding-top: 15px;
    }

    .btn-edit, .btn-delete {
        flex: 1;
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 0.85rem;
        font-weight: 600;
        border: none;
        transition: all 0.3s ease;
        text-decoration: none;
        display: inline-block;
        text-align: center;
    }

    .btn-edit {
        background: #0066CC;
        color: white;
    }

    .btn-edit:hover {
        background: #0052A3;
        transform: translateY(-2px);
        color: white;
    }

    .btn-delete {
        background: #DC3545;
        color: white;
    }

    .btn-delete:hover {
        background: #C82333;
        transform: translateY(-2px);
        color: white;
    }

    .btn-delete:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .alert {
        border-radius: 8px;
        border: 2px solid;
        padding: 15px 20px;
    }

    .alert-success {
        background: #D4EDDA;
        border-color: #28A745;
        color: #155724;
    }

    .alert-danger {
        background: #FEE;
        border-color: #DC3545;
        color: #721C24;
    }

    .alert-info {
        background: #D1ECF1;
        border-color: #17A2B8;
        color: #0C5460;
    }

    .no-results {
        text-align: center;
        padding: 60px 20px;
    }

    .no-results i {
        font-size: 3rem;
        color: #ddd;
        margin-bottom: 20px;
        display: block;
    }

    .no-results p {
        color: #999;
        font-size: 1.1rem;
    }

    @media (max-width: 768px) {
        .admin-container {
            padding: 15px;
        }

        .admin-header {
            padding: 15px;
        }

        .search-filter-bar {
            padding: 15px;
            flex-direction: column;
        }

        .form-control {
            width: 100%;
        }

        .btn-search {
            width: 100%;
        }

        .btn-sort {
            width: 100%;
        }
    }
</style>

<div class="admin-container">
    <div class="container">
        <!-- Page Header -->
        <div class="admin-header">
            <h2>
                <i class="fas fa-users me-2"></i>
                Gestion des Utilisateurs
            </h2>
            <p style="color: #666; margin-top: 8px; margin-bottom: 0;">Gérez les utilisateurs du système</p>
        </div>

        <!-- Success/Error Messages -->
        <?php if(isset($_GET['update_success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>Utilisateur mis à jour avec succès.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if(isset($_GET['delete_success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>Utilisateur supprimé avec succès.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if(isset($_GET['delete_error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>Erreur lors de la suppression de l'utilisateur.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Search & Filter Bar -->
        <div class="search-filter-bar">
            <form action="admin_manage_users.php" method="get" style="display: flex; gap: 12px; flex: 1; flex-wrap: wrap; align-items: center;">
                <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">
                <input class="form-control" type="search" name="search" placeholder="Rechercher par nom ou email..." style="flex: 1; min-width: 200px;" value="<?php echo htmlspecialchars($search_term); ?>">
                <button class="btn btn-search" type="submit">
                    <i class="fas fa-search me-2"></i>Rechercher
                </button>
            </form>

            <div class="dropdown">
                <button class="btn btn-sort dropdown-toggle" type="button" id="sortDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-sort-amount-down me-2"></i>Trier
                </button>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="sortDropdown">
                    <?php
                    $sort_links = [
                        'Nom (A-Z)' => 'username_asc',
                        'Nom (Z-A)' => 'username_desc',
                        '---' => '',
                        'Email (A-Z)' => 'email_asc',
                        'Email (Z-A)' => 'email_desc',
                        '---- ' => '',
                        'Rôle (A-Z)' => 'role_asc',
                        'Rôle (Z-A)' => 'role_desc'
                    ];
                    foreach ($sort_links as $label => $value):
                        if (strpos($label, '---') === 0):
                            echo '<li><hr class="dropdown-divider"></li>';
                        else:
                            $url = "?sort={$value}&search=" . urlencode($search_term);
                            $active_class = ($sort === $value) ? 'active' : '';
                            echo "<li><a class=\"dropdown-item {$active_class}\" href=\"{$url}\">{$label}</a></li>";
                        endif;
                    endforeach;
                    ?>
                </ul>
            </div>
        </div>

        <!-- Users Grid -->
        <div class="row g-4">
            <?php if(!empty($users)): 
                foreach($users as $user): 
                    $is_self = ($user['id'] == $_SESSION['id']);
                    $role_color = getRoleBadgeColor($user['role']);
                    $avatar_initial = strtoupper(substr($user['username'], 0, 1));
            ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="user-card">
                        <!-- User Header -->
                        <div class="user-header">
                            <div class="user-avatar"><?= $avatar_initial ?></div>
                            <div class="user-info flex-grow-1">
                                <h5><?= htmlspecialchars($user['username']) ?></h5>
                                <small><?= htmlspecialchars($user['email']) ?></small>
                            </div>
                        </div>

                        <!-- User Details -->
                        <div class="user-details">
                            <div class="user-detail-row">
                                <span class="user-detail-label">Rôle</span>
                                <span class="badge bg-<?= $role_color ?>"><?= htmlspecialchars(ucfirst($user['role'])) ?></span>
                            </div>
                            <div class="user-detail-row">
                                <span class="user-detail-label">Service</span>
                                <span class="user-detail-value"><?= $user['service_name'] ? htmlspecialchars($user['service_name']) : '<em style="color: #ccc;">Aucun</em>' ?></span>
                            </div>
                            <div class="user-detail-row">
                                <span class="user-detail-label">Pays</span>
                                <span class="user-detail-value"><?= $user['country_name'] ? htmlspecialchars($user['country_name']) : '<em style="color: #ccc;">Aucun</em>' ?></span>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="user-actions">
                            <a href="admin_edit_user.php?id=<?= $user['id'] ?>" class="btn-edit">
                                <i class="fas fa-edit me-1"></i>Modifier
                            </a>
                            <?php if(!$is_self): ?>
                                <form action="admin_delete_user.php" method="post" style="flex: 1;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?');">
                                    <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                                    <button type="submit" class="btn-delete" style="width: 100%;">
                                        <i class="fas fa-trash me-1"></i>Supprimer
                                    </button>
                                </form>
                            <?php else: ?>
                                <div class="btn-delete" style="opacity: 0.5; cursor: not-allowed; width: 100%; text-align: center;">
                                    <i class="fas fa-lock me-1"></i>Vous
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php 
                endforeach; 
            else: 
            ?>
                <div class="col-12">
                    <div class="no-results">
                        <i class="fas fa-search"></i>
                        <p>
                            <?php if (!empty($search_term)): ?>
                                Aucun utilisateur trouvé pour "<strong><?= htmlspecialchars($search_term) ?></strong>"
                            <?php else: ?>
                                Aucun utilisateur trouvé
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
