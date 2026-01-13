<?php

require_once '../includes/session.php'; // Contient session_start() et les fonctions CSRF

// Vérifier si l'utilisateur est connecté et est un admin
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION['role'] !== 'admin'){
    header("location: index.php");
    exit;
}

require_once "../config/database.php";

$name = "";
$name_err = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){

    // Vérifier le jeton CSRF
    if(!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])){
        die('Erreur de sécurité CSRF !');
    }

    if(empty(trim($_POST["name"]))){ 
        $name_err = "Veuillez entrer un nom de service.";
    } else {
        // Vérifier si le service existe déjà
        $sql = "SELECT id FROM services WHERE name = ?";
        if($stmt = mysqli_prepare($link, $sql)){
            mysqli_stmt_bind_param($stmt, "s", $param_name);
            $param_name = trim($_POST["name"]);
            if(mysqli_stmt_execute($stmt)){
                mysqli_stmt_store_result($stmt);
                if(mysqli_stmt_num_rows($stmt) == 1){
                    $name_err = "Ce service existe déjà.";
                } else{
                    $name = trim($_POST["name"]);
                }
            } else{
                echo "Oops! Quelque chose s'est mal passé.";
            }
            mysqli_stmt_close($stmt);
        }
    }

    if(empty($name_err)){
        $sql_insert = "INSERT INTO services (name) VALUES (?)";
        if($stmt_insert = mysqli_prepare($link, $sql_insert)){
            mysqli_stmt_bind_param($stmt_insert, "s", $name);
            if(mysqli_stmt_execute($stmt_insert)){
                header("location: admin_manage_services.php?success=added");
                exit;
            }
            mysqli_stmt_close($stmt_insert);
        }
    }
}

include '../includes/header.php';

?>

<style>
    .add-container {
        padding: 30px 0;
        background: linear-gradient(135deg, #f5f7fa 0%, #f0f2f5 100%);
        min-height: calc(100vh - 100px);
    }

    .add-header {
        background: white;
        border-radius: 12px;
        padding: 25px;
        margin-bottom: 25px;
        box-shadow: 0 2px 12px rgba(0, 51, 102, 0.08);
        border-left: 5px solid #003366;
    }

    .add-header h2 {
        color: #003366;
        font-weight: 700;
        margin: 0;
    }

    .add-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(0, 51, 102, 0.08);
        overflow: hidden;
        border: 1px solid rgba(0, 51, 102, 0.05);
    }

    .add-card .card-header {
        background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%);
        color: white;
        padding: 18px 20px;
        border: none;
    }

    .add-card .card-header h5 {
        margin: 0;
        font-weight: 600;
        display: flex;
        align-items: center;
    }

    .add-card .card-body {
        padding: 30px;
    }

    .form-label {
        color: #333;
        font-weight: 600;
        margin-bottom: 10px;
    }

    .form-control {
        border: 2px solid #e9ecef;
        border-radius: 8px;
        padding: 12px 14px;
        transition: all 0.3s ease;
        font-size: 0.95rem;
    }

    .form-control:focus {
        border-color: #003366;
        box-shadow: 0 0 0 3px rgba(0, 51, 102, 0.1);
        background-color: white;
    }

    .form-control.is-invalid {
        border-color: #DC3545;
    }

    .form-control.is-invalid:focus {
        box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1);
    }

    .invalid-feedback {
        color: #DC3545;
        font-size: 0.85rem;
        margin-top: 5px;
        display: block;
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

    .button-group {
        display: flex;
        gap: 12px;
        margin-top: 30px;
    }

    .button-group .btn {
        flex: 1;
    }

    @media (max-width: 768px) {
        .add-container {
            padding: 15px;
        }

        .add-header {
            padding: 15px;
        }

        .add-card .card-body {
            padding: 20px;
        }

        .button-group {
            flex-direction: column;
        }
    }
</style>

<div class="add-container">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">
                <!-- Page Header -->
                <div class="add-header">
                    <h2>
                        <i class="fas fa-plus-circle me-2"></i>Ajouter un Service
                    </h2>
                    <p style="color: #666; margin-top: 8px; margin-bottom: 0;">Créez un nouveau service pour organiser les demandes</p>
                </div>

                <!-- Form Card -->
                <div class="add-card">
                    <div class="card-header">
                        <h5><i class="fas fa-briefcase me-2"></i>Informations du Service</h5>
                    </div>
                    <div class="card-body">
                        <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            
                            <div class="mb-4">
                                <label for="name" class="form-label">Nom du Service <span class="text-danger">*</span></label>
                                <input 
                                    type="text" 
                                    name="name" 
                                    id="name" 
                                    class="form-control <?php echo (!empty($name_err)) ? 'is-invalid' : ''; ?>" 
                                    value="<?php echo htmlspecialchars($name); ?>" 
                                    placeholder="Ex: Support Technique"
                                    required 
                                    autofocus
                                >
                                <?php if(!empty($name_err)): ?>
                                    <span class="invalid-feedback">
                                        <i class="fas fa-exclamation-circle me-1"></i><?php echo $name_err; ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="button-group">
                                <a href="admin_manage_services.php" class="btn btn-danger">
                                    <i class="fas fa-times me-2"></i>Annuler
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Créer le Service
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// if(isset($link)) mysqli_close($link); // Géré par le footer
include '../includes/footer.php'; 
?>
