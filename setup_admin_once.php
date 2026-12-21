<?php
/**
 * ONE-TIME first Super Admin creator for shared hosting (no CLI access).
 * UPLOAD to the site root (next to index.html), open it in the browser,
 * create the admin — the script DELETES ITSELF on success.
 * It also refuses to run if any Super Admin already exists.
 */
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/validation.php';

/* One-time secret embedded at generation time; must match on POST. */
const SETUP_TOKEN = 'b4F19Kd8Zx2WqL7TnR3p';

$done = false; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['t'] ?? '') !== SETUP_TOKEN) { $error = 'Invalid token.'; }
    else {
        $roleId = (int) db()->query("SELECT id FROM roles WHERE name = 'Super Admin'")->fetchColumn();
        if (!$roleId) { $error = 'Run database/schema.sql and database/seed.sql first.'; }
        $exists = $roleId ? (int) db()->query(
            "SELECT COUNT(*) FROM users WHERE role_id = {$roleId}"
        )->fetchColumn() : 0;
        if ($exists > 0) { $error = 'A Super Admin already exists — this script has done its job. Delete it.'; }
        else {
            $name = trim((string) ($_POST['name'] ?? ''));
            $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
            $username = mb_strtolower(trim((string) ($_POST['username'] ?? '')));
            $pass = (string) ($_POST['password'] ?? '');
            $errs = [];
            if (!v_name($name)) $errs[] = 'Name must be 2-120 characters.';
            if (!v_email($email)) $errs[] = 'Enter a valid email address.';
            if (!v_username($username)) $errs[] = 'Username: 3-60 chars of letters/numbers/ . - _';
            if (password_policy_errors($pass)) $errs[] = 'Password: ' . implode(' ', password_policy_errors($pass));
            if ($errs) { $error = implode(' ', $errs); }
            else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $now = now_mysql();
                db()->prepare(
                    "INSERT INTO users (role_id, name, email, username, password_hash,
                                        status, must_change_password, created_at, updated_at)
                     VALUES (?,?,?,?,?,'active',1,?,?)"
                )->execute([$roleId, $name, $email, $username, $hash, $now, $now]);
                $done = true;
                @unlink(__FILE__);   /* self-destruct */
            }
        }
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>One-time admin setup</title>
<style>body{font-family:system-ui;background:#F7F4ED;color:#17252A;display:grid;place-items:center;min-height:100vh;margin:0}
.card{background:#fff;border:1px solid #DCDBD6;border-radius:12px;padding:32px;max-width:420px;width:92%}
h1{font-size:20px;margin:0 0 4px}p.sub{color:#5F6B6B;font-size:13px;margin:0 0 20px}
label{display:block;font-size:13px;font-weight:600;margin:12px 0 4px}
input{width:100%;padding:10px;border:1px solid #DCDBD6;border-radius:8px;font-size:14px;box-sizing:border-box}
button{margin-top:20px;width:100%;padding:12px;background:#0F4C4C;color:#fff;border:0;border-radius:8px;font-size:15px;font-weight:600;cursor:pointer}
.err{background:#FBEDEB;border:1px solid #98352C;color:#98352C;padding:10px;border-radius:8px;font-size:13px;margin-bottom:8px}
.ok{background:#EAF3EE;border:1px solid #2E6B4F;color:#2E6B4F;padding:14px;border-radius:8px;font-size:14px}</style>
</head><body><div class="card">
<?php if ($done): ?>
<h1>Admin created ✅</h1>
<p class="sub">This script has deleted itself from the server.</p>
<div class="ok">Sign in at /admin/ with your new credentials — you will be
forced to change the password immediately (that is expected).</div>
<?php else: ?>
<h1>One-time Super Admin setup</h1>
<p class="sub">Works once. The file deletes itself after success. If a Super Admin already exists, this page refuses to act.</p>
<?php if ($error): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<form method="post">
<input type="hidden" name="t" value="<?= SETUP_TOKEN ?>">
<label for="name">Full name</label><input id="name" name="name" required maxlength="120">
<label for="email">Email</label><input id="email" name="email" type="email" required>
<label for="username">Username</label><input id="username" name="username" required pattern="[a-zA-Z0-9._-]{3,60}">
<label for="password">Temporary password</label><input id="password" name="password" type="password" required>
<p class="sub" style="margin-top:6px">12+ characters with upper, lower, number and symbol.</p>
<button type="submit">Create admin &amp; delete this script</button>
</form>
<?php endif; ?>
</div></body></html>
