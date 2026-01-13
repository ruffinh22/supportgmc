<?php
error_reporting(E_ALL); // Affiche toutes les erreurs
ini_set('display_errors', 1); // Active l'affichage des erreurs
require_once '../includes/session.php';
// Vérifier si l'utilisateur est déjà connecté, le rediriger si c'est le cas
if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true){
    header("location: index.php");
    exit;
}
// header.php gère la session et doit être inclus en premier.
include '../includes/header.php';
require_once "../config/database.php";
require_once '../includes/mail_functions.php';
require_once '../includes/email_template.php';

$username = $email = $password = $role = $service_id = $country_id = $direction_id = "";
$username_err = $email_err = $password_err = $csrf_err = $role_err = $service_err = $country_err = "";

// Charger les services
$services = [];
$sql_services = "SELECT id, name FROM services ORDER BY name";
if($result_services = mysqli_query($link, $sql_services)){
    while($row = mysqli_fetch_assoc($result_services)){
        $services[] = $row;
    }
}
// Charger les pays
$countries = [];
$sql_countries = "SELECT id, name FROM countries ORDER BY name";
if($result_countries = mysqli_query($link, $sql_countries)){
    while($row = mysqli_fetch_assoc($result_countries)){
        $countries[] = $row;
    }
}

// Charger les directions
$directions = [];
$sql_directions = "SELECT id, name FROM directions ORDER BY name";
if($result_directions = mysqli_query($link, $sql_directions)){
    while($row = mysqli_fetch_assoc($result_directions)){
        $directions[] = $row;
    }
}


if($_SERVER["REQUEST_METHOD"] == "POST"){

    if(!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])){
        $csrf_err = "La vérification de sécurité a échoué. Veuillez réessayer.";
    } else {
        // Champs supplémentaires
        $role = 'client'; // Forcer le rôle à 'client'
        $service_id = !empty($_POST['service_id']) ? (int)$_POST['service_id'] : null;
        $country_id = !empty($_POST['country_id']) ? (int)$_POST['country_id'] : null;
        $direction_id = !empty($_POST['direction_id']) ? (int)$_POST['direction_id'] : null;

    
        if(empty(trim($_POST["username"]))){ $username_err = "Veuillez entrer un nom d'utilisateur."; }
        else {
            $sql = "SELECT id FROM users WHERE username = ?";
            if($stmt = mysqli_prepare($link, $sql)){
                mysqli_stmt_bind_param($stmt, "s", $param_username);
                $param_username = trim($_POST["username"]);
                if(mysqli_stmt_execute($stmt)){
                    mysqli_stmt_store_result($stmt);
                    if(mysqli_stmt_num_rows($stmt) == 1){ $username_err = "Ce nom d'utilisateur est déjà pris."; }
                    else{ $username = trim($_POST["username"]); }
                } else { echo "Oops! Quelque chose s'est mal passé."; }
                mysqli_stmt_close($stmt);
            }
        }

        if(empty(trim($_POST["email"]))){ $email_err = "Veuillez entrer une adresse email."; }
        else {
            $sql = "SELECT id FROM users WHERE email = ?";
            if($stmt = mysqli_prepare($link, $sql)){
                mysqli_stmt_bind_param($stmt, "s", $param_email);
                $param_email = trim($_POST["email"]);
                if(mysqli_stmt_execute($stmt)){
                    mysqli_stmt_store_result($stmt);
                    if(mysqli_stmt_num_rows($stmt) == 1){ $email_err = "Cette adresse email est déjà utilisée."; }
                    else{ $email = trim($_POST["email"]); }
                } else { echo "Oops! Quelque chose s'est mal passé."; }
                mysqli_stmt_close($stmt);
            }
        }

        if(empty(trim($_POST["password"]))){ $password_err = "Veuillez entrer un mot de passe."; }
        elseif(strlen(trim($_POST["password"])) < 6){ $password_err = "Le mot de passe doit contenir au moins 6 caractères."; }
        else { $password = trim($_POST["password"]); }
        
        if(empty($username_err) && empty($email_err) && empty($password_err) && empty($role_err) && empty($service_err)){
            $sql = "INSERT INTO users (username, email, password, role, service_id, country_id, direction_id) VALUES (?, ?, ?, ?, ?, ?, ?)";
            if($stmt = mysqli_prepare($link, $sql)){
                mysqli_stmt_bind_param($stmt, "ssssiii", $param_username, $param_email, $param_password, $param_role, $param_service_id, $param_country_id, $param_direction_id);
                $param_username = $username;
                $param_email = $email;
                $param_password = password_hash($password, PASSWORD_DEFAULT);
                $param_role = $role;
                $param_service_id = $service_id;
                $param_country_id = $country_id;
                $param_direction_id = $direction_id;
                if(mysqli_stmt_execute($stmt)){
                    // Préparer et envoyer l'e-mail de bienvenue
                    $login_url = $base_url . '/login.php';
                    $email_subject = 'Bienvenue sur Support GMC !';
                    $email_body = get_welcome_email_body($username, $login_url);
                    
                    // Envoyer l'e-mail sans bloquer l'utilisateur en cas d'échec
                    send_notification_email($email, $email_subject, $email_body);

                    // Rediriger vers la page de connexion avec un message de succès
                    header("location: login.php?registration_success=true");
                    exit;
                } else { echo "Oops! Quelque chose s'est mal passé."; }
                mysqli_stmt_close($stmt);
            }
        }
    }
    mysqli_close($link);
}
?>

