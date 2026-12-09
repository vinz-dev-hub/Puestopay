<?php
// POST /api/login.php {username,password} -> {id,username,role}. Passwords are verified against bcrypt hashes.
declare(strict_types=1);
require_once __DIR__ . '/_db.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);
$in = json_in();
$stmt = db()->prepare('SELECT id, username, password_hash, role FROM users WHERE username = ? LIMIT 1');
$stmt->execute([trim((string)($in['username'] ?? ''))]);
$u = $stmt->fetch();
if (!$u || !password_verify((string)($in['password'] ?? ''), $u['password_hash'])) json_out(['error' => 'Wrong username or password'], 401);
json_out(['id' => (int)$u['id'], 'username' => $u['username'], 'role' => $u['role']]);