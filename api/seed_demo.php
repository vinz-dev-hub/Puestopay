<?php
// Run ONCE after importing database.sql:  php api/seed_demo.php   (or open it in the browser, then DELETE this file)
// Creates 3 demo users (password: demo1234, bcrypt-hashed) and then imports demo_data.sql. Safe to run twice.
declare(strict_types=1);
require_once __DIR__ . '/_db.php';
$pdo = db();
$ins = $pdo->prepare('INSERT IGNORE INTO users (id, username, password_hash, role) VALUES (?, ?, ?, ?)');
foreach ([[1,'supervisor','supervisor'],[2,'collector1','collector'],[3,'collector2','collector']] as [$id,$name,$role]) {
    $ins->execute([$id, $name, password_hash('demo1234', PASSWORD_BCRYPT), $role]);
}
$pdo->exec(file_get_contents(__DIR__ . '/../database.sql'));
json_out(['ok' => true, 'message' => 'Demo users and sample data created. Delete seed_demo.php now.']);