<style>
/* RESET ET BASE */
* {
    box-sizing: border-box;
}

body {
    background: linear-gradient(135deg, #f5f7fa 0%, #f0f2f5 100%);
    min-height: 100vh;
    margin: 0;
    padding: 50px 20px 20px 20px; /* padding-top pour navbar, padding horizontal pour espacement */
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    box-sizing: border-box;
}

/* CONTENEUR PRINCIPAL */
.auth-container {
    width: 100%;
    max-width: 420px; /* Un peu plus large pour le formulaire d'inscription */
    margin: 0 auto; /* centrage horizontal */
    display: flex;
    justify-content: center;
}

/* CARTE PRINCIPALE */
.auth-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
    overflow: hidden;
    animation: slideIn 0.5s ease-out;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* EN-TÊTE */
.auth-header {
    background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%);
    padding: 20px;
    text-align: center;
    color: white;
}

.auth-header h1 {
    font-size: 1.5rem;
    font-weight: 700;
    margin: 0 0 5px 0;
    letter-spacing: -0.5px;
}

.auth-header p {
    margin: 0;
    opacity: 0.9;
    font-size: 0.9rem;
    font-weight: 400;
}

/* CORPS */
.auth-body {
    padding: 25px;
}

/* ALERTES */
.alert {
    border-radius: 8px;
    border: none;
    margin-bottom: 15px;
    padding: 12px 15px;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.alert-success {
    background: linear-gradient(135deg, rgba(34, 197, 94, 0.1) 0%, rgba(22, 163, 74, 0.1) 100%);
    border-left: 4px solid #16a34a;
    color: #15803d;
}

.alert-danger {
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.1) 0%, rgba(220, 38, 38, 0.1) 100%);
    border-left: 4px solid #dc2626;
    color: #dc2626;
}

/* FORMULAIRE */
.form-label {
    font-weight: 600;
    color: #374151;
    font-size: 0.875rem;
    margin-bottom: 6px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.form-control, .form-select {
    border: 2px solid #e5e7eb !important;
    border-radius: 8px;
    padding: 12px 14px;
    font-size: 0.95rem;
    transition: all 0.3s ease;
    background: white !important;
    margin-bottom: 4px;
    box-shadow: none !important;
}

.form-control:focus, .form-select:focus {
    border-color: #003366 !important;
    box-shadow: 0 0 0 3px rgba(0, 51, 102, 0.1) !important;
    background: white !important;
    outline: none !important;
}

.form-control.is-invalid, .form-select.is-invalid {
    border-color: #ef4444 !important;
    box-shadow: none !important;
}

.form-control.is-invalid:focus, .form-select.is-invalid:focus {
    box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1) !important;
}

.invalid-feedback {
    font-size: 0.8rem;
    color: #dc2626;
    margin-top: 4px;
    font-weight: 500;
}

/* BOUTON */
.btn {
    border: none;
    border-radius: 8px;
    font-weight: 600;
    padding: 12px 20px;
    font-size: 0.95rem;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    cursor: pointer;
    width: 100%;
}

.btn-primary {
    background: linear-gradient(135deg, #003366 0%, #4D6F8F 100%);
    color: white;
}

.btn-primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 6px 15px rgba(0, 51, 102, 0.25);
    color: white;
}

.btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none !important;
}

/* LIEN RETOUR */
.text-center {
    text-align: center !important;
    margin-top: 15px;
}

