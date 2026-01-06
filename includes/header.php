<?php 
require_once __DIR__ . '/../config/app_config.php'; // Définit $base_url
require_once __DIR__ . '/session.php'; // Gère le démarrage de la session et le token CSRF
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <!-- Le chemin vers le favicon est maintenant dynamique -->
    <link rel="icon" href="/img/favicon.ico">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SUPPORT GMC</title>
    
    <!-- --- AMÉLIORATION : Dépendances locales --- -->
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="/vendor/bootstrap/css/bootstrap.min.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
    
    <!-- Chart.js -->
    <script src="/vendor/chart.js/chart.umd.min.js"></script>
    
    <!-- Custom CSS : Le chemin est maintenant dynamique -->
    <link rel="stylesheet" href="/css/style.css">

    <!-- DataTables CSS for Bootstrap 5 -->
    <link rel="stylesheet" href="https://cdn.datatables.net/2.0.8/css/dataTables.bootstrap5.min.css">
</head>
<body>

<?php
// La variable $base_url est déjà définie plus haut.
// Cette section est conservée pour la compatibilité si d'autres logiques étaient ajoutées.
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand" href="/index.php"><i class="fas fa-ticket-alt me-2"></i>SUPPORT GMC</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <?php if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true): ?>
                    
                    <li class="nav-item">
                        <a class="nav-link" href="/index.php">Mes Tickets</a>
                    </li>
                    <?php if(in_array($_SESSION['role'], ['admin', 'agent', 'client'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/specifications.php"><i class="fas fa-book me-1"></i>Projets</a>
                    </li>
                    <?php endif; ?>
                    <?php if($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'agent'): ?>

                        <li class="nav-item">
                            <a class="nav-link" href="/admin_dashboard.php"><i class="fas fa-tasks me-1"></i>Dashboard Tickets</a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="/tasks.php"><i class="fas fa-tasks me-1"></i>Tâches</a>
                        </li>
                        
                    <?php endif; ?>
                    <?php if($_SESSION['role'] === 'admin'): ?>
                        
                        <li class="nav-item">
                            <a class="nav-link" href="/admin_panel.php">Panneau Admin</a>
                        </li>
                    <?php endif; ?>
                     <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                           <i class="fas fa-user me-1"></i> <?php echo htmlspecialchars($_SESSION['username']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">

                            <li><a class="dropdown-item" href="/didacticiel.php"><i class="fas fa-book-open me-2"></i>Guide d'utilisation</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="/logout.php" method="post" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <button type="submit" class="dropdown-item" style="border:none; background:none; cursor:pointer; display: inline; padding: var(--bs-dropdown-item-padding-y) var(--bs-dropdown-item-padding-x);">Déconnexion</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/login.php">Connexion</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/register.php">Inscription</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<main class="container-fluid mt-4">
