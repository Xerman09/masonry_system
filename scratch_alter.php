<?php
require 'app/config/database.php';
try {
    $pdo->exec("ALTER TABLE elections ADD COLUMN start_date DATETIME NULL AFTER description, ADD COLUMN end_date DATETIME NULL AFTER start_date;");
    echo "Added successfully.";
} catch (Exception $e) {
    echo $e->getMessage();
}
?>
