<?php
/**
 * Aplikasi latihan Praktikum Minggu 09 (audit trail) — satu berkas, tanpa framework.
 *
 * Jalankan:  set P9_DB_PASS=...   (PowerShell: $env:P9_DB_PASS = "...")
 *            php index.php seed <NIM>     -> buat admin_<NIM> & user_<NIM> (password dari P9_SEED_PASS)
 *            php -S 127.0.0.1:8090 index.php
 * Env lain (opsional): P9_DB_HOST (127.0.0.1), P9_DB_NAME (kb_p5), P9_DB_USER (p9_app), P9_AUDIT_TABLE (audit_logs).
 */

declare(strict_types=1);

function db(): PDO
{
    static $pdo;
    $host = getenv('P9_DB_HOST') ?: '127.0.0.1';
    $name = getenv('P9_DB_NAME') ?: 'kb_p5';

    return $pdo ??= new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4",
        getenv('P9_DB_USER') ?: 'p9_app', (string) getenv('P9_DB_PASS'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
}

/** Satu-satunya pintu tulis audit. Tidak pernah menerima password/token mentah. */
function audit(string $event, string $action, string $result, int $status, array $extra = []): void
{
    $t = getenv('P9_AUDIT_TABLE') ?: 'audit_logs';
    $row = $extra + [
        'actor_id' => isset($_SESSION['uid']) ? (string) $_SESSION['uid'] : null,
        'actor_type' => isset($_SESSION['uid']) ? 'user' : 'unknown_or_unverified',
        'object_type' => null, 'object_id' => null, 'details' => null,
    ];
    db()->prepare("INSERT INTO `$t` (actor_id, actor_type, event_type, action, object_type, object_id,
        route, method, result, status_code, request_id, ip_address, details)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute([
        $row['actor_id'], $row['actor_type'], $event, $action, $row['object_type'], $row['object_id'],
        parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), $_SERVER['REQUEST_METHOD'], $result, $status,
        $GLOBALS['requestId'], $_SERVER['REMOTE_ADDR'] ?? null,
        $row['details'] === null ? null : json_encode($row['details']),
    ]);
}

function samarkan(string $id): string
{
    return mb_substr($id, 0, 2).str_repeat('*', max(3, mb_strlen($id) - 2));
}

function user(): ?array
{
    if (! isset($_SESSION['uid'])) {
        return null;
    }
    $q = db()->prepare('SELECT id, username, role FROM p9_users WHERE id = ?');
    $q->execute([$_SESSION['uid']]);

    return $q->fetch() ?: null;
}

function halaman(int $status, string $isi): never
{
    http_response_code($status);
    $u = user();
    echo '<!doctype html><meta charset="utf-8"><title>Latihan Audit</title>',
        '<body style="font-family:sans-serif;max-width:640px;margin:2rem auto">',
        '<h1>Aplikasi Latihan Audit Trail</h1>',
        $u ? '<p>Masuk sebagai <b>'.htmlspecialchars($u['username']).'</b> (role: <b>'.htmlspecialchars($u['role']).'</b>)</p>' : '',
        $isi, '</body>';
    exit;
}

function tombol(string $aksi, string $label, array $isian = []): string
{
    $h = '';
    foreach ($isian as $k => $v) {
        $h .= '<input type="hidden" name="'.$k.'" value="'.htmlspecialchars((string) $v).'">';
    }

    return '<form method="post" action="'.$aksi.'" style="display:inline">'.$h.'<button>'.$label.'</button></form> ';
}

// ---------- CLI: buat pengguna latihan ----------
if (PHP_SAPI === 'cli') {
    [$_, $cmd, $nim] = $argv + [null, null, null];
    $pass = (string) getenv('P9_SEED_PASS');
    if ($cmd !== 'seed' || ! $nim || strlen($pass) < 8) {
        fwrite(STDERR, "Pakai: P9_SEED_PASS=<min 8 karakter> php index.php seed <NIM>\n");
        exit(1);
    }
    $q = db()->prepare('INSERT INTO p9_users (username, password_hash, role) VALUES (?,?,?)');
    foreach ([["admin_$nim", 'admin'], ["user_$nim", "role_a_$nim"]] as [$u, $r]) {
        $q->execute([$u, password_hash($pass, PASSWORD_BCRYPT), $r]);
        echo "dibuat: $u (role $r)\n";
    }
    exit(0);
}