.text-center a {
    color: #003366;
    text-decoration: none;
    font-size: 0.9rem;
    font-weight: 600;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.text-center a:hover {
    color: #4D6F8F;
    transform: translateX(-2px);
}

/* RESPONSIVE */
@media (max-width: 480px) {
    body {
        padding: 60px 15px 20px 15px;
    }

    .auth-card {
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    }

    .auth-header {
        padding: 15px;
    }

    .auth-header h1 {
        font-size: 1.3rem;
    }

    .auth-body {
        padding: 20px;
    }
}

/* ACCESSIBILITÉ */
@media (prefers-reduced-motion: reduce) {
    * {
        animation-duration: 0.01ms !important;
        transition-duration: 0.01ms !important;
    }
}

/* FOCUS */
.btn:focus-visible,
.form-control:focus-visible,
.form-select:focus-visible,
.text-center a:focus-visible {
    outline: 2px solid #003366;
    outline-offset: 2px;
}
</style>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <i class="fas fa-user-plus" aria-hidden="true"></i>
            <h1>Créer un Compte</h1>
            <p>Rejoignez Support GMC dès maintenant</p>
        </div>
        <div class="auth-body">
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" role="form" aria-label="Formulaire d'inscription">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <?php if(!empty($csrf_err)): ?>
                    <div class="alert alert-danger" role="alert" aria-live="assertive" aria-atomic="true">
                        <i class="fas fa-exclamation-triangle me-2" aria-hidden="true"></i>
                        <?php echo $csrf_err; ?>
                    </div>
                <?php endif; ?>

                <div class="mb-3">
                    <label for="username" class="form-label">
                        <i class="fas fa-user" aria-hidden="true"></i>Nom d'utilisateur
                    </label>
                    <input type="text" name="username" id="username" class="form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>" 
                           value="<?php echo htmlspecialchars($username); ?>" placeholder="Choisissez un identifiant unique" 
                           required aria-required="true" <?php echo (!empty($username_err)) ? 'aria-invalid="true" aria-describedby="username_error"' : ''; ?>>
                    <?php if(!empty($username_err)): ?>
                        <span class="invalid-feedback" id="username_error" role="alert"><?php echo $username_err; ?></span>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">
                        <i class="fas fa-envelope" aria-hidden="true"></i>Adresse Email
                    </label>
                    <input type="email" name="email" id="email" class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" 
                           value="<?php echo htmlspecialchars($email); ?>" placeholder="exemple@domaine.com" 
                           required aria-required="true" <?php echo (!empty($email_err)) ? 'aria-invalid="true" aria-describedby="email_error"' : ''; ?>>
                    <?php if(!empty($email_err)): ?>
                        <span class="invalid-feedback" id="email_error" role="alert"><?php echo $email_err; ?></span>
                    <?php endif; ?>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label">
                        <i class="fas fa-lock" aria-hidden="true"></i>Mot de Passe
                    </label>
                    <input type="password" name="password" id="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>" 
                           placeholder="Minimum 6 caractères" required aria-required="true" 
                           <?php echo (!empty($password_err)) ? 'aria-invalid="true" aria-describedby="password_error"' : ''; ?>>
                    <small style="color: #999; margin-top: 6px; display: block;">Minimum 6 caractères pour sécuriser votre compte</small>
                    <?php if(!empty($password_err)): ?>
                        <span class="invalid-feedback" id="password_error" role="alert"><?php echo $password_err; ?></span>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label for="country_id" class="form-label">
                        <i class="fas fa-globe" aria-hidden="true"></i>Pays
                    </label>
                    <select name="country_id" id="country_id" class="form-select" aria-label="Sélectionnez votre pays">
                        <option value="">-- Non spécifié --</option>
                        <?php foreach($countries as $country): ?>
                            <option value="<?php echo $country['id']; ?>" <?php if($country_id == $country['id']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($country['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="direction_id" class="form-label">
                        <i class="fas fa-building" aria-hidden="true"></i>Direction
                    </label>
                    <select name="direction_id" id="direction_id" class="form-select" aria-label="Sélectionnez votre direction">
                        <option value="">-- Non spécifié --</option>
                        <?php foreach($directions as $direction): ?>
                            <option value="<?php echo $direction['id']; ?>" <?php if($direction_id == $direction['id']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($direction['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-primary" aria-label="Créer mon compte et m'inscrire">
                        <i class="fas fa-arrow-right me-2" aria-hidden="true"></i>Créer mon Compte
                    </button>
                </div>

                <div class="text-center">
                    <p class="mb-0">Vous avez déjà un compte ? <a href="login.php" class="link-secondary" aria-label="Accéder à la page de connexion">
                        <i class="fas fa-sign-in-alt" aria-hidden="true"></i>Connectez-vous ici
                    </a></p>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
