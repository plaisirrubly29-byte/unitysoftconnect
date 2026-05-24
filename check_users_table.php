<?php
require_once 'includes/db.php';

$stmt = $pdo->query('PRAGMA table_info(users)');
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($columns);
?>