// ---------- Web ----------
session_start();
$requestId = $_SERVER['HTTP_X_REQUEST_ID'] ?? bin2hex(random_bytes(8));
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$u = user();

if ($post && $path === '/login') {
    $q = db()->prepare('SELECT id, password_hash FROM p9_users WHERE username = ?');
    $q->execute([(string) ($_POST['username'] ?? '')]);
    $row = $q->fetch();
    if ($row && password_verify((string) ($_POST['password'] ?? ''), $row['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $row['id'];
        audit('LOGIN_SUCCESS', 'LOGIN', 'SUCCESS', 200, ['object_type' => 'users', 'object_id' => (string) $row['id']]);
        halaman(200, '<p>Login berhasil.</p><p><a href="/">Lanjut</a></p>');
    }
    // Password tidak pernah disimpan; identifier disamarkan (slide 8).
    audit('LOGIN_FAILED', 'LOGIN', 'FAILURE', 401, ['details' => ['identifier' => samarkan((string) ($_POST['username'] ?? '')), 'alasan' => 'kredensial_salah']]);
    halaman(401, '<p>Login gagal: username atau password salah.</p><p><a href="/">Coba lagi</a></p>');
}

if ($post && $path === '/logout') {
    session_destroy();
    header('Location: /');
    exit;
}

if (! $u) {
    halaman(200, '<form method="post" action="/login"><p><input name="username" placeholder="username" required></p>'
        .'<p><input name="password" type="password" placeholder="password" required></p><button>Login</button></form>');
}

// Fungsi khusus admin: non-admin ditolak 403 TANPA mengubah data, dan penolakannya diaudit (slide 16).
$khususAdmin = ['/role' => 'ASSIGN_ROLE', '/hapus-user' => 'DELETE_USER'];
if ($post && isset($khususAdmin[$path]) && $u['role'] !== 'admin') {
    audit('UNAUTHORIZED_ACTION', $khususAdmin[$path], 'DENIED', 403, ['object_type' => 'users', 'object_id' => (string) ($_POST['target'] ?? '')]);
    halaman(403, '<p><b>403 Forbidden</b>: fungsi ini hanya untuk admin. Tidak ada data yang diubah.</p><p><a href="/">Kembali</a></p>');
}

if ($post && $path === '/role') {
    $q = db()->prepare('SELECT id, username, role FROM p9_users WHERE id = ?');
    $q->execute([(int) ($_POST['target'] ?? 0)]);
    $t = $q->fetch() ?: halaman(404, '<p>User tidak ditemukan.</p>');
    $baru = (string) ($_POST['role'] ?? '');
    if (! preg_match('/^role_[ab]_[A-Za-z0-9]+$/', $baru)) {
        halaman(422, '<p>Role tidak valid.</p>');
    }
    db()->prepare('UPDATE p9_users SET role = ? WHERE id = ?')->execute([$baru, $t['id']]);
    audit('ROLE_CHANGED', 'ASSIGN_ROLE', 'SUCCESS', 200, ['object_type' => 'user', 'object_id' => (string) $t['id'],
        'details' => ['old_role' => $t['role'], 'new_role' => $baru]]);
    halaman(200, '<p>Role '.htmlspecialchars($t['username']).': '.htmlspecialchars($t['role']).' → '.htmlspecialchars($baru).'</p><p><a href="/">Kembali</a></p>');
}

if ($post && $path === '/hapus-user') {
    halaman(200, '<p>Fungsi dummy admin dijalankan (tidak ada data yang benar-benar dihapus).</p><p><a href="/">Kembali</a></p>');
}

// Dasbor
$isi = '<h2>Fungsi khusus admin</h2>';
foreach (db()->query("SELECT id, username, role FROM p9_users WHERE role <> 'admin' ORDER BY id")->fetchAll() as $t) {
    $lain = str_starts_with($t['role'], 'role_a_') ? 'role_b_'.substr($t['role'], 7) : 'role_a_'.substr($t['role'], 7);
    $isi .= '<p>'.htmlspecialchars($t['username']).' ('.htmlspecialchars($t['role']).') '
        .tombol('/role', 'Ubah role → '.htmlspecialchars($lain), ['target' => $t['id'], 'role' => $lain])
        .tombol('/hapus-user', 'Hapus user (dummy)', ['target' => $t['id']]).'</p>';
}
halaman(200, $isi.'<p>'.tombol('/logout', 'Logout').'</p>');
