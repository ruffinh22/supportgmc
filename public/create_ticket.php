<?php
/**
 * Création de Ticket - Version Corrigée
 * Correction des icônes superposées et optimisation du code
 */

// -- LOGIQUE DE TRAITEMENT DU FORMULAIRE --
require_once '../includes/session.php';
require_once "../config/database.php";
require_once "../includes/mail_functions.php";
require_once '../includes/email_template.php';

$title = $description = $service_id = $priority = $type_id = "";
$title_err = $description_err = $service_err = $priority_err = $type_err = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
        header("location: login.php");
        exit;
    }

    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        die('Erreur de sécurité CSRF !');
    }

    if (empty(trim($_POST["title"]))) { $title_err = "Veuillez entrer un titre."; } 
    else { $title = trim($_POST["title"]); }

    if (empty(trim($_POST["description"]))) { $description_err = "Veuillez entrer une description."; } 
    else { $description = trim($_POST["description"]); }

    if (empty($_POST["service_id"])) { 
        $service_err = "Veuillez choisir un service."; 
    } else { 
        $service_id = $_POST["service_id"]; 
        $type_id = $_POST["type_id"] ?? null;

        if ($type_id) {
            $stmt = mysqli_prepare($link, "SELECT id FROM ticket_types WHERE id = ? AND service_id = ?");
            mysqli_stmt_bind_param($stmt, "ii", $type_id, $service_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            if (mysqli_stmt_num_rows($stmt) == 0) {
                $type_err = "Type de ticket invalide pour ce service.";
            }
            mysqli_stmt_close($stmt);
        }
    }

    $valid_priorities = ['Basse', 'Moyenne', 'Haute', 'Urgente'];
    if (empty($_POST["priority"]) || !in_array($_POST["priority"], $valid_priorities)) { 
        $priority_err = "Veuillez choisir une priorité valide."; 
    } else { 
        $priority = $_POST["priority"]; 
    }

    if (empty($title_err) && empty($description_err) && empty($service_err) && empty($priority_err) && empty($type_err)) {
        $sql = "INSERT INTO tickets (title, description, service_id, created_by_id, status, priority, type_id, country_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        if ($stmt = mysqli_prepare($link, $sql)) {
            $status = 'Nouveau';
            $type_id_param = !empty($type_id) ? $type_id : null;
            mysqli_stmt_bind_param($stmt, "ssiissii", $title, $description, $service_id, $_SESSION["id"], $status, $priority, $type_id_param, $_SESSION["country_id"]);
            
            if (mysqli_stmt_execute($stmt)) {
                $new_ticket_id = mysqli_insert_id($link);

                // Gestion pièce jointe
                if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] == 0) {
                    $upload_dir = dirname(__DIR__) . '/uploads/';
                    if (!is_dir($upload_dir)) { mkdir($upload_dir, 0755, true); }
                    $file_name = basename($_FILES['attachment']['name']);
                    $unique_file_name = $new_ticket_id . '_' . time() . '_' . $file_name;
                    $target_file_path = $upload_dir . $unique_file_name;
                    $db_file_path = 'uploads/' . $unique_file_name;
                    $file_size = $_FILES['attachment']['size'];
                    if (move_uploaded_file($_FILES['attachment']['tmp_name'], $target_file_path)) {
                        $sql_attach = "INSERT INTO ticket_attachments (ticket_id, file_name, file_path, file_size) VALUES (?, ?, ?, ?)";
                        if ($stmt_attach = mysqli_prepare($link, $sql_attach)) {
                            mysqli_stmt_bind_param($stmt_attach, "issi", $new_ticket_id, $file_name, $db_file_path, $file_size);
                            mysqli_stmt_execute($stmt_attach);
                            mysqli_stmt_close($stmt_attach);
                        }
                    }
                }

                // Envoi emails (code inchangé...)
                header("location: index.php?ticket_created=true");
                exit();
            }
            mysqli_stmt_close($stmt);
        }
    }
}

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

include '../includes/header.php';
require_once '../includes/navigation_helpers.php';

// Chargement services
$services = [];
$sql_services = "SELECT id, name FROM services ORDER BY name";
if ($result_services = mysqli_query($link, $sql_services)) {
    while ($row = mysqli_fetch_assoc($result_services)) {
        $services[] = ['id' => (int)$row['id'], 'name' => $row['name']];
    }
    mysqli_free_result($result_services);
}

