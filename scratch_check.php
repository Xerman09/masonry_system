<?php
require 'app/config/database.php';
$stmt = $pdo->query('DESCRIBE elections');
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
?>
