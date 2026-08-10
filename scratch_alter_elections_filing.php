<?php
require 'app/config/database.php';
try {
    $pdo->exec("ALTER TABLE elections 
        ADD COLUMN allow_filing TINYINT(1) DEFAULT 0 AFTER end_date,
        ADD COLUMN filing_start_date DATETIME NULL AFTER allow_filing,
        ADD COLUMN filing_end_date DATETIME NULL AFTER filing_start_date;");
    echo "Columns added successfully.";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        echo "Columns already exist.";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
?>