// Chargement types de tickets
$ticket_types_by_service = [];
$sql_types = "SELECT id, service_id, name FROM ticket_types ORDER BY service_id ASC, name ASC";
if ($result_types = mysqli_query($link, $sql_types)) {
    while ($row = mysqli_fetch_assoc($result_types)) {
        $service_id = (int)$row['service_id'];
        if (!isset($ticket_types_by_service[$service_id])) {
            $ticket_types_by_service[$service_id] = [];
        }
        $ticket_types_by_service[$service_id][] = [
            'id' => (int)$row['id'], 
            'name' => $row['name']
        ];
    }
    mysqli_free_result($result_types);
}

render_page_header(
    'Créer un Nouveau Ticket',
    'dashboard.php',
    'Remplissez les informations ci-dessous pour soumettre un nouveau ticket de support'
);

render_breadcrumbs([
    ['label' => 'Tickets', 'url' => 'view_ticket.php'],
    'Créer un ticket'
]);
?>

<style>
    .create-ticket-layout {
        display: flex;
        gap: 2rem;
        margin-top: 2rem;
    }
    .ticket-form-container {
        flex: 2;
    }
    .ticket-summary-container {
        flex: 1;
        position: sticky;
        top: 80px;
        height: fit-content;
    }
    .summary-card {
        background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
        border: 1px solid #e9ecef;
        border-radius: 1rem;
        padding: 2rem;
        box-shadow: 0 0.5rem 1rem rgba(0, 51, 102, 0.1);
    }
    .summary-card h3 {
        color: #003366;
        margin-bottom: 1.5rem;
        font-weight: 600;
        font-size: 1.25rem;
    }
    .summary-item {
        margin-bottom: 1rem;
        padding: 0.75rem;
        background: rgba(255, 255, 255, 0.8);
        border-radius: 0.5rem;
        border-left: 4px solid #2E8B57;
    }
    .summary-item strong {
        color: #003366;
        display: block;
        margin-bottom: 0.25rem;
        font-size: 0.875rem;
    }
    .summary-item span {
        color: #495057;
        font-weight: 500;
    }
    .priority-Basse { color: #6c757d; }
    .priority-Moyenne { color: #17a2b8; }
    .priority-Haute { color: #fd7e14; }
    .priority-Urgente { color: #dc3545; }
    .summary-placeholder {
        text-align: center;
        color: #6c757d;
        padding: 2rem;
    }

    .ticket-form-card {
        background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
        border: 1px solid #e9ecef;
        border-radius: 1rem;
        box-shadow: 0 0.5rem 1rem rgba(0, 51, 102, 0.1);
        overflow: hidden;
    }
    .ticket-form-header {
        background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%);
        color: white;
        padding: 2rem;
        border-radius: 1rem 1rem 0 0;
    }
    .ticket-form-header h1 {
        margin: 0;
        font-size: 1.75rem;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    .ticket-form-header p {
        margin: 0.5rem 0 0 0;
        opacity: 0.9;
        font-size: 1rem;
    }
    .ticket-form-body {
        padding: 2rem;
    }

    /* CORRECTION : Labels avec icônes */
    .form-label {
        color: #003366;
        font-weight: 600;
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .form-label i {
        color: #4D6F8F;
        font-size: 1rem;
    }

    /* CORRECTION : Champs sans icônes internes */
    .form-control, .form-select {
        border: 1px solid #d9d9d9;
        border-bottom: 2px solid #003366;
        border-radius: 0.5rem;
        padding: 0.75rem 1rem;
        font-size: 0.95rem;
        transition: all 0.3s ease;
        background-color: #ffffff;
        width: 100%;
    }
    
    .form-control:focus, .form-select:focus {
        border-bottom-color: #4D6F8F;
        box-shadow: 0 0 0 0.2rem rgba(0, 51, 102, 0.25);
        background-color: #ffffff;
        outline: none;
    }
    
    .form-control.is-invalid, .form-select.is-invalid {
        border-bottom-color: #dc3545;
        box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
    }

    .invalid-feedback {
        display: block;
        margin-top: 0.25rem;
        font-size: 0.875rem;
        color: #dc3545;
    }

    .ticket-form-card {
        animation: slideInUp 0.6s ease-out;
    }
    .summary-card {
        animation: slideInRight 0.6s ease-out 0.3s both;
    }

    @keyframes slideInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes slideInRight {
        from {
            opacity: 0;
            transform: translateX(30px);
        }
        to {
            opacity: 1;
            transform: translateX(0);
        }
    }

    @media (max-width: 768px) {
        .create-ticket-layout {
            flex-direction: column;
            gap: 1.5rem;
        }
        .ticket-summary-container {
            position: static;
        }
        .ticket-form-header, .ticket-form-body {
            padding: 1.5rem;
        }
        .summary-card {
            padding: 1.5rem;
        }
    }
</style>

<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="create-ticket-layout">
                <div class="ticket-form-container">
                    <div class="ticket-form-card">
                        <div class="ticket-form-header">
                            <h1>
                                <i class="fas fa-plus-circle"></i>
                                Ouvrir un Nouveau Ticket
                            </h1>
                            <p>Décrivez votre problème et nous y répondrons rapidement.</p>
                        </div>
                        <div class="ticket-form-body">
                            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="title" class="form-label">
                                            <i class="fas fa-edit"></i>
                                            <span>Titre</span>
                                        </label>
                                        <input 
                                            type="text" 
                                            name="title" 
                                            id="title" 
                                            class="form-control <?php echo (!empty($title_err)) ? 'is-invalid' : ''; ?>" 
                                            value="<?php echo htmlspecialchars($title); ?>" 
                                            placeholder="Ex: Problème d'imprimante"
                                            required
                                        >
                                        <?php if(!empty($title_err)): ?>
                                            <span class="invalid-feedback"><?php echo $title_err; ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label for="service_id" class="form-label">
                                            <i class="fas fa-cogs"></i>
                                            <span>Service Sollicité</span>
                                        </label>
                                        <select 
                                            name="service_id" 
                                            id="service_id" 
                                            class="form-select <?php echo (!empty($service_err)) ? 'is-invalid' : ''; ?>" 
                                            required
                                        >
                                            <option value="">-- Sélectionnez un service --</option>
                                            <?php foreach ($services as $srv): ?>
                                                <option value="<?php echo (string)$srv['id']; ?>" <?php if($service_id == $srv['id']) echo 'selected'; ?>>
                                                    <?php echo htmlspecialchars($srv['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if(!empty($service_err)): ?>
                                            <span class="invalid-feedback"><?php echo $service_err; ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="type_id" class="form-label">
                                            <i class="fas fa-tag"></i>
                                            <span>Type de ticket</span>
                                        </label>
                                        <select 
                                            name="type_id" 
                                            id="type_id" 
                                            class="form-select <?php echo (!empty($type_err)) ? 'is-invalid' : ''; ?>"
                                        >
                                            <option value="">Sélectionnez un type (optionnel)</option>
                                        </select>
                                        <?php if(!empty($type_err)): ?>
                                            <span class="invalid-feedback"><?php echo $type_err; ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label for="priority" class="form-label">
                                            <i class="fas fa-flag"></i>
                                            <span>Priorité</span>
                                        </label>
                                        <select 
                                            name="priority" 
                                            id="priority" 
                                            class="form-select <?php echo (!empty($priority_err)) ? 'is-invalid' : ''; ?>" 
                                            required
                                        >
                                            <option value="Basse">🟢 Basse</option>
                                            <option value="Moyenne" selected>🟡 Moyenne</option>
                                            <option value="Haute">🟠 Haute</option>
                                            <option value="Urgente">🔴 Urgente</option>
                                        </select>
                                        <?php if(!empty($priority_err)): ?>
                                            <span class="invalid-feedback"><?php echo $priority_err; ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="description" class="form-label">
                                        <i class="fas fa-comment-alt"></i>
                                        <span>Description du Problème</span>
                                    </label>
                                    <textarea 
                                        name="description" 
                                        id="description" 
                                        class="form-control <?php echo (!empty($description_err)) ? 'is-invalid' : ''; ?>" 
                                        rows="5" 
                                        placeholder="Décrivez votre problème en détail..."
                                        required
                                    ><?php echo htmlspecialchars($description); ?></textarea>
                                    <?php if(!empty($description_err)): ?>
                                        <span class="invalid-feedback"><?php echo $description_err; ?></span>
                                    <?php endif; ?>
                                </div>

                                <div class="mb-4">
                                    <label for="attachment" class="form-label">
                                        <i class="fas fa-paperclip"></i>
                                        <span>Pièce jointe (facultatif)</span>
                                    </label>
                                    <input 
                                        class="form-control" 
                                        type="file" 
                                        name="attachment" 
                                        id="attachment" 
                                        accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx,.txt"
                                    >
                                    <small class="text-muted d-block mt-2" id="file-info">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Formats acceptés : JPG, PNG, GIF, PDF, DOC, DOCX, TXT (max 10MB)
                                    </small>
                                </div>

                                <div class="d-flex gap-2 mt-4" style="justify-content: flex-start; align-items: center;">
                                    <button 
                                        type="submit" 
                                        class="btn btn-lg fw-bold rounded-pill flex-grow-1" 
                                        style="background: linear-gradient(135deg, #2E8B57 0%, #28a745 100%); border: none; color: white; box-shadow: 0 4px 15px rgba(46, 139, 87, 0.3);"
                                    >
                                        <i class="fas fa-paper-plane me-2"></i>
                                        Soumettre le Ticket
                                    </button>
                                    <a 
                                        href="dashboard.php" 
                                        class="btn btn-md fw-bold rounded-pill" 
                                        style="background: linear-gradient(135deg, #DC3545 0%, #C82333 100%); border: none; color: white; text-decoration: none; flex-shrink: 0; padding: 0.5rem 1.5rem;"
                                    >
                                        <i class="fas fa-times me-2"></i>
                                        Annuler
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="ticket-summary-container">
                    <div class="summary-card">
                        <h3><i class="fas fa-chart-line me-2"></i>Récapitulatif en direct</h3>
                        <div id="summary-content">
                            <div class="summary-placeholder">
                                <p><i class="fas fa-info-circle me-2"></i>Sélectionnez une priorité pour voir une estimation.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const ticketTypesByServiceRaw = <?php echo json_encode($ticket_types_by_service, JSON_PRETTY_PRINT); ?>;

let ticketTypesByService = {};
if (ticketTypesByServiceRaw && typeof ticketTypesByServiceRaw === 'object') {
    for (const key in ticketTypesByServiceRaw) {
        if (ticketTypesByServiceRaw.hasOwnProperty(key)) {
            ticketTypesByService[String(key)] = ticketTypesByServiceRaw[key];
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const prioritySelect = document.getElementById('priority');
    const summaryContent = document.getElementById('summary-content');
    const serviceSelect = document.getElementById('service_id');
    const typeSelect = document.getElementById('type_id');

    function updateSummary(priority) {
        if (!priority) {
            summaryContent.innerHTML = '<div class="summary-placeholder"><p><i class="fas fa-info-circle me-2"></i>Sélectionnez une priorité.</p></div>';
            return;
        }
        
        summaryContent.innerHTML = '<div class="summary-placeholder"><p><i class="fas fa-spinner fa-spin me-2"></i>Calcul...</p></div>';
        
        fetch(`get_ticket_position.php?priority=${encodeURIComponent(priority)}`)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    summaryContent.innerHTML = `<div class="summary-placeholder"><p class="text-danger">${data.error}</p></div>`;
                    return;
                }
                summaryContent.innerHTML = `
                    <div class="summary-item">
                        <strong><i class="fas fa-flag me-2"></i>Priorité :</strong>
                        <span class="priority-${data.priority}">${data.priority}</span>
                    </div>
                    <div class="summary-item">
                        <strong><i class="fas fa-list-ol me-2"></i>Position estimée :</strong>
                        <span>#${data.position}</span>
                    </div>
                    <hr>
                    <p class="small text-muted"><i class="fas fa-info-circle me-1"></i>Estimation basée sur la file d'attente actuelle.</p>
                `;
            })
            .catch(error => {
                console.error('Erreur:', error);
                summaryContent.innerHTML = '<div class="summary-placeholder"><p class="text-warning">Impossible de calculer.</p></div>';
            });
    }

    function updateTicketTypes(serviceId) {
        typeSelect.innerHTML = '';
        typeSelect.disabled = true;
        
        if (!serviceId) {
            typeSelect.innerHTML = '<option value="">Sélectionnez d\'abord un service</option>';
            return;
        }
        
        const types = ticketTypesByService[String(serviceId)];
        
        if (!types || types.length === 0) {
            typeSelect.innerHTML = '<option value="">Aucun type disponible</option>';
            return;
        }
        
        const defaultOption = document.createElement('option');
        defaultOption.value = '';
        defaultOption.textContent = 'Sélectionnez un type (optionnel)';
        typeSelect.appendChild(defaultOption);
        
        types.forEach(type => {
            const option = document.createElement('option');
            option.value = type.id;
            option.textContent = type.name;
            typeSelect.appendChild(option);
        });
        
        typeSelect.disabled = false;
    }

    prioritySelect.addEventListener('change', function() {
        updateSummary(this.value);
    });

    serviceSelect.addEventListener('change', function() {
        updateTicketTypes(this.value);
    });

    updateSummary(prioritySelect.value);
    if (serviceSelect.value) {
        updateTicketTypes(serviceSelect.value);
    }
});
</script>

<?php include '../includes/footer.php'; ?>
 