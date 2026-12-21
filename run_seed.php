<?php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/sample_data.php';
seed_sample_data($pdo);
echo "Sample data loaded!\n";
