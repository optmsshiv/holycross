<?php
/**
 * Temporary login diagnostic. Upload to /api/diag-check.php,
 * open /api/diag-check.php?key=YOUR_KEY and DELETE it afterwards.
 */
$KEY = '13579';   // set your own long random text (letters and numbers)

if ($KEY === 'CHANGE-ME' || !hash_equals($KEY, (string) ($_GET['key'] ?? ''))) {
    http_response_code(404);
    exit('Not found.');
}
header('Cache-Control: no-store');

/* POST echo: proves a POST under /api/ reaches PHP */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    header('Content-Type: application/json');
    exit(json_encode(['reached_php' => true]));
}

ini_set('display_errors', '0');
$rows = [];
function row(string $name, bool $ok, string $note = ''): void {
    global $rows;
    $rows[] = [$name, $ok, $note];
}

row('PHP 8.1 or newer', PHP_VERSION_ID >= 80100, PHP_VERSION);
foreach (['pdo_mysql', 'mbstring', 'json', 'session'] as $x) row("Extension $x", extension_loaded($x));

$root = dirname(__DIR__);
$files = ['config/app.php', 'config/security.php', 'includes/functions.php', 'includes/session.php',
          'includes/csrf.php', 'includes/permissions.php', 'includes/validation.php',
          'includes/security_headers.php', 'includes/audit.php', 'api/auth/login.php'];
foreach ($files as $f) row("File $f", is_readable("$root/$f"));

$path = session_save_path() ?: sys_get_temp_dir();
$path = substr(strrchr(';' . $path, ';'), 1);
row('Session folder writable', is_writable($path), $path);

try {
    foreach (['session', 'csrf', 'permissions', 'validation'] as $i) require_once "$root/includes/$i.php";
    row('Includes load', true);
    if (function_exists('db')) {
        foreach (['users', 'sessions'] as $t) {
            try { db()->query("SELECT 1 FROM $t LIMIT 1"); row("Database table $t", true); }
            catch (Throwable $e) { row("Database table $t", false, $e->getMessage()); }
        }
    } else {
        row('db() function', false, 'Not defined by these includes');
    }
} catch (Throwable $e) {
    row('Includes load', false, $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Login diagnostic</title>
</head>
<body style="font-family:system-ui;max-width:52rem;margin:2rem auto;padding:0 1rem">
<h2>Server checks</h2>
<table border="1" cellpadding="6" style="border-collapse:collapse;width:100%">
<?php foreach ($rows as [$n, $ok, $note]): ?>
<tr><td><?= htmlspecialchars($n) ?></td><td><?= $ok ? 'OK' : '<b>FAIL</b>' ?></td><td><?= htmlspecialchars($note) ?></td></tr>
<?php endforeach; ?>
</table>

<h2>Browser POST tests</h2>
<button id="run">Run tests</button>
<pre id="out" style="white-space:pre-wrap;border:1px solid #999;padding:1rem"></pre>

<script>
const out = document.getElementById('out');
async function test(label, url) {
  try {
    const r = await fetch(url, {
      method: 'POST',
      headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
      body: JSON.stringify({identifier: 'diagnostic', password: 'diagnostic'})
    });
    const text = await r.text();
    out.textContent += label + '\nStatus: ' + r.status + '\n' + text.slice(0, 600) + '\n\n';
  } catch (e) {
    out.textContent += label + '\nRequest failed: ' + e.message + '\n\n';
  }
}
document.getElementById('run').onclick = async () => {
  out.textContent = '';
  await test('1) POST to this script', location.href);
  await test('2) POST to login.php (419 is expected here: no CSRF token sent)', 'auth/login.php');
};
</script>
</body>
</html>
