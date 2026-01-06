<?php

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
    if (empty($_POST["priority"]) || !in_array($_POST["priority"], $valid_priorities)) { $priority_err = "Veuillez choisir une priorité valide."; } 
    else { $priority = $_POST["priority"]; }

    if (empty($title_err) && empty($description_err) && empty($service_err) && empty($priority_err) && empty($type_err)) {
        $sql = "INSERT INTO tickets (title, description, service_id, created_by_id, status, priority, type_id, country_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        if ($stmt = mysqli_prepare($link, $sql)) {
            $status = 'Nouveau'; // Définir explicitement le statut
            $type_id_param = !empty($type_id) ? $type_id : null;
            mysqli_stmt_bind_param($stmt, "ssiissii", $title, $description, $service_id, $_SESSION["id"], $status, $priority, $type_id_param, $_SESSION["country_id"]);
            if (mysqli_stmt_execute($stmt)) {
                $new_ticket_id = mysqli_insert_id($link);

                // --- Gestion de la pièce jointe ---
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

                // --- ENVOI DE L'EMAIL DE CONFIRMATION À L'UTILISATEUR ---
                $user_email = $_SESSION['email'];
                $user_name = $_SESSION['username'];

                $sql_high_priority = "SELECT COUNT(*) as count FROM tickets WHERE (priority = 'Haute' OR priority = 'Urgente') AND status IN ('Ouvert', 'En cours')";
                $result_high_priority = mysqli_query($link, $sql_high_priority);
                $high_priority_count = ($result_high_priority) ? mysqli_fetch_assoc($result_high_priority)['count'] : 0;

                $sql_position = "SELECT COUNT(*) as position FROM tickets WHERE status IN ('Nouveau', 'Ouvert') AND created_at <= (SELECT created_at FROM tickets WHERE id = ?)";
                $stmt_pos = mysqli_prepare($link, $sql_position);
                mysqli_stmt_bind_param($stmt_pos, "i", $new_ticket_id);
                mysqli_stmt_execute($stmt_pos);
                $ticket_position = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_pos))['position'] ?? 'N/A';
                mysqli_stmt_close($stmt_pos);

                $email_subject = "Confirmation de votre ticket #$new_ticket_id : $title";
                $ticket_url = 'http://' . $_SERVER['HTTP_HOST'] . str_replace('create_ticket.php', 'view_ticket.php?id=' . $new_ticket_id, $_SERVER['PHP_SELF']);
                $email_body = generate_ticket_confirmation_email($user_name, $new_ticket_id, $title, $high_priority_count, $ticket_position, $ticket_url);
                send_notification_email($user_email, $email_subject, $email_body);

                // --- Notification pour les agents de support ---
                // --- Notification dynamique pour les agents du service et pays concernés ---
                $service_name = 'Non spécifié';
                $sql_service = "SELECT name FROM services WHERE id = ?";
                if ($stmt_service = mysqli_prepare($link, $sql_service)) {
                    mysqli_stmt_bind_param($stmt_service, "i", $service_id);
                    if (mysqli_stmt_execute($stmt_service)) {
                        $result_service = mysqli_stmt_get_result($stmt_service);
                        if ($row_service = mysqli_fetch_assoc($result_service)) {
                            $service_name = $row_service['name'];
                        }
                    }
                    mysqli_stmt_close($stmt_service);
                }
                // --- Récupérer la direction de l'utilisateur ---
                $user_direction = 'Non spécifiée';
                $sql_direction = "SELECT d.name FROM directions d JOIN users u ON d.id = u.direction_id WHERE u.id = ?";
                if ($stmt_direction = mysqli_prepare($link, $sql_direction)) {
                    mysqli_stmt_bind_param($stmt_direction, "i", $_SESSION['id']);
                    if (mysqli_stmt_execute($stmt_direction)) {
                        $result_direction = mysqli_stmt_get_result($stmt_direction);
                        if ($row_direction = mysqli_fetch_assoc($result_direction)) {
                            $user_direction = $row_direction['name'];
                        }
                    }
                    mysqli_stmt_close($stmt_direction);
                }

                $agent_subject = "Nouveau Ticket #$new_ticket_id: $title";
                $agent_body = generate_agent_notification_email($user_name, $new_ticket_id, $title, $service_name, $ticket_url, $description, $priority, $user_direction);
                // Récupérer les agents du même service et pays
                $sql_agents = "SELECT email FROM users WHERE (role = 'agent' OR role = 'admin') AND service_id = ? AND country_id = ? AND email IS NOT NULL AND email != ''";
                if ($stmt_agents = mysqli_prepare($link, $sql_agents)) {
                    mysqli_stmt_bind_param($stmt_agents, "ii", $service_id, $_SESSION["country_id"]);
                    if (mysqli_stmt_execute($stmt_agents)) {
                        $result_agents = mysqli_stmt_get_result($stmt_agents);
                        while ($row_agent = mysqli_fetch_assoc($result_agents)) {
                            $agent_email = $row_agent['email'];
                            if (!empty($agent_email) && filter_var($agent_email, FILTER_VALIDATE_EMAIL)) {
                                send_notification_email($agent_email, $agent_subject, $agent_body);
                            }
                        }
                    }
                    mysqli_stmt_close($stmt_agents);
                }

                header("location: index.php?ticket_created=true");
                exit();
            } else {
                echo "Oops! Quelque chose s'est mal passé. Veuillez réessayer plus tard.";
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

$services = [];
$sql_services = "SELECT id, name FROM services ORDER BY name";
if ($result_services = mysqli_query($link, $sql_services)) {
    while ($row = mysqli_fetch_assoc($result_services)) {
        $services[] = $row;
    }
}
// Charger tous les types de tickets groupés par service
$ticket_types_by_service = [];
$sql_types = "SELECT id, service_id, name FROM ticket_types ORDER BY name";
if ($result_types = mysqli_query($link, $sql_types)) {
    while ($row = mysqli_fetch_assoc($result_types)) {
        $ticket_types_by_service[$row['service_id']][] = $row;
    }
}
?>

<style>
    .create-ticket-layout {
        display: flex;
        gap: 2rem;
    }
    .ticket-form-container {
        flex: 2;
    }
    .ticket-summary-container {
        flex: 1;
        position: sticky;
        top: 80px; /* Adjust based on your header height */
        height: fit-content;
    }
    .summary-card {
        background-color: #f8f9fa;
        border: 1px solid #dee2e6;
        border-radius: .5rem;
        padding: 1.5rem;
    }
    .summary-card h3 {
        color: #0d6efd;
        margin-bottom: 1.5rem;
        border-bottom: 2px solid #0d6efd;
        padding-bottom: .5rem;
    }
    .summary-item {
        display: flex;
        justify-content: space-between;
        font-size: 1.1rem;
        margin-bottom: 1rem;
    }
    .summary-item strong {
        color: #495057;
    }
    .summary-item span {
        font-weight: bold;
        color: #212529;
    }
    .priority-Basse { color: #198754; }
    .priority-Moyenne { color: #0d6efd; }
    .priority-Haute { color: #ffc107; }
    .priority-Urgente { color: #dc3545; }
    .summary-placeholder {
        color: #6c757d;
        text-align: center;
        padding: 2rem;
    }
</style>

<div class="container mt-4">
    <div class="create-ticket-layout">
        <div class="ticket-form-container">
            <div class="auth-card">
                <div class="auth-header">
                    <h1>Ouvrir un Nouveau Ticket</h1>
                    <p class="lead mb-0">Décrivez votre problème et nous y répondrons rapidement.</p>
                </div>
                <div class="auth-body">
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        
                        <div class="mb-3">
                            <label for="title" class="form-label">Titre</label>
                            <input type="text" name="title" id="title" class="form-control <?php echo (!empty($title_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($title); ?>" required autofocus>
                            <span class="invalid-feedback"><?php echo $title_err; ?></span>
                        </div>

                        <div class="row">
                            <div class="mb-3">
                            <label for="service_id" class="form-label">Service Sollicité</label>
                            <select name="service_id" id="service_id" class="form-select <?php echo (!empty($service_err)) ? 'is-invalid' : ''; ?>" required>
                                <option value="">Sélectionnez un service</option>
                                <?php foreach ($services as $srv): ?>
                                    <option value="<?php echo $srv['id']; ?>" <?php if($service_id == $srv['id']) echo 'selected'; ?>><?php echo htmlspecialchars($srv['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span class="invalid-feedback"><?php echo $service_err; ?></span>
                        </div>
                        <div class="mb-3">
                            <label for="type_id" class="form-label">Type de ticket</label>
                            <select name="type_id" id="type_id" class="form-select <?php echo (!empty($type_err)) ? 'is-invalid' : ''; ?>">
                                <option value="">Sélectionnez d'abord un service</option>
                            </select>
                            <span class="invalid-feedback"><?php echo $type_err; ?></span>
                        </div>
                            <div class="col-md-6 mb-3">
                                <label for="priority" class="form-label">Priorité</label>
                                <select name="priority" id="priority" class="form-select <?php echo (!empty($priority_err)) ? 'is-invalid' : ''; ?>" required>
                                    <option value="Basse">Basse</option>
                                    <option value="Moyenne" selected>Moyenne</option>
                                    <option value="Haute">Haute</option>
                                    <option value="Urgente">Urgente</option>
                                </select>
                                <span class="invalid-feedback"><?php echo $priority_err; ?></span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description du Problème</label>
                            <textarea name="description" id="description" class="form-control <?php echo (!empty($description_err)) ? 'is-invalid' : ''; ?>" rows="5" required><?php echo htmlspecialchars($description); ?></textarea>
                            <span class="invalid-feedback"><?php echo $description_err; ?></span>
                        </div>

                        <div class="mb-3">
                            <label for="attachment" class="form-label">Pièce jointe (facultatif)</label>
                            <input class="form-control" type="file" name="attachment" id="attachment">
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-danger">Soumettre le Ticket</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="ticket-summary-container">
            <div class="summary-card">
                <h3>Récapitulatif en direct</h3>
                <div id="summary-content">
                    <div class="summary-placeholder">
                        <p>Veuillez sélectionner une priorité pour estimer la position de votre ticket.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Types de tickets par service (transmis depuis PHP)
const ticketTypesByService = <?php echo json_encode($ticket_types_by_service); ?>;

document.addEventListener('DOMContentLoaded', function() {
    const prioritySelect = document.getElementById('priority');
    const summaryContent = document.getElementById('summary-content');
    const serviceSelect = document.getElementById('service_id');
    const typeSelect = document.getElementById('type_id');

    function updateSummary(priority) {
        summaryContent.innerHTML = '<div class="summary-placeholder"><p>Calcul en cours...</p></div>';
        fetch(`get_ticket_position.php?priority=${priority}`)
            .then(response => {
                if (!response.ok) throw new Error('La réponse du réseau était incorrecte.');
                return response.json();
            })
            .then(data => {
                if (data.error) {
                    summaryContent.innerHTML = `<div class="summary-placeholder"><p class="text-danger">${data.error}</p></div>`;
                    return;
                }
                summaryContent.innerHTML = `
                    <div class="summary-item">
                        <strong>Priorité choisie :</strong>
                        <span class="priority-${data.priority}">${data.priority}</span>
                    </div>
                    <div class="summary-item">
                        <strong>Position estimée :</strong>
                        <span>${data.position}</span>
                    </div>
                    <hr>
                    <p class="small text-muted">Cette position est une estimation basée sur la file d'attente actuelle et peut évoluer.</p>
                `;
            })
            .catch(error => {
                console.error('Erreur lors de la récupération de la position du ticket:', error);
                summaryContent.innerHTML = '<div class="summary-placeholder"><p class="text-danger">Impossible de calculer la position pour le moment.</p></div>';
            });
    }

    // Mettre à jour le récapitulatif lorsque la priorité change
    prioritySelect.addEventListener('change', function() {
        updateSummary(this.value);
    });
    updateSummary(prioritySelect.value);

    // Mettre à jour la liste des types de tickets selon le service choisi
    function updateTypeOptions(serviceId) {
        typeSelect.innerHTML = '';
        if (ticketTypesByService[serviceId]) {
            typeSelect.innerHTML += '<option value="">Sélectionnez un type</option>';
            ticketTypesByService[serviceId].forEach(function(type) {
                typeSelect.innerHTML += `<option value="${type.id}">${type.name}</option>`;
            });
            typeSelect.disabled = false;
        } else {
            typeSelect.innerHTML = '<option value="">Aucun type disponible pour ce service</option>';
            typeSelect.disabled = true;
        }
    }
    serviceSelect.addEventListener('change', function() {
        updateTypeOptions(this.value);
    });
    // Initialiser si un service est déjà sélectionné
    if (serviceSelect.value) {
        updateTypeOptions(serviceSelect.value);
    }
});
</script>

<?php include '../includes/footer.php'; ?>