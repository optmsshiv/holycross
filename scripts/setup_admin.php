<?php
/**
 * CLI-only bootstrap for the first Super Admin.
 *   php scripts/setup_admin.php --name="..." --email="..." --username="..." --password="..."
 * The password is hashed with password_hash(); the account is created with
 * must_change_password = 1 so the temporary credential dies at first sign-in.
 * Never run this through a web server (CLI guard below). No credentials are
 * stored in SQL files or logs.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit("Not found.\n"); }

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';

$opts = getopt('', ['name:', 'email:', 'username:', 'password:']);
$name = trim((string) ($opts['name'] ?? ''));
$email = mb_strtolower(trim((string) ($opts['email'] ?? '')));
$username = mb_strtolower(trim((string) ($opts['username'] ?? '')));
$pass = (string) ($opts['password'] ?? '');

$errs = [];
if (!v_name($name)) $errs[] = '--name must be 2-120 characters';
if (!v_email($email)) $errs[] = '--email must be a valid address';
if (!v_username($username)) $errs[] = '--username: 3-60 chars of letters/numbers/. - _';
$pe = password_policy_errors($pass);
if ($pe) $errs[] = '--password needs ' . implode(', ', $pe);
if ($errs) { fwrite(STDERR, "Setup failed:\n - " . implode("\n - ", $errs) . "\n"); exit(1); }

$pdo = db();
$st = $pdo->prepare('SELECT id FROM roles WHERE name = ?');
$st->execute(['Super Admin']);
$roleId = $st->fetchColumn();
if (!$roleId) { fwrite(STDERR, "Run database/schema.sql and database/seed.sql first.\n"); exit(1); }

$st = $pdo->prepare('SELECT id FROM users WHERE email = ? OR username = ?');
$st->execute([$email, $username]);
if ($st->fetch()) { fwrite(STDERR, "An account with that email or username already exists.\n"); exit(1); }

$st = $pdo->prepare('INSERT INTO users (name, email, username, password_hash, role_id, status, must_change_password, created_at, updated_at)
                     VALUES (?,?,?,?,?,"active",1,?,?)');
$st->execute([$name, $email, $username, password_hash($pass, PASSWORD_DEFAULT), (int) $roleId, now_mysql(), now_mysql()]);
$id = (int) $pdo->lastInsertId();

$st = $pdo->prepare('INSERT INTO audit_logs (user_id, action, module, description, ip_address, user_agent, status, created_at)
                     VALUES (?,"USER_CREATED","users","Initial Super Admin created via CLI setup.","","cli","success",?)');
$st->execute([$id, now_mysql()]);

echo "Super Admin created (id {$id}): {$email}\n";
echo "The account must change its password at first sign-in.\n";
