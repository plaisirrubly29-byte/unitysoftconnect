<?php
require_once 'includes/db.php';

$stmt = $pdo->query('PRAGMA table_info(course_contents)');
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($columns);
?>