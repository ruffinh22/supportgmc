<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);

require_once '../includes/session.php';
require_once '../config/database.php';

if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['id'];
$is_admin = ($_SESSION['role'] === 'admin');

// Récupérer la liste des tickets, des projets et des utilisateurs
$tickets = mysqli_query($link, "SELECT id, title FROM tickets ORDER BY created_at DESC LIMIT 100");
$specifications = mysqli_query($link, "SELECT id, project_name FROM specifications ORDER BY project_name ASC LIMIT 100");
$users = mysqli_query($link, "SELECT id, username FROM users WHERE role = 'agent' OR role = 'admin' ORDER BY username");

// Traitement du formulaire
$errors = [];
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'À faire';
    $priority = $_POST['priority'] ?? 'Normale';
    $assigned_to = !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : null;
    $ticket_id = !empty($_POST['ticket_id']) ? (int)$_POST['ticket_id'] : null;
    $specification_id = !empty($_POST['specification_id']) ? (int)$_POST['specification_id'] : null;
    $due_date = (isset($_POST['due_date']) && $_POST['due_date'] !== '') ? $_POST['due_date'] : null;

    if(empty($title)) $errors[] = 'Le titre est obligatoire.';
    if(is_null($ticket_id) && is_null($specification_id)) $errors[] = 'Une tâche doit être liée soit à un ticket, soit à un projet.';
    if(!is_null($ticket_id) && !is_null($specification_id)) $errors[] = 'Une tâche ne peut pas être liée à la fois à un ticket et à un projet.';

    if(empty($errors)) {
        $sql = "INSERT INTO tasks (ticket_id, specification_id, title, description, status, priority, assigned_to, created_by, due_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($link, $sql);

        if ($stmt === false) {
            $errors[] = "Erreur de préparation de la requête : " . mysqli_error($link);
        } else {
            $ticket_id_param = $ticket_id !== null ? $ticket_id : null;
            $specification_id_param = $specification_id !== null ? $specification_id : null;
            mysqli_stmt_bind_param($stmt, 'iissssiis', $ticket_id_param, $specification_id_param, $title, $description, $status, $priority, $assigned_to, $user_id, $due_date);
            
            if(mysqli_stmt_execute($stmt)) {
                $task_id = mysqli_insert_id($link);
                
                if (isset($_FILES['attachments']) && $_FILES['attachments']['error'][0] != UPLOAD_ERR_NO_FILE) {
                    require_once '../includes/AttachmentHandler.php';
                    $attachment_handler = new AttachmentHandler($link);
                    try {
                        $attachment_handler->uploadAttachments($task_id, null, $_FILES['attachments']);
                    } catch (Exception $e) {
                        $errors[] = "Erreur lors du téléversement des pièces jointes: " . $e->getMessage();
                    }
                }

                if(empty($errors)) {
                    $_SESSION['success_message'] = 'Tâche créée avec succès !';
                    if ($specification_id) {
                        header("Location: specification_view.php?id=" . $specification_id);
                    } elseif ($ticket_id) {
                        header("Location: view_ticket.php?id=" . $ticket_id);
                    } else {
                        header("Location: tasks.php");
                    }
                    exit;
                }
            } else {
                $errors[] = "Erreur lors de l'exécution de la requête : " . mysqli_stmt_error($stmt);
            }
            mysqli_stmt_close($stmt);
        }
    }
}

include '../includes/header.php';

?>

