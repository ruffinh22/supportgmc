<?php
require_once '../config/database.php';

echo "Connexion à la base de données réussie.\n";

$sql = "SELECT username, role FROM users WHERE username = 'ruffinh11'";
$result = mysqli_query($link, $sql);

if ($result) {
    $user = mysqli_fetch_assoc($result);
    echo "Utilisateur trouvé : " . $user['username'] . " - Rôle : " . $user['role'] . "\n";
} else {
    echo "Erreur dans la requête.\n";
}

mysqli_close($link);
?>