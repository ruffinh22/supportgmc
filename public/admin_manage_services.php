<?php

require_once '../includes/session.php';

// Vérifier si l'utilisateur est connecté et est un admin
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION['role'] !== 'admin'){
    header("location: index.php");
    exit;
}

require_once "../config/database.php";
include '../includes/header.php';

// --- Récupérer tous les services ---
$sql = "SELECT id, name, created_at FROM services ORDER BY name";
$services = [];
if($result = mysqli_query($link, $sql)){
    while($row = mysqli_fetch_assoc($result)){
        $services[] = $row;
    }
}

$success_message = '';
$error_message = '';

if(isset($_GET['success'])){
    if($_GET['success'] == 'added') $success_message = 'Service ajouté avec succès.';
    if($_GET['success'] == 'deleted') $success_message = 'Service supprimé avec succès.';
}
if(isset($_GET['error'])){
    $error_message = 'Erreur lors de l\'opération.';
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

    .admin-header-action {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 15px;
        flex-wrap: wrap;
        gap: 12px;
    }

    .btn-add {
        background: linear-gradient(135deg, #059669 0%, #047857 100%);
        color: white;
        border: none;
        padding: 12px 24px;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-add:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(5, 150, 105, 0.25);
        color: white;
    }

    .service-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 2px 12px rgba(0, 51, 102, 0.08);
        border: 1px solid rgba(0, 51, 102, 0.05);
        transition: all 0.3s ease;
        height: 100%;
        display: flex;
        flex-direction: column;
    }

    .service-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 24px rgba(0, 51, 102, 0.12);
    }

    .service-card-header {
        display: flex;
        align-items: center;
        margin-bottom: 15px;
    }

    .service-icon {
        width: 50px;
        height: 50px;
        border-radius: 8px;
        background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        margin-right: 12px;
    }

    .service-card-title {
        color: #003366;
        font-weight: 700;
        margin-bottom: 8px;
        font-size: 1.1rem;
    }

    .service-card-date {
        color: #999;
        font-size: 0.85rem;
    }

    .service-card-actions {
        margin-top: auto;
        padding-top: 15px;
        border-top: 1px solid #eee;
    }

    .btn-delete {
        background: #DC3545;
        color: white;
        border: none;
        padding: 10px 16px;
        border-radius: 6px;
        font-weight: 600;
        transition: all 0.3s ease;
        width: 100%;
        text-decoration: none;
        display: inline-block;
        text-align: center;
    }

    .btn-delete:hover {
        background: #C82333;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(220, 53, 69, 0.25);
        color: white;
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

    .no-services {
        text-align: center;
        padding: 60px 20px;
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(0, 51, 102, 0.08);
    }

    .no-services i {
        font-size: 3rem;
        color: #ddd;
        margin-bottom: 20px;
        display: block;
    }

    .no-services p {
        color: #999;
        font-size: 1.05rem;
        margin-bottom: 15px;
    }

    @media (max-width: 768px) {
        .admin-container {
            padding: 15px;
        }

        .admin-header {
            padding: 15px;
        }

        .admin-header-action {
            flex-direction: column;
        }

        .btn-add {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<div class="admin-container">
    <div class="container">
        <!-- Page Header -->
        <div class="admin-header">
            <h2>
                <i class="fas fa-cogs me-2"></i>
                Gestion des Services
            </h2>
            <p style="color: #666; margin-top: 8px; margin-bottom: 0;">Gérez les services disponibles dans le système</p>
            <div class="admin-header-action">
                <div></div>
                <a href="admin_add_service.php" class="btn-add">
                    <i class="fas fa-plus"></i>Ajouter un Service
                </a>
            </div>
        </div>

        <!-- Messages -->
        <?php if($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success_message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error_message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Services Grid -->
        <?php if(!empty($services)): ?>
            <div class="row g-4">
                <?php foreach($services as $service): ?>
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="service-card">
                            <div class="service-card-header">
                                <div class="service-icon">
                                    <i class="fas fa-briefcase"></i>
                                </div>
                                <div>
                                    <div class="service-card-title">
                                        <?= htmlspecialchars($service['name']) ?>
                                    </div>
                                    <div class="service-card-date">
                                        <i class="fas fa-calendar me-1"></i>
                                        Créé le <?= date("d/m/Y", strtotime($service['created_at'])) ?>
                                    </div>
                                </div>
                            </div>

                            <div class="service-card-actions">
                                <form action="admin_delete_service.php" method="post" onsubmit="return confirm('Attention ! La suppression de ce service est irréversible et supprimera les tickets associés. Confirmer ?');">
                                    <input type="hidden" name="id" value="<?= $service['id'] ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                                    <button type="submit" class="btn-delete">
                                        <i class="fas fa-trash me-2"></i>Supprimer
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-services">
                <i class="fas fa-inbox"></i>
                <p>Aucun service n'a été trouvé</p>
                <p style="margin-bottom: 0; font-size: 0.95rem; color: #999;">Créez votre premier service en utilisant le bouton "Ajouter un Service"</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