<style>
    .task-create-container {
        padding: 30px 0;
        background: linear-gradient(135deg, #f5f7fa 0%, #f0f2f5 100%);
        min-height: calc(100vh - 100px);
    }

    .task-create-header {
        background: white;
        border-radius: 12px;
        padding: 25px;
        margin-bottom: 25px;
        box-shadow: 0 2px 12px rgba(0, 51, 102, 0.08);
        border-left: 5px solid #003366;
    }

    .task-create-header h2 {
        color: #003366;
        font-weight: 700;
        margin-bottom: 10px;
    }

    .task-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(0, 51, 102, 0.08);
        margin-bottom: 25px;
        overflow: hidden;
        border: 1px solid rgba(0, 51, 102, 0.05);
    }

    .task-card .card-header {
        background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%);
        color: white;
        padding: 18px 20px;
        border: none;
    }

    .task-card .card-header h5 {
        margin: 0;
        font-weight: 600;
        display: flex;
        align-items: center;
    }

    .task-card .card-body {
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

    .form-control::placeholder {
        color: #999;
    }

    .btn-action {
        padding: 12px 24px;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s ease;
        border: none;
    }

    .btn-create {
        background: linear-gradient(135deg, #059669 0%, #047857 100%);
        color: white;
    }

    .btn-create:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(5, 150, 105, 0.25);
        color: white;
    }

    .btn-cancel {
        background: white;
        color: #003366;
        border: 2px solid #003366;
    }

    .btn-cancel:hover {
        background: #003366;
        color: white;
        transform: translateX(-3px);
    }

    .alert {
        border-radius: 8px;
        border: 2px solid;
        padding: 15px 20px;
    }

    .alert-danger {
        background: #FEE;
        border-color: #DC3545;
        color: #721C24;
    }

    .form-text {
        font-size: 0.85rem;
        color: #999;
        margin-top: 5px;
    }

    @media (max-width: 768px) {
        .task-create-container {
            padding: 15px;
        }

        .task-create-header {
            padding: 15px;
        }

        .task-card .card-body {
            padding: 15px;
        }
    }
</style>

<div class="task-create-container">
    <div class="container">
        <!-- Page Header -->
        <div class="task-create-header">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h2><i class="fas fa-plus-circle me-2"></i>Créer une Nouvelle Tâche</h2>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb" style="background: transparent; padding: 0; margin: 0;">
                            <li class="breadcrumb-item"><a href="tasks.php">Mes tâches</a></li>
                            <li class="breadcrumb-item active">Créer</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>

        <!-- Errors -->
        <?php if($errors): ?>
            <div class="alert alert-danger">
                <strong><i class="fas fa-exclamation-circle me-2"></i>Erreur !</strong>
                <ul class="mb-0" style="margin-top: 10px;">
                    <?php foreach($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">
            <div class="row">
                <!-- Main Form -->
                <div class="col-lg-8">
                    <!-- Title & Description -->
                    <div class="task-card">
                        <div class="card-header">
                            <h5><i class="fas fa-file-alt me-2"></i>Informations</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-4">
                                <label class="form-label">Titre de la tâche <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control" style="font-size: 1.1rem;" placeholder="Décrivez votre tâche..." value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required>
                            </div>
                            <div>
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="6" placeholder="Ajoutez des détails (optionnel)..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Attachments -->
                    <div class="task-card">
                        <div class="card-header">
                            <h5><i class="fas fa-paperclip me-2"></i>Pièces Jointes</h5>
                        </div>
                        <div class="card-body">
                            <label class="form-label">Ajouter des fichiers</label>
                            <input type="file" name="attachments[]" class="form-control" multiple>
                            <small class="form-text">
                                <i class="fas fa-info-circle me-1"></i>Vous pouvez sélectionner plusieurs fichiers
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="col-lg-4">
                    <!-- Task Properties -->
                    <div class="task-card">
                        <div class="card-header">
                            <h5><i class="fas fa-cogs me-2"></i>Propriétés</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Responsable <span class="text-danger">*</span></label>
                                <select name="assigned_to" class="form-select" required>
                                    <option value="">Choisir...</option>
                                    <?php while($u = mysqli_fetch_assoc($users)): ?>
                                        <option value="<?= $u['id'] ?>" <?= (($_POST['assigned_to'] ?? '') == $u['id']) ? 'selected' : '' ?>>
                                            <i class="fas fa-user me-1"></i><?= htmlspecialchars($u['username']) ?>
                                        </option>
                                    <?php endwhile; mysqli_data_seek($users, 0); ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Statut</label>
                                <select name="status" class="form-select">
                                    <option value="À faire">À faire</option>
                                    <option value="En cours">En cours</option>
                                    <option value="En attente">En attente</option>
                                    <option value="Terminé">Terminé</option>
                                    <option value="Annulé">Annulé</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Priorité</label>
                                <select name="priority" class="form-select">
                                    <option value="Basse">Basse</option>
                                    <option value="Normale" selected>Normale</option>
                                    <option value="Haute">Haute</option>
                                    <option value="Urgente">Urgente</option>
                                </select>
                            </div>

                            <div>
                                <label class="form-label">Date d'échéance</label>
                                <input type="date" name="due_date" class="form-control" value="<?= htmlspecialchars($_POST['due_date'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Link to Ticket/Project -->
                    <div class="task-card">
                        <div class="card-header">
                            <h5><i class="fas fa-link me-2"></i>Lien <span class="text-danger">*</span></h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Lier à</label>
                                <select class="form-select" id="link_type">
                                    <option value="ticket" <?= (isset($_GET['ticket_id']) || (!isset($_GET['specification_id']) && !empty($_POST['ticket_id']))) ? 'selected' : '' ?>>Ticket</option>
                                    <option value="project" <?= (isset($_GET['specification_id']) || !empty($_POST['specification_id'])) ? 'selected' : '' ?>>Projet</option>
                                </select>
                            </div>

                            <div id="ticket-selector">
                                <label class="form-label">Ticket <span class="text-danger">*</span></label>
                                <?php $ticket_id_from_url = isset($_GET['ticket_id']) ? (int)$_GET['ticket_id'] : 0; ?>
                                <?php if($ticket_id_from_url): ?>
                                    <input type="hidden" name="ticket_id" value="<?= $ticket_id_from_url ?>">
                                    <?php
                                    mysqli_data_seek($tickets, 0);
                                    $ticket_title = '';
                                    while($tk = mysqli_fetch_assoc($tickets)) { if($tk['id'] == $ticket_id_from_url) { $ticket_title = $tk['title']; break; } }
                                    ?>
                                    <input type="text" class="form-control" value="#<?= $ticket_id_from_url ?> - <?= htmlspecialchars($ticket_title) ?>" readonly>
                                <?php else: ?>
                                    <select name="ticket_id" class="form-select">
                                        <option value="">Choisir un ticket...</option>
                                        <?php mysqli_data_seek($tickets, 0); while($tk = mysqli_fetch_assoc($tickets)): ?>
                                            <option value="<?= $tk['id'] ?>" <?= (($_POST['ticket_id'] ?? '') == $tk['id']) ? 'selected' : '' ?>>
                                                #<?= $tk['id'] ?> - <?= htmlspecialchars($tk['title']) ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                <?php endif; ?>
                            </div>

                            <div id="project-selector" style="display: none;">
                                <label class="form-label">Projet <span class="text-danger">*</span></label>
                                <?php $spec_id_from_url = isset($_GET['specification_id']) ? (int)$_GET['specification_id'] : 0; ?>
                                <?php if($spec_id_from_url): ?>
                                    <input type="hidden" name="specification_id" value="<?= $spec_id_from_url ?>">
                                    <?php
                                    mysqli_data_seek($specifications, 0);
                                    $spec_title = '';
                                    while($spec = mysqli_fetch_assoc($specifications)) { if($spec['id'] == $spec_id_from_url) { $spec_title = $spec['project_name']; break; } }
                                    ?>
                                    <input type="text" class="form-control" value="<?= htmlspecialchars($spec_title) ?>" readonly>
                                <?php else: ?>
                                    <select name="specification_id" class="form-select">
                                        <option value="">Choisir un projet...</option>
                                        <?php mysqli_data_seek($specifications, 0); while($spec = mysqli_fetch_assoc($specifications)): ?>
                                            <option value="<?= $spec['id'] ?>" <?= (($_POST['specification_id'] ?? '') == $spec['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($spec['project_name']) ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div style="display: flex; gap: 12px;">
                        <button class="btn btn-action btn-create flex-grow-1" type="submit">
                            <i class="fas fa-plus me-2"></i>Créer la Tâche
                        </button>
                        <a href="tasks.php" class="btn btn-danger flex-grow-1" style="background: linear-gradient(135deg, #DC3545 0%, #c82333 100%);">
                            <i class="fas fa-times me-2"></i>Annuler
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const linkType = document.getElementById('link_type');
    const ticketSelector = document.getElementById('ticket-selector');
    const projectSelector = document.getElementById('project-selector');

    function toggleSelectors() {
        if (linkType.value === 'ticket') {
            ticketSelector.style.display = 'block';
            projectSelector.style.display = 'none';
        } else {
            ticketSelector.style.display = 'none';
            projectSelector.style.display = 'block';
        }
    }

    linkType.addEventListener('change', toggleSelectors);
    toggleSelectors();
});
</script>

<?php include '../includes/footer.php'; ?>
