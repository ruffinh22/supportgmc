<?php
$hash = '$2y$12$zk1QifKcRIC.mN07Oe08ieGJ1Y63gAOC.8t8Y.pax1MB2hQScNzHu';
$password = '123';
if (password_verify($password, $hash)) {
    echo "Match\n";
} else {
    echo "No match\n";
}
?>