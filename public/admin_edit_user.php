<?php
require_once '../includes/session.php'; // Contient session_start() et les fonctions CSRF

// Vérifier si l'utilisateur est connecté et est un admin
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION['role'] !== 'admin'){
    header("location: index.php");
    exit;
}

require_once "../config/database.php";

$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if($user_id === 0) {
    header("location: admin_manage_users.php");
    exit;
}

// Récupérer les informations de l'utilisateur
$sql = "SELECT username, email, role, service_id, country_id FROM users WHERE id = ?";
if($stmt = mysqli_prepare($link, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if(mysqli_num_rows($result) == 1){
        $user = mysqli_fetch_assoc($result);
    } else {
        header("location: admin_manage_users.php");
        exit;
    }
    mysqli_stmt_close($stmt);
} else {
    die('Erreur de préparation de la requête.');
}

// Récupérer les services pour le dropdown
$services = [];
$sql_services = "SELECT id, name FROM services ORDER BY name";
if($result_services = mysqli_query($link, $sql_services)){
    while($row = mysqli_fetch_assoc($result_services)){
        $services[] = $row;
    }
}

// Récupérer les pays pour le dropdown
$countries = [];
$sql_countries = "SELECT id, name FROM countries ORDER BY name";
if($result_countries = mysqli_query($link, $sql_countries)){
    while($row = mysqli_fetch_assoc($result_countries)){
        $countries[] = $row;
    }
}

// Traitement du formulaire de mise à jour
if($_SERVER["REQUEST_METHOD"] == "POST"){
    // Vérifier le jeton CSRF
    if(!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])){
        die('Erreur de sécurité CSRF !');
    }
    $new_role = $_POST['role'];
    $new_service_id = !empty($_POST['service_id']) ? (int)$_POST['service_id'] : NULL;
    $new_country_id = !empty($_POST['country_id']) ? (int)$_POST['country_id'] : NULL;

    // Un agent doit être assigné à un service
    if($new_role == 'agent' && is_null($new_service_id)){
        // Gérer l'erreur ici, pour l'instant on redirige simplement
    } else {
        $sql_update = "UPDATE users SET role = ?, service_id = ?, country_id = ? WHERE id = ?";
        if($stmt_update = mysqli_prepare($link, $sql_update)){
            mysqli_stmt_bind_param($stmt_update, "siii", $new_role, $new_service_id, $new_country_id, $user_id);
            if(mysqli_stmt_execute($stmt_update)){
                header("location: admin_manage_users.php?update_success=true");
                exit;
            }
            mysqli_stmt_close($stmt_update);
        }
    }
}

