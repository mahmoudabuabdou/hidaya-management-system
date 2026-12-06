<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/config.php';
if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() !== 0) exit("Accounts already exist; no changes made.\n");
echo 'Initial developer username: ';
$username=trim((string)fgets(STDIN));
echo "Enter a new password (input may be visible; run in private): ";
$password=rtrim((string)fgets(STDIN),"\r\n");
if (mb_strlen($username)<3 || mb_strlen($username)>50 || strlen($password)<12 || strlen($password)>72) exit("Invalid username or password length (12-72 bytes).\n");
$s=$pdo->prepare('INSERT INTO users(username,password,role) VALUES (?,?,?)');
$s->execute([$username,password_hash($password,PASSWORD_DEFAULT),'developer']);
echo "Initial developer account created.\n";
