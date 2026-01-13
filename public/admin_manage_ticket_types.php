<?php

// admin_manage_ticket_types.php
require_once '../includes/session.php';
require_once '../config/database.php';

// Vérifier que l'utilisateur est admin ou agent
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'admin') {
    header('location: index.php');
    exit;
}

// Gestion CRUD
$action = $_GET['action'] ?? '';
$message = '';
$message_type = '';
$edit_type = null;
$edit_mode = false;

// Modifier un type
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_type'])) {
    $id = intval($_POST['id']);
    $name = trim($_POST['name'] ?? '');
    $service_id = intval($_POST['service_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');

    if ($id && $name && $service_id) {
        $stmt = mysqli_prepare($link, 'UPDATE ticket_types SET service_id = ?, name = ?, description = ? WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'issi', $service_id, $name, $description, $id);
        if (mysqli_stmt_execute($stmt)) {
            $message = 'Type de ticket mis à jour.';
            $message_type = 'success';
        } else {
            $message = 'Erreur lors de la mise à jour.';
            $message_type = 'danger';
        }
        mysqli_stmt_close($stmt);
    } else {
        $message = 'Veuillez remplir tous les champs.';
        $message_type = 'danger';
    }
}
// Ajouter un type
elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_type'])) {
    $name = trim($_POST['name'] ?? '');
    $service_id = intval($_POST['service_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    if ($name && $service_id) {
        $stmt = mysqli_prepare($link, 'INSERT INTO ticket_types (service_id, name, description) VALUES (?, ?, ?)');
        mysqli_stmt_bind_param($stmt, 'iss', $service_id, $name, $description);
        if (mysqli_stmt_execute($stmt)) {
            $message = 'Type de ticket ajouté avec succès.';
            $message_type = 'success';
        } else {
            $message = "Erreur lors de l'ajout.";
            $message_type = 'danger';
        }
        mysqli_stmt_close($stmt);
    } else {
        $message = 'Veuillez remplir tous les champs.';
        $message_type = 'danger';
    }
}
// Suppression
if ($action === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = mysqli_prepare($link, 'DELETE FROM ticket_types WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header('location: admin_manage_ticket_types.php');
    exit;
}

// Préparer le mode édition
if ($action === 'edit' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = mysqli_prepare($link, 'SELECT * FROM ticket_types WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $edit_type = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    if ($edit_type) {
        $edit_mode = true;
    }
}

// Récupérer les services
$services = [];
$res = mysqli_query($link, 'SELECT id, name FROM services ORDER BY name');
while ($row = mysqli_fetch_assoc($res)) {
    $services[$row['id']] = $row['name'];
}

// Récupérer les types existants
$types = [];
$res = mysqli_query($link, 'SELECT tt.*, s.name as service_name FROM ticket_types tt JOIN services s ON tt.service_id = s.id ORDER BY s.name, tt.name');
while ($row = mysqli_fetch_assoc($res)) {
    $types[] = $row;
}

include '../includes/header.php';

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

    .admin-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(0, 51, 102, 0.08);
        margin-bottom: 25px;
        overflow: hidden;
        border: 1px solid rgba(0, 51, 102, 0.05);
    }

    .admin-card .card-header {
        background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%);
        color: white;
        padding: 18px 20px;
        border: none;
    }

    .admin-card .card-header h5 {
        margin: 0;
        font-weight: 600;
        display: flex;
        align-items: center;
    }

    .admin-card .card-body {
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

    .table {
        margin-bottom: 0;
    }

    .table {
        border-collapse: separate;
        border-spacing: 0;
    }

    .table thead th {
        background: linear-gradient(135deg, #003366 0%, #001a4d 100%);
        border: 1px solid #001a4d;
        color: white;
        font-weight: 700;
        padding: 16px 15px;
        text-transform: uppercase;
        font-size: 0.85rem;
        letter-spacing: 0.5px;
    }

    .table tbody td {
        border-bottom: 2px solid #e9ecef;
        border-right: 1px solid #e9ecef;
        padding: 15px;
        vertical-align: middle;
        background-color: white;
    }

    .table tbody td:last-child {
        border-right: none;
    }

    .table tbody tr {
        transition: all 0.3s ease;
        border-top: 1px solid #e9ecef;
    }

    .table tbody tr:first-child {
        border-top: 2px solid #003366;
    }

    .table tbody tr:hover {
        background-color: #f0f5ff;
        box-shadow: 0 2px 8px rgba(0, 51, 102, 0.1);
    }

    .action-buttons {
        display: flex;
        gap: 8px;
        justify-content: flex-end;
        flex-wrap: wrap;
        max-width: 100%;
        overflow: hidden;
    }

    .btn-edit {
        background: linear-gradient(135deg, #0066CC 0%, #0052A3 100%);
        color: white;
        border: none;
        padding: 10px 18px;
        border-radius: 8px;
        font-size: 0.85rem;
        font-weight: 600;
        transition: all 0.3s ease;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        flex: 0 1 auto;
        min-width: 0;
    }

    .btn-edit:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0, 102, 204, 0.35);
        color: white;
        background: linear-gradient(135deg, #0052A3 0%, #003d7a 100%);
    }

    .btn-delete {
        background: linear-gradient(135deg, #DC3545 0%, #C82333 100%);
        color: white;
        border: none;
        padding: 10px 18px;
        border-radius: 8px;
        font-size: 0.85rem;
        font-weight: 600;
        transition: all 0.3s ease;
        white-space: nowrap;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        flex: 0 1 auto;
        min-width: 0;
    }

    .btn-delete:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(220, 53, 69, 0.35);
        color: white;
        background: linear-gradient(135deg, #C82333 0%, #a01c2a 100%);
    }

    /* Responsive design */
    @media (max-width: 1200px) {
        .btn-edit,
        .btn-delete {
            padding: 8px 12px;
            font-size: 0.8rem;
        }
    }

    @media (max-width: 768px) {
        .action-buttons {
            gap: 6px;
            flex-wrap: wrap;
        }
        
        .btn-edit,
        .btn-delete {
            padding: 6px 10px;
            font-size: 0.75rem;
        }

        .btn-edit i,
        .btn-delete i {
            margin-right: 2px;
        }
    }

    @media (max-width: 576px) {
        .action-buttons {
            gap: 4px;
            flex-direction: column;
            align-items: stretch;
        }
        
        .btn-edit,
        .btn-delete {
            padding: 8px;
            font-size: 0.7rem;
            justify-content: center;
            flex: 1 1 auto;
        }
    }

    .btn-nav {
        background: linear-gradient(135deg, #003366 0%, #001a4d 100%);
        color: white;
        border: none;
        padding: 12px 20px;
        border-radius: 8px;
        font-size: 0.9rem;
        font-weight: 600;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
    }

    .btn-nav:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(0, 51, 102, 0.3);
        color: white;
        background: linear-gradient(135deg, #001a4d 0%, #000d26 100%);
    }

    .btn-nav-secondary {
        background: white;
        color: #003366;
        border: 2px solid #003366;
        padding: 12px 20px;
        border-radius: 8px;
        font-size: 0.9rem;
        font-weight: 600;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
    }

    .btn-nav-secondary:hover {
        background: #003366;
        color: white;
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(0, 51, 102, 0.2);
    }

    .btn-primary {
        background: linear-gradient(135deg, #059669 0%, #047857 100%);
        border: none;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(5, 150, 105, 0.25);
    }

    .btn-secondary {
        background: white;
        color: #003366;
        border: 2px solid #003366;
    }

    .btn-secondary:hover {
        background: #003366;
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

    @media (max-width: 768px) {
        .admin-container {
            padding: 15px;
        }

        .admin-header {
            padding: 15px;
        }

        .admin-card .card-body {
            padding: 15px;
        }

        .table {
            font-size: 0.85rem;
        }

        .table thead th,
        .table tbody td {
            padding: 10px;
        }
    }
</style>

<div class="admin-container">
    <div class="container">
        <!-- Page Header -->
        <div class="admin-header">
            <h2>
                <i class="fas fa-list me-2"></i>
                <?php echo $edit_mode ? 'Modifier Type de Ticket' : 'Gestion des Types de Tickets'; ?>
            </h2>
            <p style="color: #666; margin-top: 8px; margin-bottom: 0;">Gérez les types de tickets supportés par chaque service</p>
        </div>

        <!-- Messages -->
        <?php if ($message): ?>
            <div class="alert alert-<?= $message_type ?: 'info' ?> alert-dismissible fade show" role="alert">
                <i class="fas fa-<?= $message_type === 'danger' ? 'exclamation-circle' : 'check-circle' ?> me-2"></i>
                <?= htmlspecialchars($message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Form Section -->
            <div class="col-lg-4">
                <div class="admin-card">
                    <div class="card-header">
                        <h5>
                            <i class="fas fa-<?= $edit_mode ? 'pencil-alt' : 'plus-circle' ?> me-2"></i>
                            <?php echo $edit_mode ? 'Édition' : 'Nouveau Type'; ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <div class="mb-3">
                                <label for="service_id" class="form-label">Service <span class="text-danger">*</span></label>
                                <select name="service_id" id="service_id" class="form-select" required>
                                    <option value="">Choisir un service...</option>
                                    <?php foreach ($services as $id => $name): ?>
                                        <option value="<?= $id ?>" <?php if ($edit_mode && isset($edit_type['service_id']) && $edit_type['service_id'] == $id) echo 'selected'; ?>>
                                            <?= htmlspecialchars($name) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="name" class="form-label">Nom <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="name" class="form-control" value="<?php echo $edit_mode ? htmlspecialchars($edit_type['name']) : ''; ?>" placeholder="Ex: Problème de connexion" required>
                            </div>

                            <div class="mb-4">
                                <label for="description" class="form-label">Description</label>
                                <input type="text" name="description" id="description" class="form-control" value="<?php echo $edit_mode ? htmlspecialchars($edit_type['description']) : ''; ?>" placeholder="Courte description (optionnel)">
                            </div>

                            <div class="d-flex gap-2">
                                <?php if ($edit_mode): ?>
                                    <input type="hidden" name="id" value="<?= $edit_type['id'] ?>">
                                    <a href="admin_manage_ticket_types.php" class="btn btn-danger flex-grow-1">
                                        <i class="fas fa-times me-2"></i>Annuler
                                    </a>
                                    <button type="submit" name="update_type" class="btn btn-primary flex-grow-1">
                                        <i class="fas fa-save me-2"></i>Mettre à jour
                                    </button>
                                <?php else: ?>
                                    <button type="submit" name="add_type" class="btn btn-primary w-100">
                                        <i class="fas fa-plus me-2"></i>Ajouter
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="admin-card">
                    <div class="card-header">
                        <h5><i class="fas fa-compass me-2"></i>Navigation</h5>
                    </div>
                    <div class="card-body">
                        <a href="admin_panel.php" class="btn btn-nav w-100 mb-2">
                            <i class="fas fa-arrow-left me-2"></i>Retour au Panneau
                        </a>
                        <a href="admin_manage_users.php" class="btn btn-nav-secondary w-100 mb-2" title="Gérer les utilisateurs">
                            <i class="fas fa-users me-2"></i>Utilisateurs
                        </a>
                        <a href="admin_manage_services.php" class="btn btn-nav-secondary w-100" title="Gérer les services">
                            <i class="fas fa-briefcase me-2"></i>Services
                        </a>
                    </div>
                </div>
            </div>

            <!-- Table Section -->
            <div class="col-lg-8">
                <div class="admin-card">
                    <div class="card-header">
                        <h5>
                            <i class="fas fa-table me-2"></i>
                            Types de Tickets
                            <span class="badge bg-light text-dark ms-2"><?= count($types) ?></span>
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($types)): ?>
                            <div style="padding: 40px 25px; text-align: center;">
                                <i class="fas fa-inbox" style="font-size: 2.5rem; color: #ddd; margin-bottom: 15px; display: block;"></i>
                                <p style="color: #999; margin: 0;">Aucun type de ticket trouvé</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive-wrapper">
                                <div class="table-responsive">
                                    <table class="table">
                                    <thead>
                                        <tr>
                                            <th style="width: 20%;">Service</th>
                                            <th style="width: 20%;">Nom</th>
                                            <th style="width: 35%;">Description</th>
                                            <th style="width: 25%; text-align: right;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($types as $type): ?>
                                            <tr>
                                                <td>
                                                    <span class="badge bg-info text-dark">
                                                        <?= htmlspecialchars($type['service_name']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <strong><?= htmlspecialchars($type['name']) ?></strong>
                                                </td>
                                                <td>
                                                    <small style="color: #666;">
                                                        <?= htmlspecialchars($type['description']) ?: '<em>Pas de description</em>' ?>
                                                    </small>
                                                </td>
                                                <td style="text-align: right;">
                                                    <div class="action-buttons">
                                                        <a href="admin_manage_ticket_types.php?action=edit&id=<?= $type['id'] ?>" class="btn btn-edit">
                                                            <i class="fas fa-edit"></i>Modifier
                                                        </a>
                                                        <a href="admin_manage_ticket_types.php?action=delete&id=<?= $type['id'] ?>" class="btn btn-delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce type ?')">
                                                            <i class="fas fa-trash"></i>Supprimer
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