include '../includes/header.php';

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
    .edit-container {
        padding: 30px 0;
        background: linear-gradient(135deg, #f5f7fa 0%, #f0f2f5 100%);
        min-height: calc(100vh - 100px);
    }

    .edit-header {
        background: white;
        border-radius: 12px;
        padding: 25px;
        margin-bottom: 25px;
        box-shadow: 0 2px 12px rgba(0, 51, 102, 0.08);
        border-left: 5px solid #003366;
    }

    .edit-header h2 {
        color: #003366;
        font-weight: 700;
        margin-bottom: 10px;
    }

    .edit-header p {
        color: #666;
        margin: 0;
    }

    .edit-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(0, 51, 102, 0.08);
        margin-bottom: 25px;
        overflow: hidden;
        border: 1px solid rgba(0, 51, 102, 0.05);
    }

    .edit-card .card-header {
        background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%);
        color: white;
        padding: 18px 20px;
        border: none;
    }

    .edit-card .card-header h5 {
        margin: 0;
        font-weight: 600;
        display: flex;
        align-items: center;
    }

    .edit-card .card-body {
        padding: 25px;
    }

    .form-label {
        color: #333;
        font-weight: 600;
        margin-bottom: 10px;
    }

    .form-control,
    .form-select {
        border: 2px solid #e9ecef;
        border-radius: 8px;
        padding: 12px 14px;
        transition: all 0.3s ease;
        font-size: 0.95rem;
    }

    .form-control:focus,
    .form-select:focus {
        border-color: #003366;
        box-shadow: 0 0 0 3px rgba(0, 51, 102, 0.1);
        background-color: white;
    }

    .form-control:disabled {
        background-color: #f9f9f9;
        cursor: not-allowed;
    }

    .form-text {
        font-size: 0.85rem;
        color: #999;
        margin-top: 5px;
    }

    .btn-primary {
        background: linear-gradient(135deg, #059669 0%, #047857 100%);
        border: none;
        padding: 12px 24px;
        font-weight: 600;
        transition: all 0.3s ease;
        width: 100%;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(5, 150, 105, 0.25);
    }

    .btn-cancel {
        background: white;
        color: #003366;
        border: 2px solid #003366;
        padding: 12px 24px;
        font-weight: 600;
        transition: all 0.3s ease;
        width: 100%;
    }

    .btn-cancel:hover {
        background: #003366;
        color: white;
    }

    .user-info-box {
        background: linear-gradient(135deg, #f0f2f5 0%, #e9ecef 100%);
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 20px;
    }

    .user-info-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 0;
    }

    .user-info-label {
        color: #666;
        font-weight: 600;
    }

    .user-info-value {
        color: #333;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .badge {
        padding: 6px 12px;
        border-radius: 6px;
        font-weight: 600;
        font-size: 0.75rem;
    }

    .button-group {
        display: flex;
        gap: 12px;
        margin-top: 30px;
    }

    .button-group .btn {
        flex: 1;
    }

    @media (max-width: 768px) {
        .edit-container {
            padding: 15px;
        }

        .edit-header {
            padding: 15px;
        }

        .edit-card .card-body {
            padding: 15px;
        }

        .button-group {
            flex-direction: column;
        }
    }
</style>

<div class="edit-container">
    <div class="container">
        <!-- Page Header -->
        <div class="edit-header">
            <h2>
                <i class="fas fa-user-edit me-2"></i>Modifier Utilisateur
            </h2>
            <p><?php echo htmlspecialchars($user['username']); ?></p>
            <nav aria-label="breadcrumb" style="margin-top: 12px;">
                <ol class="breadcrumb" style="background: transparent; padding: 0; margin: 0;">
                    <li class="breadcrumb-item"><a href="admin_manage_users.php">Utilisateurs</a></li>
                    <li class="breadcrumb-item active">Édition</li>
                </ol>
            </nav>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <!-- User Information Card -->
                <div class="edit-card">
                    <div class="card-header">
                        <h5><i class="fas fa-id-card me-2"></i>Informations Utilisateur</h5>
                    </div>
                    <div class="card-body">
                        <div class="user-info-box">
                            <div class="user-info-row">
                                <span class="user-info-label">Nom d'utilisateur</span>
                                <span class="user-info-value">
                                    <i class="fas fa-user"></i>
                                    <?= htmlspecialchars($user['username']) ?>
                                </span>
                            </div>
                            <div class="user-info-row">
                                <span class="user-info-label">Email</span>
                                <span class="user-info-value">
                                    <i class="fas fa-envelope"></i>
                                    <?= htmlspecialchars($user['email']) ?>
                                </span>
                            </div>
                        </div>

                        <form action="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>" method="post">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                            <div class="mb-4">
                                <label for="role" class="form-label">Rôle <span class="text-danger">*</span></label>
                                <select name="role" id="role" class="form-select" required>
                                    <option value="client" <?php if($user['role'] == 'client') echo 'selected'; ?>>Client</option>
                                    <option value="agent" <?php if($user['role'] == 'agent') echo 'selected'; ?>>Agent</option>
                                    <option value="admin" <?php if($user['role'] == 'admin') echo 'selected'; ?>>Admin</option>
                                </select>
                                <small class="form-text">Définit les droits d'accès de l'utilisateur</small>
                            </div>

                            <div class="mb-4">
                                <label for="service_id" class="form-label">Service (si agent)</label>
                                <select name="service_id" id="service_id" class="form-select">
                                    <option value="">-- Aucun --</option>
                                    <?php foreach($services as $service): ?>
                                        <option value="<?php echo $service['id']; ?>" <?php if($user['service_id'] == $service['id']) echo 'selected'; ?>>
                                            <?php echo htmlspecialchars($service['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text">
                                    <i class="fas fa-info-circle me-1"></i>Un agent doit être associé à un service pour gérer les demandes correspondantes.
                                </small>
                            </div>

                            <div class="mb-4">
                                <label for="country_id" class="form-label">Pays</label>
                                <select name="country_id" id="country_id" class="form-select">
                                    <option value="">-- Non spécifié --</option>
                                    <?php foreach($countries as $country): ?>
                                        <option value="<?php echo $country['id']; ?>" <?php if($user['country_id'] == $country['id']) echo 'selected'; ?>>
                                            <?php echo htmlspecialchars($country['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text">
                                    <i class="fas fa-info-circle me-1"></i>Le pays de l'utilisateur, utilisé pour filtrer les tickets pour les agents.
                                </small>
                            </div>

                            <div class="button-group">
                                <a href="admin_manage_users.php" class="btn btn-danger">
                                    <i class="fas fa-times me-2"></i>Annuler
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Enregistrer
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Sidebar Info -->
            <div class="col-lg-4">
                <div class="edit-card">
                    <div class="card-header">
                        <h5><i class="fas fa-info-circle me-2"></i>Résumé</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <small class="text-muted d-block mb-2">Rôle Actuel</small>
                            <span class="badge bg-<?= getRoleBadgeColor($user['role']) ?>">
                                <?= htmlspecialchars(ucfirst($user['role'])) ?>
                            </span>
                        </div>

                        <hr>

                        <div class="mb-3">
                            <small class="text-muted d-block mb-2">Service</small>
                            <p style="margin: 0; color: #333;">
                                <?php 
                                if($user['service_id']) {
                                    foreach($services as $svc) {
                                        if($svc['id'] == $user['service_id']) {
                                            echo htmlspecialchars($svc['name']);
                                            break;
                                        }
                                    }
                                } else {
                                    echo '<em style="color: #999;">Aucun service</em>';
                                }
                                ?>
                            </p>
                        </div>

                        <hr>

                        <div>
                            <small class="text-muted d-block mb-2">Pays</small>
                            <p style="margin: 0; color: #333;">
                                <?php 
                                if($user['country_id']) {
                                    foreach($countries as $ctry) {
                                        if($ctry['id'] == $user['country_id']) {
                                            echo htmlspecialchars($ctry['name']);
                                            break;
                                        }
                                    }
                                } else {
                                    echo '<em style="color: #999;">Non spécifié</em>';
                                }
                                ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// mysqli_close($link); // Géré par le footer
include '../includes/footer.php';
?>
