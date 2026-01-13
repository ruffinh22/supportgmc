<?php
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/mail_functions.php';

$email = $username = "";
$email_err = $username_err = $message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Valider le nom d'utilisateur
    if (empty(trim($_POST["username"]))) {
        $username_err = "Veuillez entrer votre nom d'utilisateur.";
    } else {
        $username = trim($_POST["username"]);
    }

    // Valider l'e-mail
    if (empty(trim($_POST["email"]))) {
        $email_err = "Veuillez entrer votre adresse e-mail.";
    } else {
        $email = trim($_POST["email"]);
    }

    if (empty($email_err) && empty($username_err)) {
        // Préparer une déclaration de sélection
        $sql = "SELECT id, username FROM users WHERE email = ? AND username = ?";

        if ($stmt = mysqli_prepare($link, $sql)) {
            mysqli_stmt_bind_param($stmt, "ss", $param_email, $param_username);
            $param_email = $email;
            $param_username = $username;

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_store_result($stmt);

                                if (mysqli_stmt_num_rows($stmt) == 1) {
                    mysqli_stmt_bind_result($stmt, $user_id, $username);
                    mysqli_stmt_fetch($stmt);
                    // L'utilisateur existe, générer un jeton
                    $token = bin2hex(random_bytes(50));
                    $expires = date("U") + 1800; // 30 minutes

                    $sql_update = "UPDATE users SET reset_token = ?, reset_token_expires_at = ? WHERE email = ?";

                    if ($stmt_update = mysqli_prepare($link, $sql_update)) {
                        $expires_datetime = date("Y-m-d H:i:s", $expires);
                        mysqli_stmt_bind_param($stmt_update, "sss", $token, $expires_datetime, $email);
                        mysqli_stmt_execute($stmt_update);

                        // Envoyer l'e-mail (nécessite une configuration de serveur de messagerie)
                        $reset_link = 'http://' . $_SERVER['HTTP_HOST'] . '/supportgmc/public/reset_password.php?token=' . $token;
                        $subject = "Réinitialisation de votre mot de passe";
                        $body = "Bonjour,\n\nPour réinitialiser votre mot de passe, veuillez cliquer sur le lien suivant :\n" . $reset_link . "\n\nCe lien expirera dans 30 minutes.\n\nSi vous n'avez pas demandé cette réinitialisation, veuillez ignorer cet e-mail.";
                        $headers = "From: no-reply@votredomaine.com";

                        $email_subject = 'Réinitialisation de votre mot de passe';
                        $email_body = get_reset_password_email_body($username, $reset_link);

                        if (send_notification_email($email, $email_subject, $email_body)) {
                            $message = "Un e-mail de réinitialisation a été envoyé à votre adresse. Veuillez consulter votre boîte de réception.";
                        } else {
                            $email_err = "Impossible d'envoyer l'e-mail de réinitialisation. Veuillez contacter un administrateur.";
                        }
                    }
                } else {
                    $email_err = "Aucun compte trouvé avec cette combinaison.";
                }
            } else {
                echo "Oops! Une erreur est survenue. Veuillez réessayer plus tard.";
            }
            mysqli_stmt_close($stmt);
        }
    }
    mysqli_close($link);
}

include '../includes/header.php';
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
    max-width: 380px;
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

.form-control {
    border: 2px solid #e5e7eb !important;
    border-radius: 8px;
    padding: 12px 14px;
    font-size: 0.95rem;
    transition: all 0.3s ease;
    background: white !important;
    margin-bottom: 4px;
    box-shadow: none !important;
}

.form-control:focus {
    border-color: #003366 !important;
    box-shadow: 0 0 0 3px rgba(0, 51, 102, 0.1) !important;
    background: white !important;
    outline: none !important;
}

.form-control.is-invalid {
    border-color: #ef4444 !important;
    box-shadow: none !important;
}

.form-control.is-invalid:focus {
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
        padding: 15px;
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
.text-center a:focus-visible {
    outline: 2px solid #003366;
    outline-offset: 2px;
}
</style>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <h1>Mot de passe oublié</h1>
            <p>Entrez vos identifiants pour recevoir un lien de réinitialisation</p>
        </div>

        <div class="auth-body">
            <?php if (!empty($message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert" aria-live="polite" aria-atomic="true">
                    <i class="fas fa-check-circle me-2" aria-hidden="true"></i>
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer le message de succès"></button>
                </div>
            <?php endif; ?>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" novalidate role="form" aria-label="Formulaire de réinitialisation de mot de passe">
                <div class="mb-3">
                    <label for="username" class="form-label">
                        <i class="fas fa-user" aria-hidden="true"></i>
                        Nom d'utilisateur
                    </label>
                    <input type="text"
                           name="username"
                           id="username"
                           class="form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>"
                           value="<?php echo htmlspecialchars($username); ?>"
                           placeholder="Entrez votre nom d'utilisateur"
                           required
                           autocomplete="username"
                           aria-required="true"
                           aria-describedby="<?php echo (!empty($username_err)) ? 'username-error' : ''; ?>"
                           maxlength="50">
                    <?php if (!empty($username_err)): ?>
                        <div class="invalid-feedback" id="username-error" role="alert">
                            <?php echo htmlspecialchars($username_err); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">
                        <i class="fas fa-envelope" aria-hidden="true"></i>
                        Adresse e-mail
                    </label>
                    <input type="email"
                           name="email"
                           id="email"
                           class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>"
                           value="<?php echo htmlspecialchars($email); ?>"
                           placeholder="Entrez votre adresse e-mail"
                           required
                           autocomplete="email"
                           aria-required="true"
                           aria-describedby="<?php echo (!empty($email_err)) ? 'email-error' : ''; ?>"
                           maxlength="100">
                    <?php if (!empty($email_err)): ?>
                        <div class="invalid-feedback" id="email-error" role="alert">
                            <?php echo htmlspecialchars($email_err); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <button type="submit" class="btn btn-primary" aria-label="Envoyer le lien de réinitialisation">
                        <i class="fas fa-paper-plane me-2" aria-hidden="true"></i>
                        Envoyer le lien
                    </button>
                </div>

                <div class="text-center">
                    <!-- Lien de retour supprimé selon les instructions -->
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
