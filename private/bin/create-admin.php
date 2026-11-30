<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if ($argc < 3) { fwrite(STDERR, "Usage: php bin/create-admin.php <username> <email>\nYou will be prompted for a 12+ character password.\n"); exit(1); }
require dirname(__DIR__) . '/app/app/core/bootstrap.php';
$username = Validator::text($argv[1],80); $email = Validator::email(Validator::text($argv[2],190));
if (!preg_match('/^[A-Za-z0-9_.-]{3,80}$/',$username) || !$email) { fwrite(STDERR,"Enter a valid username and email.\n"); exit(1); }
$prompt = function(string $text): string { fwrite(STDOUT,$text); if (DIRECTORY_SEPARATOR === '/') shell_exec('stty -echo'); $v=trim((string)fgets(STDIN)); if (DIRECTORY_SEPARATOR === '/') { shell_exec('stty echo'); fwrite(STDOUT,"\n"); } return $v; };
$password=$prompt('New password (12+ characters): '); $confirm=$prompt('Confirm password: ');
if (strlen($password)<12 || !hash_equals($password,$confirm)) { fwrite(STDERR,"Passwords must match and contain at least 12 characters.\n"); exit(1); }
try {
    $pdo=Database::connection(); if(!$pdo) throw new RuntimeException('Database is not configured.');
    $stmt=$pdo->prepare('INSERT INTO admins (username,email,password_hash,role,active) VALUES (:username,:email,:hash,\'owner\',1) ON DUPLICATE KEY UPDATE email=VALUES(email),password_hash=VALUES(password_hash),active=1');
    $stmt->execute(['username'=>$username,'email'=>$email,'hash'=>password_hash($password,PASSWORD_DEFAULT)]);
    fwrite(STDOUT,"Administrator '$username' is ready. Log in at /admin/login.\n");
} catch(Throwable $e) { fwrite(STDERR,'Could not create administrator: '.$e->getMessage()."\n"); exit(1); }
