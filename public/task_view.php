<?php

require_once '../includes/session.php';
require_once '../config/database.php';

if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['id'];
$is_admin = ($_SESSION['role'] === 'admin');
$task_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Récupérer la tâche
$stmt = mysqli_prepare($link, "SELECT t.*, u.username as assigned_name, tk.title as ticket_title, tk.id as ticket_id, creator.username as creator_name FROM tasks t JOIN users u ON t.assigned_to = u.id JOIN tickets tk ON t.ticket_id = tk.id JOIN users creator ON t.created_by = creator.id WHERE t.id = ?");
mysqli_stmt_bind_param($stmt, 'i', $task_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$task = mysqli_fetch_assoc($result);
if(!$task) {
    header('Location: tasks.php');
    exit;
}

// Pièces jointes
$stmt2 = mysqli_prepare($link, "SELECT * FROM task_attachments WHERE task_id = ?");
mysqli_stmt_bind_param($stmt2, 'i', $task_id);
mysqli_stmt_execute($stmt2);
$attachments = mysqli_fetch_all(mysqli_stmt_get_result($stmt2), MYSQLI_ASSOC);

// Commentaires
$stmt3 = mysqli_prepare($link, "SELECT c.*, u.username FROM task_comments c JOIN users u ON c.user_id = u.id WHERE c.task_id = ? ORDER BY c.created_at ASC");
mysqli_stmt_bind_param($stmt3, 'i', $task_id);
mysqli_stmt_execute($stmt3);
$comments = mysqli_fetch_all(mysqli_stmt_get_result($stmt3), MYSQLI_ASSOC);

// Ajout d'un commentaire
$comment_error = '';
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment'])) {
    $comment = trim($_POST['comment']);
    if($comment) {
        $stmt4 = mysqli_prepare($link, "INSERT INTO task_comments (task_id, user_id, comment) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt4, 'iis', $task_id, $user_id, $comment);
        mysqli_stmt_execute($stmt4);
        header('Location: task_view.php?id=' . $task_id);
        exit;
    } else {
        $comment_error = 'Le commentaire ne peut pas être vide.';
    }
}

include '../includes/header.php';

// Badges
function get_priority_badge($priority) {
    switch ($priority) {
        case 'Urgente': return '<span class="badge bg-danger"><i class="fas fa-exclamation-circle me-1"></i>Urgente</span>';
        case 'Haute': return '<span class="badge bg-warning text-dark"><i class="fas fa-arrow-up me-1"></i>Haute</span>';
        case 'Moyenne': return '<span class="badge bg-info text-white"><i class="fas fa-minus me-1"></i>Moyenne</span>';
        case 'Basse': return '<span class="badge bg-secondary"><i class="fas fa-arrow-down me-1"></i>Basse</span>';
        default: return '<span class="badge bg-secondary">' . htmlspecialchars($priority) . '</span>';
    }
}

function get_status_badge($status) {
    switch ($status) {
        case 'À faire': return '<span class="badge bg-secondary"><i class="fas fa-hourglass-start me-1"></i>À faire</span>';
        case 'En cours': return '<span class="badge bg-primary"><i class="fas fa-spinner me-1"></i>En cours</span>';
        case 'En attente': return '<span class="badge bg-warning text-dark"><i class="fas fa-pause me-1"></i>En attente</span>';
        case 'Terminé': return '<span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Terminé</span>';
        case 'Annulé': return '<span class="badge bg-danger"><i class="fas fa-times-circle me-1"></i>Annulé</span>';
        default: return '<span class="badge bg-light text-dark">' . htmlspecialchars($status) . '</span>';
    }
}
?>

<style>
    .task-view-container {
        padding: 30px 0;
        background: linear-gradient(135deg, #f5f7fa 0%, #f0f2f5 100%);
        min-height: calc(100vh - 100px);
    }

    .task-header {
        background: white;
        border-radius: 12px;
        padding: 25px;
        margin-bottom: 25px;
        box-shadow: 0 2px 12px rgba(0, 51, 102, 0.08);
        border-left: 5px solid #003366;
    }

    .task-header h2 {
        color: #003366;
        font-weight: 700;
        margin-bottom: 10px;
    }

    .task-header .breadcrumb {
        background: transparent;
        padding: 0;
        margin: 0;
        color: #666;
        font-size: 0.9rem;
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

    .task-description {
        font-size: 1rem;
        line-height: 1.6;
        color: #333;
    }

    .comment-item {
        padding: 15px;
        border-radius: 8px;
        background: #f9f9f9;
        margin-bottom: 12px;
        border-left: 3px solid #003366;
    }

    .comment-item .comment-author {
        font-weight: 600;
        color: #003366;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .comment-item .comment-time {
        font-size: 0.85rem;
        color: #999;
    }

    .comment-item .comment-text {
        margin-top: 8px;
        color: #555;
        line-height: 1.5;
    }

    .details-list {
        list-style: none;
        padding: 0;
    }

    .details-list li {
        padding: 15px 0;
        border-bottom: 1px solid #eee;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .details-list li:last-child {
        border-bottom: none;
    }

    .details-label {
        font-weight: 600;
        color: #333;
    }

    .details-value {
        color: #666;
        text-align: right;
    }

    .attachment-list {
        list-style: none;
        padding: 0;
    }

    .attachment-item {
        padding: 12px;
        border-radius: 8px;
        background: #f9f9f9;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        transition: all 0.3s ease;
    }

    .attachment-item:hover {
        background: #f0f2f5;
        transform: translateX(5px);
    }

    .attachment-item a {
        color: #003366;
        text-decoration: none;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .comment-form {
        padding: 20px;
        background: #f9f9f9;
        border-radius: 8px;
        border: 1px dashed #ddd;
    }

    .form-control {
        border: 2px solid #e9ecef;
        border-radius: 8px;
        padding: 12px 14px;
        transition: all 0.3s ease;
    }

    .form-control:focus {
        border-color: #003366;
        box-shadow: 0 0 0 3px rgba(0, 51, 102, 0.1);
    }

    .btn-action {
        padding: 10px 18px;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s ease;
        border: none;
    }

    .btn-back {
        background: white;
        color: #003366;
        border: 2px solid #003366;
    }

    .btn-back:hover {
        background: #003366;
        color: white;
        transform: translateX(-3px);
    }

    .btn-edit {
        background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%);
        color: white;
    }

    .btn-edit:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0, 51, 102, 0.25);
        color: white;
    }

    .btn-submit {
        background: linear-gradient(135deg, #059669 0%, #047857 100%);
        color: white;
        border: none;
    }

    .btn-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(5, 150, 105, 0.25);
        color: white;
    }

    @media (max-width: 768px) {
        .task-view-container {
            padding: 15px;
        }

        .task-header {
            padding: 15px;
        }

        .task-card .card-body {
            padding: 15px;
        }
    }
</style>

<div class="task-view-container">
    <div class="container">
        <!-- En-tête de la tâche -->
        <div class="task-header">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2><i class="fas fa-tasks me-2"></i>Tâche #<?= $task['id'] ?></h2>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="tasks.php">Mes tâches</a></li>
                            <li class="breadcrumb-item"><a href="view_ticket.php?id=<?= $task['ticket_id'] ?>">Ticket: <?= htmlspecialchars(substr($task['ticket_title'], 0, 30)) ?></a></li>
                            <li class="breadcrumb-item active">Détail</li>
                        </ol>
                    </nav>
                </div>
                <div>
                    <?php if ($is_admin || ($_SESSION['role'] === 'agent' && $task['assigned_to'] == $user_id)): ?>
                        <a href="task_edit.php?id=<?= $task['id'] ?>" class="btn btn-action btn-edit">
                            <i class="fas fa-edit me-2"></i>Modifier
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <h3 class="text-dark" style="font-weight: 700; margin: 0;">
                    <?= htmlspecialchars($task['title']) ?>
                </h3>
            </div>
        </div>

        <div class="row">
            <!-- Colonne principale (70%) -->
            <div class="col-lg-8">
                <!-- Description -->
                <div class="task-card">
                    <div class="card-header">
                        <h5><i class="fas fa-file-alt me-2"></i>Description</h5>
                    </div>
                    <div class="card-body">
                        <div class="task-description">
                            <?= nl2br(htmlspecialchars($task['description'])) ?>
                        </div>
                    </div>
                </div>

                <!-- Commentaires -->
                <div class="task-card">
                    <div class="card-header">
                        <h5><i class="fas fa-comments me-2"></i>Commentaires (<?= count($comments) ?>)</h5>
                    </div>
                    <div class="card-body">
                        <div style="max-height: 400px; overflow-y: auto; margin-bottom: 20px;">
                            <?php if($comments): 
                                foreach($comments as $com): ?>
                                    <div class="comment-item">
                                        <div class="comment-author">
                                            <i class="fas fa-user-circle"></i>
                                            <?= htmlspecialchars($com['username']) ?>
                                            <span class="comment-time ms-auto">
                                                <?= date('d/m/Y à H:i', strtotime($com['created_at'])) ?>
                                            </span>
                                        </div>
                                        <div class="comment-text">
                                            <?= nl2br(htmlspecialchars($com['comment'])) ?>
                                        </div>
                                    </div>
                                <?php endforeach; 
                            else: ?>
                                <p class="text-center text-muted my-3">
                                    <i class="fas fa-comments me-2"></i>Aucun commentaire pour le moment
                                </p>
                            <?php endif; ?>
                        </div>

                        <hr>

                        <div class="comment-form">
                            <form method="post">
                                <label for="comment" class="form-label fw-bold mb-2">
                                    <i class="fas fa-plus-circle me-2"></i>Ajouter un commentaire
                                </label>
                                <textarea name="comment" id="comment" class="form-control mb-3" rows="4" placeholder="Votre commentaire..." required></textarea>
                                <?php if($comment_error): ?>
                                    <div class="alert alert-danger alert-sm mb-2">
                                        <i class="fas fa-exclamation-circle me-2"></i><?= $comment_error ?>
                                    </div>
                                <?php endif; ?>
                                <button type="submit" class="btn btn-action btn-submit">
                                    <i class="fas fa-paper-plane me-2"></i>Envoyer
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Colonne latérale (30%) -->
            <div class="col-lg-4">
                <!-- Détails -->
                <div class="task-card">
                    <div class="card-header">
                        <h5><i class="fas fa-info-circle me-2"></i>Détails</h5>
                    </div>
                    <div class="card-body">
                        <ul class="details-list">
                            <li>
                                <span class="details-label">Statut</span>
                                <span class="details-value"><?= get_status_badge($task['status']) ?></span>
                            </li>
                            <li>
                                <span class="details-label">Priorité</span>
                                <span class="details-value"><?= get_priority_badge($task['priority']) ?></span>
                            </li>
                            <li>
                                <span class="details-label">Responsable</span>
                                <span class="details-value">
                                    <i class="fas fa-user me-1"></i><?= htmlspecialchars($task['assigned_name']) ?>
                                </span>
                            </li>
                            <li>
                                <span class="details-label">Demandeur</span>
                                <span class="details-value">
                                    <i class="fas fa-user-check me-1"></i><?= htmlspecialchars($task['creator_name']) ?>
                                </span>
                            </li>
                            <li>
                                <span class="details-label">Échéance</span>
                                <span class="details-value">
                                    <i class="fas fa-calendar me-1"></i>
                                    <?= $task['due_date'] ? date('d/m/Y', strtotime($task['due_date'])) : '<span class="text-muted">N/A</span>' ?>
                                </span>
                            </li>
                            <li>
                                <span class="details-label">Créé le</span>
                                <span class="details-value">
                                    <i class="fas fa-clock me-1"></i><?= date('d/m/Y H:i', strtotime($task['created_at'])) ?>
                                </span>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Pièces jointes -->
                <div class="task-card">
                    <div class="card-header">
                        <h5><i class="fas fa-paperclip me-2"></i>Pièces jointes (<?= count($attachments) ?>)</h5>
                    </div>
                    <div class="card-body">
                        <?php if($attachments): ?>
                            <ul class="attachment-list">
                                <?php foreach($attachments as $att): ?>
                                    <li class="attachment-item">
                                        <a href="<?= str_replace('..','',$att['filepath']) ?>" target="_blank">
                                            <i class="fas fa-file-download"></i>
                                            <span><?= htmlspecialchars($att['filename']) ?></span>
                                        </a>
                                        <small class="text-muted">
                                            <?= date('d/m/Y', strtotime($att['uploaded_at'])) ?>
                                        </small>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p class="text-center text-muted">
                                <i class="fas fa-inbox me-2"></i>Aucune pièce jointe
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
