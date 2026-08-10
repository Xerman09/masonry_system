<?php
require 'app/config/database.php';
try {
    $pdo->exec("ALTER TABLE candidates ADD COLUMN status ENUM('pending', 'approved', 'rejected') DEFAULT 'approved' AFTER photo_url;");
    echo "Added successfully.";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        echo "Column already exists.";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
?>
