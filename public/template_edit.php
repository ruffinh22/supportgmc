<?php
require_once '../includes/session.php';
require_once '../config/database.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['flash_message'] = 'Accès non autorisé.';
    header('Location: specifications.php');
    exit;
}

$template_id = $_GET['id'] ?? null;
$is_edit = $template_id !== null;

$template_name = '';
$template_description = '';
$sections = [];
$error_message = '';

if ($is_edit) {
    $stmt = mysqli_prepare($link, "SELECT * FROM templates WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $template_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $template = mysqli_fetch_assoc($result);

    if (!$template) {
        $_SESSION['flash_message'] = 'Modèle non trouvé.';
        header('Location: templates.php');
        exit;
    }
    $template_name = $template['name'];
    $template_description = $template['description'];

    $stmt_sections = mysqli_prepare($link, "SELECT * FROM template_sections WHERE template_id = ? ORDER BY display_order ASC");
    mysqli_stmt_bind_param($stmt_sections, 'i', $template_id);
    mysqli_stmt_execute($stmt_sections);
    $result_sections = mysqli_stmt_get_result($stmt_sections);
    $sections = mysqli_fetch_all($result_sections, MYSQLI_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $template_name = $_POST['template_name'];
    $template_description = $_POST['template_description'];
    $section_titles = $_POST['section_title'] ?? [];
    $section_contents = $_POST['section_content'] ?? [];

    mysqli_begin_transaction($link);

    try {
        if ($is_edit) {
            $stmt = mysqli_prepare($link, "UPDATE templates SET name = ?, description = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'ssi', $template_name, $template_description, $template_id);
            mysqli_stmt_execute($stmt);
        } else {
            $stmt = mysqli_prepare($link, "INSERT INTO templates (name, description) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, 'ss', $template_name, $template_description);
            mysqli_stmt_execute($stmt);
            $template_id = mysqli_insert_id($link);
        }

        // Simplest approach: delete old sections and insert new ones
        $stmt_delete = mysqli_prepare($link, "DELETE FROM template_sections WHERE template_id = ?");
        mysqli_stmt_bind_param($stmt_delete, 'i', $template_id);
        mysqli_stmt_execute($stmt_delete);

        $stmt_insert = mysqli_prepare($link, "INSERT INTO template_sections (template_id, title, content, display_order) VALUES (?, ?, ?, ?)");
        for ($i = 0; $i < count($section_titles); $i++) {
            $order = $i + 1;
            mysqli_stmt_bind_param($stmt_insert, 'issi', $template_id, $section_titles[$i], $section_contents[$i], $order);
            mysqli_stmt_execute($stmt_insert);
        }

        mysqli_commit($link);
        $_SESSION['flash_message'] = 'Modèle sauvegardé avec succès.';
        header('Location: templates.php');
        exit;
    } catch (Exception $e) {
        mysqli_rollback($link);
        $error_message = 'Erreur lors de la sauvegarde du modèle : ' . $e->getMessage();
    }
}

include '../includes/header.php';
?>

<style>
    .template-container {
        padding: 30px 0;
        background: linear-gradient(135deg, #f5f7fa 0%, #f0f2f5 100%);
        min-height: calc(100vh - 100px);
    }

    .template-header {
        background: white;
        border-radius: 12px;
        padding: 25px;
        margin-bottom: 25px;
        box-shadow: 0 2px 12px rgba(0, 51, 102, 0.08);
        border-left: 5px solid #003366;
    }

    .template-header h2 {
        color: #003366;
        font-weight: 700;
        margin: 0;
    }

    .template-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(0, 51, 102, 0.08);
        margin-bottom: 25px;
        overflow: hidden;
        border: 1px solid rgba(0, 51, 102, 0.05);
    }

    .template-card .card-header {
        background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%);
        color: white;
        padding: 18px 20px;
        border: none;
    }

    .template-card .card-header h5 {
        margin: 0;
        font-weight: 600;
        display: flex;
        align-items: center;
    }

    .template-card .card-body {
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

    .section-item {
        background: #f9f9f9;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
        border: 2px dashed #e9ecef;
        transition: all 0.3s ease;
    }

    .section-item:hover {
        border-color: #003366;
        background: #fff;
    }

    .section-item-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
    }

    .section-number {
        background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%);
        color: white;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.9rem;
    }

    .remove-section-btn {
        background: #DC3545 !important;
        color: white !important;
        border: none;
        padding: 8px 16px;
        border-radius: 6px;
        font-weight: 600;
        font-size: 0.85rem;
        transition: all 0.3s ease;
        cursor: pointer;
        text-decoration: none;
    }

    .remove-section-btn:hover {
        background: #C82333 !important;
        transform: translateY(-2px);
        color: white;
    }

    .btn-add-section {
        background: #0066CC;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s ease;
        cursor: pointer;
    }

    .btn-add-section:hover {
        background: #0052A3;
        transform: translateY(-2px);
    }

    .btn-primary {
        background: linear-gradient(135deg, #059669 0%, #047857 100%);
        border: none;
        padding: 12px 24px;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(5, 150, 105, 0.25);
    }

    .btn-secondary {
        background: white;
        color: #003366;
        border: 2px solid #003366;
        padding: 12px 24px;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .btn-secondary:hover {
        background: #003366;
        color: white;
    }

    .button-group {
        display: flex;
        gap: 12px;
        margin-top: 30px;
        padding-top: 20px;
        border-top: 1px solid #eee;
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

    @media (max-width: 768px) {
        .template-container {
            padding: 15px;
        }

        .template-header {
            padding: 15px;
        }

        .template-card .card-body {
            padding: 15px;
        }

        .button-group {
            flex-direction: column;
        }

        .button-group .btn {
            width: 100%;
        }
    }
</style>

<div class="template-container">
    <div class="container">
        <!-- Page Header -->
        <div class="template-header">
            <h2>
                <i class="fas fa-<?= $is_edit ? 'pencil-alt' : 'plus-circle' ?> me-2"></i>
                <?= $is_edit ? 'Modifier le Modèle' : 'Créer un Nouveau Modèle' ?>
            </h2>
            <p style="color: #666; margin-top: 8px; margin-bottom: 0;">
                <?= $is_edit ? 'Modifiez les sections et le contenu du modèle' : 'Créez un nouveau modèle de spécification' ?>
            </p>
        </div>

        <!-- Error Messages -->
        <?php if ($error_message): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?= htmlspecialchars($error_message) ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST">
            <!-- Template Info Card -->
            <div class="template-card">
                <div class="card-header">
                    <h5><i class="fas fa-info-circle me-2"></i>Informations Générales</h5>
                </div>
                <div class="card-body">
                    <div class="mb-4">
                        <label for="template_name" class="form-label">Nom du Modèle <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="template_name" name="template_name" value="<?= htmlspecialchars($template_name) ?>" placeholder="Ex: Cahier des charges client" required>
                    </div>

                    <div>
                        <label for="template_description" class="form-label">Description</label>
                        <textarea class="form-control" id="template_description" name="template_description" rows="3" placeholder="Description optionnelle du modèle..."><?= htmlspecialchars($template_description) ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Sections Card -->
            <div class="template-card">
                <div class="card-header">
                    <h5>
                        <i class="fas fa-layer-group me-2"></i>
                        Sections du Modèle
                        <span class="badge bg-light text-dark ms-2" id="section-count"><?= count($sections) ?></span>
                    </h5>
                </div>
                <div class="card-body">
                    <div id="sections-container">
                        <?php foreach ($sections as $index => $section): ?>
                            <div class="section-item">
                                <div class="section-item-header">
                                    <div class="section-number"><?= $index + 1 ?></div>
                                    <button type="button" class="remove-section-btn">
                                        <i class="fas fa-trash me-1"></i>Supprimer
                                    </button>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Titre de la Section <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="section_title[]" value="<?= htmlspecialchars($section['title']) ?>" placeholder="Ex: Introduction" required>
                                </div>

                                <div>
                                    <label class="form-label">Contenu <span class="text-danger">*</span></label>
                                    <textarea class="form-control" name="section_content[]" rows="5" placeholder="Contenu de la section..." required><?= htmlspecialchars($section['content']) ?></textarea>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <button type="button" id="add-section-btn" class="btn btn-add-section">
                        <i class="fas fa-plus me-2"></i>Ajouter une Section
                    </button>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="button-group">
                <a href="templates.php" class="btn btn-danger">
                    <i class="fas fa-times me-2"></i>Annuler
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Sauvegarder le Modèle
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sectionsContainer = document.getElementById('sections-container');
    const sectionCountBadge = document.getElementById('section-count');

    function updateSectionNumbers() {
        document.querySelectorAll('.section-item').forEach((item, index) => {
            const numberDiv = item.querySelector('.section-number');
            if (numberDiv) {
                numberDiv.textContent = index + 1;
            }
        });
        sectionCountBadge.textContent = document.querySelectorAll('.section-item').length;
    }

    document.getElementById('add-section-btn').addEventListener('click', function() {
        const sectionIndex = document.querySelectorAll('.section-item').length + 1;
        const newSection = document.createElement('div');
        newSection.className = 'section-item';
        newSection.innerHTML = `
            <div class="section-item-header">
                <div class="section-number">${sectionIndex}</div>
                <button type="button" class="remove-section-btn">
                    <i class="fas fa-trash me-1"></i>Supprimer
                </button>
            </div>
            <div class="mb-3">
                <label class="form-label">Titre de la Section <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="section_title[]" placeholder="Ex: Introduction" required>
            </div>
            <div>
                <label class="form-label">Contenu <span class="text-danger">*</span></label>
                <textarea class="form-control" name="section_content[]" rows="5" placeholder="Contenu de la section..." required></textarea>
            </div>`;
        sectionsContainer.appendChild(newSection);
        updateSectionNumbers();
    });

    sectionsContainer.addEventListener('click', function(e) {
        if (e.target && (e.target.classList.contains('remove-section-btn') || e.target.closest('.remove-section-btn'))) {
            e.preventDefault();
            const btn = e.target.closest('.remove-section-btn');
            btn.closest('.section-item').remove();
            updateSectionNumbers();
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>
